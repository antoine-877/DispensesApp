
<?php

use App\Models\Course;
use App\Models\DispenseRequest;
use App\Models\DispenseRequestOpinion;
use App\Models\Section;
use App\Models\User;

/*
|--------------------------------------------------------------------------
| CAMILLE SCENARIO — COMPLETE APPLICATION
|--------------------------------------------------------------------------
|
| Verifies the workflow of a complete application:
| - Submission by Camille.
| - Document verification by Sophie.
| - Forwarding to Olivier only.
| - Favorable opinion from Olivier.
| - Final approval by Sophie.
|
| Business actions are simulated through database writes.
| Authorization and notifications must be tested separately.
|
*/

it('allows Camille to complete the workflow for a complete dispense request', function () {

    // 1. Create the section.
    $section = Section::create([
        'name' => 'Informatique',
    ]);

    // 2. Create the actors.
    $camille = User::factory()->create([
        'first_name' => 'Camille',
        'last_name' => 'Dethier',
        'email' => 'camille.dethier@example.com',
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

    // Only Olivier teaches this course in this scenario.
    $course->teachers()->attach($olivier->id);

    // 4. Camille submits her request.
    $request = new DispenseRequest();

    $request->forceFill([
        'student_id' => $camille->id,
        'course_id' => $course->id,
        'status' => DispenseRequest::STATUS_SUBMITTED,
        'basis' => 'Cours similaire réussi avec 15/20.',
        'submitted_at' => now(),
    ])->save();

    // 5. Camille provides both required documents.
    $request->documents()->createMany([
        [
            'type' => 'transcript',
            'file_path' => 'documents/camille/releve-cotes.pdf',
        ],
        [
            'type' => 'course_description',
            'file_path' => 'documents/camille/descriptif-cours.pdf',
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

    // Simulate forwarding the request to Olivier.
    $request->forceFill([
        'status' => DispenseRequest::STATUS_AWAITING_OPINION,
        'completed_at' => now(),
    ])->save();

    // 7. Create an opinion for Olivier only.
    $olivierOpinion = new DispenseRequestOpinion();

    $olivierOpinion->forceFill([
        'dispense_request_id' => $request->id,
        'teacher_id' => $olivier->id,
    ])->save();

    // Nadia must not receive an opinion request for this application.
    expect($request->opinions()->count())->toBe(1)
        ->and(
            $request->opinions()
                ->where('teacher_id', $olivier->id)
                ->exists()
        )->toBeTrue()
        ->and(
            $request->opinions()
                ->where('teacher_id', $nadia->id)
                ->exists()
        )->toBeFalse();

    // 8. Olivier submits his favorable opinion.
    $olivierOpinion->forceFill([
        'opinion_type' => DispenseRequest::OPINION_FAVORABLE,
        'opinion_comment' => 'Les acquis de Camille correspondent au contenu du cours.',
        'opinion_given_at' => now(),
    ])->save();

    expect($olivierOpinion->isPending())->toBeFalse()
        ->and($olivierOpinion->opinion_type)
        ->toBe(DispenseRequest::OPINION_FAVORABLE)
        ->and($olivierOpinion->opinion_comment)
        ->toBe('Les acquis de Camille correspondent au contenu du cours.');

    // 9. Sophie makes the final decision.
    $request->forceFill([
        'status' => DispenseRequest::STATUS_ACCEPTED,
        'decision_reason' => 'La demande est acceptée au vu des acquis présentés.',
        'decided_at' => now(),
    ])->save();

    $request->refresh();

    // 10. Verify the final result.
    expect($request->status)
        ->toBe(DispenseRequest::STATUS_ACCEPTED)
        ->and($request->decision_reason)->not->toBeNull()
        ->and($request->decided_at)->not->toBeNull()
        ->and($request->student->id)->toBe($camille->id)
        ->and($request->course->id)->toBe($course->id)
        ->and($sophie->isCoordinator())->toBeTrue();
});
