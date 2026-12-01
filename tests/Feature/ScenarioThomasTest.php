
<?php

use App\Models\Course;
use App\Models\DispenseRequest;
use App\Models\DispenseRequestOpinion;
use App\Models\Section;
use App\Models\User;

/*
|--------------------------------------------------------------------------
| THOMAS SCENARIO — INCOMPLETE APPLICATION
|--------------------------------------------------------------------------
|
| Verifies the workflow of an incomplete application:
| - Initial submission by Thomas.
| - Missing document.
| - Application returned by Sophie with a reason.
| - Missing document uploaded by Thomas.
| - Request prepared for forwarding to the teacher.
|
| Authorization and resubmission through the interface must still
| be tested once the routes and controllers are available.
|
*/

it('allows Thomas to complete the workflow for an incomplete dispense request', function () {

    // 1. Create the section.
    $section = Section::create([
        'name' => 'Informatique',
    ]);

    // 2. Create the actors.
    $thomas = User::factory()->create([
        'first_name' => 'Thomas',
        'last_name' => 'Collignon',
        'email' => 'thomas.collignon@example.com',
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

    // 3. Create the course.
    $course = Course::create([
        'name' => 'Initiation aux bases de données',
        'session_count' => 24,
    ]);

    $course->sections()->attach($section->id);
    $course->teachers()->attach($olivier->id);

    // 4. Thomas submits a request.
    $request = new DispenseRequest();

    $request->forceFill([
        'student_id' => $thomas->id,
        'course_id' => $course->id,
        'status' => DispenseRequest::STATUS_SUBMITTED,
        'basis' => 'Cours similaire déjà suivi.',
        'submitted_at' => now(),
    ])->save();

    // 5. Thomas only provides his transcript.
    $request->documents()->create([
        'type' => 'transcript',
        'file_path' => 'documents/thomas/releve-cotes.pdf',
    ]);

    // 6. Sophie checks the required documents.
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

    expect($missingDocuments)->toBe([
        'course_description',
    ]);

    // Sophie returns the application and specifies the missing document.
    $request->forceFill([
        'status' => DispenseRequest::STATUS_INCOMPLETE,
        'incomplete_reason' => 'Le descriptif du cours suivi est manquant.',
    ])->save();

    $request->refresh();

    expect($request->status)
        ->toBe(DispenseRequest::STATUS_INCOMPLETE)
        ->and($request->incomplete_reason)
        ->toBe('Le descriptif du cours suivi est manquant.');

    // 7. No opinion must be created for Olivier at this stage.
    expect($request->opinions()->count())->toBe(0);

    // 8. Thomas uploads the missing document.
    $request->documents()->create([
        'type' => 'course_description',
        'file_path' => 'documents/thomas/descriptif-cours.pdf',
    ]);

    $providedDocuments = $request->documents()
        ->pluck('type')
        ->all();

    $missingDocuments = array_values(array_diff(
        $requiredDocuments,
        $providedDocuments
    ));

    expect($missingDocuments)->toBe([]);

    // 9. Simulate resubmission after completing the application.
    $request->forceFill([
        'status' => DispenseRequest::STATUS_AWAITING_OPINION,
        'incomplete_reason' => null,
        'completed_at' => now(),
    ])->save();

    // Create Olivier's pending opinion.
    $olivierOpinion = new DispenseRequestOpinion();

    $olivierOpinion->forceFill([
        'dispense_request_id' => $request->id,
        'teacher_id' => $olivier->id,
    ])->save();

    $request->refresh();

    // 10. Verify the application state after completion.
    expect($request->status)
        ->toBe(DispenseRequest::STATUS_AWAITING_OPINION)
        ->and($request->incomplete_reason)->toBeNull()
        ->and($request->completed_at)->not->toBeNull()
        ->and($request->documents()->count())->toBe(2)
        ->and($request->opinions()->count())->toBe(1)
        ->and($olivierOpinion->isPending())->toBeTrue()
        ->and($request->student->id)->toBe($thomas->id)
        ->and($sophie->isCoordinator())->toBeTrue();
});
