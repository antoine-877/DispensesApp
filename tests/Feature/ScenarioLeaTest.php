
<?php

use App\Models\Course;
use App\Models\DispenseRequest;
use App\Models\DispenseRequestOpinion;
use App\Models\Section;
use App\Models\User;

/*
|--------------------------------------------------------------------------
| LEA SCENARIO — TWO TEACHERS
|--------------------------------------------------------------------------
|
| Verifies the workflow of an application requiring two opinions:
| - Submission by Lea.
| - Document verification by Sophie.
| - Forwarding to Olivier and Nadia.
| - Independent opinions from both teachers.
| - Final decision by Sophie after both opinions have been submitted.
|
| The rule preventing a premature decision
| still needs to be implemented and tested in the business logic.
|
*/

it('allows Lea to complete the workflow with two teacher opinions', function () {

    // 1. Create the section.
    $section = Section::create([
        'name' => 'Informatique',
    ]);

    // 2. Create the actors.
    $lea = User::factory()->create([
        'first_name' => 'Léa',
        'last_name' => 'Gilson',
        'email' => 'lea.gilson@example.com',
        'role' => 'student',
        'section_id' => $section->id,
    ]);

    $sophie = User::factory()->coordinator()->create([
        'first_name' => 'Sophie',
        'last_name' => 'Coordinatrice',
    ]);

    $olivier = User::factory()->teacher()->create([
        'first_name' => 'Olivier',
        'last_name' => 'Lardinois',
    ]);

    $nadia = User::factory()->teacher()->create([
        'first_name' => 'Nadia',
        'last_name' => 'Renard',
    ]);

    // 3. Create the course.
    $course = Course::create([
        'name' => 'Initiation aux bases de données',
        'session_count' => 24,
    ]);

    $course->sections()->attach($section->id);

    // Both teachers teach this course.
    $course->teachers()->attach([
        $olivier->id,
        $nadia->id,
    ]);

    // 4. Lea submits her request.
    $request = new DispenseRequest();

    $request->forceFill([
        'student_id' => $lea->id,
        'course_id' => $course->id,
        'status' => DispenseRequest::STATUS_SUBMITTED,
        'basis' => 'Cours similaire déjà suivi.',
        'submitted_at' => now(),
    ])->save();

    // 5. Lea provides the required documents.
    $request->documents()->createMany([
        [
            'type' => 'transcript',
            'file_path' => 'documents/lea/releve-cotes.pdf',
        ],
        [
            'type' => 'course_description',
            'file_path' => 'documents/lea/descriptif-cours.pdf',
        ],
    ]);

    // 6. Sophie verifies that the application is complete.
    $requiredDocuments = [
        'transcript',
        'course_description',
    ];

    $providedDocuments = $request->documents()
        ->pluck('type')
        ->all();

    $missingDocuments = array_values(array_diff(
        $requiredDocuments,
        $providedDocuments
    ));

    expect($missingDocuments)->toBe([]);

    // Simulate forwarding the request to both teachers.
    $request->forceFill([
        'status' => DispenseRequest::STATUS_AWAITING_OPINION,
        'completed_at' => now(),
    ])->save();

    // 7. Create both pending opinions.
    $olivierOpinion = new DispenseRequestOpinion();

    $olivierOpinion->forceFill([
        'dispense_request_id' => $request->id,
        'teacher_id' => $olivier->id,
    ])->save();

    $nadiaOpinion = new DispenseRequestOpinion();

    $nadiaOpinion->forceFill([
        'dispense_request_id' => $request->id,
        'teacher_id' => $nadia->id,
    ])->save();

    expect($request->opinions)->toHaveCount(2)
        ->and($olivierOpinion->isPending())->toBeTrue()
        ->and($nadiaOpinion->isPending())->toBeTrue();

    // 8. Olivier submits a favorable opinion.
    $olivierOpinion->forceFill([
        'opinion_type' => DispenseRequest::OPINION_FAVORABLE,
        'opinion_comment' => 'Les acquis sont suffisants.',
        'opinion_given_at' => now(),
    ])->save();

    $pendingOpinions = $request->opinions()
        ->whereNull('opinion_given_at')
        ->count();

    // Nadia has not submitted her opinion yet.
    expect($pendingOpinions)->toBe(1);

    // 9. Nadia submits an unfavorable opinion.
    $nadiaOpinion->forceFill([
        'opinion_type' => DispenseRequest::OPINION_UNFAVORABLE,
        'opinion_comment' => 'Certains objectifs du cours ne sont pas maîtrisés.',
        'opinion_given_at' => now(),
    ])->save();

    $pendingOpinions = $request->opinions()
        ->whereNull('opinion_given_at')
        ->count();

    expect($pendingOpinions)->toBe(0)
        ->and($olivierOpinion->isPending())->toBeFalse()
        ->and($nadiaOpinion->isPending())->toBeFalse();

    // 10. Sophie makes her decision after both opinions have been submitted.
    // The status transition is simulated in this test.
    $request->forceFill([
        'status' => DispenseRequest::STATUS_AWAITING_DECISION,
    ])->save();

    $request->forceFill([
        'status' => DispenseRequest::STATUS_REFUSED,
        'decision_reason' => 'Les avis indiquent que certains objectifs ne sont pas suffisamment maîtrisés.',
        'decided_at' => now(),
    ])->save();

    $request->refresh();

    // 11. Verify the final decision.
    expect($request->status)
        ->toBe(DispenseRequest::STATUS_REFUSED)
        ->and($request->decision_reason)->not->toBeNull()
        ->and($request->decided_at)->not->toBeNull()
        ->and(
            $request->opinions()
                ->whereNotNull('opinion_given_at')
                ->count()
        )->toBe(2)
        ->and($request->student->id)->toBe($lea->id)
        ->and($sophie->isCoordinator())->toBeTrue();
});
