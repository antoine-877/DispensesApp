
<?php

use App\Models\Section;
use App\Models\User;
use App\Models\Course;
use App\Models\DispenseRequest;
use App\Models\DispenseRequestOpinion;

/*
|--------------------------------------------------------------------------
| TECHNICAL TESTS FOR DISPENSE MODELS
|--------------------------------------------------------------------------
|
| These tests verify model creation, relationships, and data
| stored in the database.
|
| They do not replace feature tests for routes, authorization,
| notifications, or user actions.
|
*/


/*
|--------------------------------------------------------------------------
| 1. ACTORS AND ROLES
|--------------------------------------------------------------------------
*/

it('creates the actors required for the dispense scenarios', function () {

    $section = Section::create([
        'name' => 'Informatique',
    ]);

    // Students.
    $camille = User::factory()->create([
        'first_name' => 'Camille',
        'last_name' => 'Dethier',
        'email' => 'camille.dethier@example.com',
        'role' => 'student',
        'section_id' => $section->id,
    ]);

    $thomas = User::factory()->create([
        'first_name' => 'Thomas',
        'last_name' => 'Collignon',
        'email' => 'thomas.collignon@example.com',
        'role' => 'student',
        'section_id' => $section->id,
    ]);

    $lea = User::factory()->create([
        'first_name' => 'Léa',
        'last_name' => 'Gilson',
        'email' => 'lea.gilson@example.com',
        'role' => 'student',
        'section_id' => $section->id,
    ]);

    // Coordinator.
    $sophie = User::factory()->coordinator()->create([
        'first_name' => 'Sophie',
        'last_name' => 'Coordinatrice',
    ]);

    // Teachers.
    $olivier = User::factory()->teacher()->create([
        'first_name' => 'Olivier',
        'last_name' => 'Lardinois',
    ]);

    $nadia = User::factory()->teacher()->create([
        'first_name' => 'Nadia',
        'last_name' => 'Renard',
    ]);

    // Verify user roles.
    expect($camille->isStudent())->toBeTrue()
        ->and($thomas->isStudent())->toBeTrue()
        ->and($lea->isStudent())->toBeTrue()
        ->and($sophie->isCoordinator())->toBeTrue()
        ->and($olivier->isTeacher())->toBeTrue()
        ->and($nadia->isTeacher())->toBeTrue();
});


it('distinguishes students, teachers, and coordinators based on their roles', function () {

    $student = User::factory()->create([
        'role' => 'student',
    ]);

    $teacher = User::factory()->teacher()->create();

    $coordinator = User::factory()->coordinator()->create();

    expect($student->isStudent())->toBeTrue()
        ->and($student->isTeacher())->toBeFalse()
        ->and($teacher->isTeacher())->toBeTrue()
        ->and($teacher->isStudent())->toBeFalse()
        ->and($coordinator->isCoordinator())->toBeTrue()
        ->and($coordinator->isTeacher())->toBeFalse();
});


/*
|--------------------------------------------------------------------------
| 2. RELATIONSHIPS BETWEEN COURSES, SECTIONS, AND TEACHERS
|--------------------------------------------------------------------------
*/

it('associates multiple teachers with a course through the pivot table', function () {

    $section = Section::create([
        'name' => 'Informatique',
    ]);

    $olivier = User::factory()->teacher()->create([
        'first_name' => 'Olivier',
        'last_name' => 'Lardinois',
    ]);

    $nadia = User::factory()->teacher()->create([
        'first_name' => 'Nadia',
        'last_name' => 'Renard',
    ]);

    $course = Course::create([
        'name' => 'Initiation aux bases de données',
        'session_count' => 24,
    ]);

    $course->sections()->attach($section->id);

    // Associate both teachers with the course.
    $course->teachers()->attach([
        $olivier->id,
        $nadia->id,
    ]);

    // Verify the relationship from the course side.
    $teacherIds = $course->teachers()
        ->pluck('users.id')
        ->sort()
        ->values()
        ->all();

    expect($teacherIds)->toBe(
        collect([$olivier->id, $nadia->id])
            ->sort()
            ->values()
            ->all()
    );

    // Verify the inverse relationship.
    expect($olivier->taughtCourses->contains($course))->toBeTrue()
        ->and($nadia->taughtCourses->contains($course))->toBeTrue();
});


/*
|--------------------------------------------------------------------------
| 3. REQUEST CREATION AND DOCUMENT MANAGEMENT
|--------------------------------------------------------------------------
*/

it('associates documents with a request and identifies missing documents', function () {

    $student = User::factory()->create();

    $course = Course::create([
        'name' => 'Initiation aux bases de données',
        'session_count' => 24,
    ]);

    $request = new DispenseRequest();

    $request->forceFill([
        'student_id' => $student->id,
        'course_id' => $course->id,
        'status' => DispenseRequest::STATUS_SUBMITTED,
        'basis' => 'Cours similaire déjà réussi.',
        'submitted_at' => now(),
    ])->save();

    // The student only provides their transcript.
    $request->documents()->create([
        'type' => 'transcript',
        'file_path' => 'documents/transcript.pdf',
    ]);

    $documents = $request->documents()->get();

    expect($documents)->toHaveCount(1)
        ->and($documents->pluck('type')->all())->toContain('transcript')
        ->and($documents->pluck('type')->all())->not->toContain('course_description');

    // Identify the missing document.
    $requiredDocuments = [
        'transcript',
        'course_description',
    ];

    $missingDocuments = array_values(array_diff(
        $requiredDocuments,
        $documents->pluck('type')->all()
    ));

    expect($missingDocuments)->toBe([
        'course_description',
    ]);
});


it('identifies complete and incomplete application files', function () {

    $requiredDocuments = [
        'transcript',
        'course_description',
    ];

    // Complete application: both documents are present.
    $completeDocuments = [
        'transcript',
        'course_description',
    ];

    $missingComplete = array_values(array_diff(
        $requiredDocuments,
        $completeDocuments
    ));

    expect($missingComplete)->toBe([]);

    // Incomplete application: the course description is missing.
    $incompleteDocuments = [
        'transcript',
    ];

    $missingIncomplete = array_values(array_diff(
        $requiredDocuments,
        $incompleteDocuments
    ));

    expect($missingIncomplete)->toBe([
        'course_description',
    ]);
});


/*
|--------------------------------------------------------------------------
| 4. TEACHER OPINION MANAGEMENT
|--------------------------------------------------------------------------
*/

it('allows a dispense request to receive independent opinions from multiple teachers', function () {

    // Create the section.
    $section = Section::create([
        'name' => 'Informatique',
    ]);

    // Create the users.
    $lea = User::factory()->create([
        'first_name' => 'Léa',
        'last_name' => 'Gilson',
        'role' => 'student',
        'section_id' => $section->id,
    ]);

    $olivier = User::factory()->teacher()->create();
    $nadia = User::factory()->teacher()->create();

    // Create the course.
    $course = Course::create([
        'name' => 'Initiation aux bases de données',
        'session_count' => 24,
    ]);

    $course->sections()->attach($section->id);

    // Associate both teachers with the course.
    $course->teachers()->attach([
        $olivier->id,
        $nadia->id,
    ]);

    // Create the request.
    $request = new DispenseRequest();

    $request->forceFill([
        'student_id' => $lea->id,
        'course_id' => $course->id,
        'status' => DispenseRequest::STATUS_AWAITING_OPINION,
        'basis' => 'Cours similaire déjà réussi.',
        'submitted_at' => now(),
    ])->save();

    // Create Olivier's pending opinion.
    $olivierOpinion = new DispenseRequestOpinion();

    $olivierOpinion->forceFill([
        'dispense_request_id' => $request->id,
        'teacher_id' => $olivier->id,
    ])->save();

    // Create Nadia's pending opinion.
    $nadiaOpinion = new DispenseRequestOpinion();

    $nadiaOpinion->forceFill([
        'dispense_request_id' => $request->id,
        'teacher_id' => $nadia->id,
    ])->save();

    // Verify the relationships and pending opinions.
    expect($request->opinions)->toHaveCount(2)
        ->and($olivierOpinion->teacher->id)->toBe($olivier->id)
        ->and($nadiaOpinion->teacher->id)->toBe($nadia->id)
        ->and($olivierOpinion->isPending())->toBeTrue()
        ->and($nadiaOpinion->isPending())->toBeTrue();
});


it('distinguishes submitted opinions from pending opinions', function () {

    $section = Section::create([
        'name' => 'Informatique',
    ]);

    $lea = User::factory()->create([
        'role' => 'student',
        'section_id' => $section->id,
    ]);

    $olivier = User::factory()->teacher()->create();
    $nadia = User::factory()->teacher()->create();

    $course = Course::create([
        'name' => 'Initiation aux bases de données',
        'session_count' => 24,
    ]);

    $course->sections()->attach($section->id);

    $request = new DispenseRequest();

    $request->forceFill([
        'student_id' => $lea->id,
        'course_id' => $course->id,
        'status' => DispenseRequest::STATUS_AWAITING_OPINION,
        'basis' => 'Cours similaire déjà réussi.',
        'submitted_at' => now(),
    ])->save();

    // Unfavorable opinion already submitted by Olivier.
    $olivierOpinion = new DispenseRequestOpinion();

    $olivierOpinion->forceFill([
        'dispense_request_id' => $request->id,
        'teacher_id' => $olivier->id,
        'opinion_type' => DispenseRequest::OPINION_UNFAVORABLE,
        'opinion_comment' => 'Le contenu du cours est insuffisant.',
        'opinion_given_at' => now(),
    ])->save();

    // Nadia's opinion is still pending.
    $nadiaOpinion = new DispenseRequestOpinion();

    $nadiaOpinion->forceFill([
        'dispense_request_id' => $request->id,
        'teacher_id' => $nadia->id,
    ])->save();

    expect($olivierOpinion->isPending())->toBeFalse()
        ->and($nadiaOpinion->isPending())->toBeTrue();
});


it('identifies when all teacher opinions have been submitted', function () {

    $section = Section::create([
        'name' => 'Informatique',
    ]);

    $lea = User::factory()->create([
        'role' => 'student',
        'section_id' => $section->id,
    ]);

    $olivier = User::factory()->teacher()->create();
    $nadia = User::factory()->teacher()->create();

    $course = Course::create([
        'name' => 'Initiation aux bases de données',
        'session_count' => 24,
    ]);

    $course->sections()->attach($section->id);

    $request = new DispenseRequest();

    $request->forceFill([
        'student_id' => $lea->id,
        'course_id' => $course->id,
        'status' => DispenseRequest::STATUS_AWAITING_OPINION,
        'basis' => 'Cours similaire déjà réussi.',
        'submitted_at' => now(),
    ])->save();

    // Create both expected opinions.
    foreach ([$olivier, $nadia] as $teacher) {

        $opinion = new DispenseRequestOpinion();

        $opinion->forceFill([
            'dispense_request_id' => $request->id,
            'teacher_id' => $teacher->id,
        ])->save();
    }

    // No opinions have been submitted yet.
    expect(
        $request->opinions()
            ->whereNull('opinion_given_at')
            ->count()
    )->toBe(2);

    // Olivier submits his opinion.
    $request->opinions()
        ->where('teacher_id', $olivier->id)
        ->update([
            'opinion_type' => DispenseRequest::OPINION_FAVORABLE,
            'opinion_given_at' => now(),
        ]);

    expect(
        $request->opinions()
            ->whereNull('opinion_given_at')
            ->count()
    )->toBe(1);

    // Nadia submits her opinion.
    $request->opinions()
        ->where('teacher_id', $nadia->id)
        ->update([
            'opinion_type' => DispenseRequest::OPINION_UNFAVORABLE,
            'opinion_given_at' => now(),
        ]);

    expect(
        $request->opinions()
            ->whereNull('opinion_given_at')
            ->count()
    )->toBe(0);
});


/*
|--------------------------------------------------------------------------
| 5. DISPENSE REQUEST STATUSES
|--------------------------------------------------------------------------
*/

it('defines all required statuses for a dispense request', function () {

    expect(DispenseRequest::STATUS_SUBMITTED)->toBe('submitted')
        ->and(DispenseRequest::STATUS_INCOMPLETE)->toBe('incomplete')
        ->and(DispenseRequest::STATUS_AWAITING_OPINION)->toBe('awaiting_opinion')
        ->and(DispenseRequest::STATUS_AWAITING_DECISION)->toBe('awaiting_decision')
        ->and(DispenseRequest::STATUS_ACCEPTED)->toBe('accepted')
        ->and(DispenseRequest::STATUS_REFUSED)->toBe('refused');
});


/*
|--------------------------------------------------------------------------
| 6. FINAL DECISIONS
|--------------------------------------------------------------------------
*/

it('records a favorable final decision and its reason', function () {

    // Create the section.
    $section = Section::create([
        'name' => 'Informatique',
    ]);

    // Create the student.
    $student = User::factory()->create([
        'role' => 'student',
        'section_id' => $section->id,
    ]);

    // Create the course.
    $course = Course::create([
        'name' => 'Initiation aux bases de données',
        'session_count' => 24,
    ]);

    // Create the request.
    // forceFill allows protected fields to be assigned despite Fillable restrictions.
    $request = new DispenseRequest();

    $request->forceFill([
        'student_id' => $student->id,
        'course_id' => $course->id,
        'status' => DispenseRequest::STATUS_SUBMITTED,
        'basis' => 'Cours similaire réussi avec 15/20.',
        'submitted_at' => now(),
    ])->save();

    // Record the favorable decision.
    $decisionDate = now();

    $request->forceFill([
        'status' => DispenseRequest::STATUS_ACCEPTED,
        'decision_reason' => 'Les acquis correspondent aux objectifs du cours.',
        'decided_at' => $decisionDate,
    ])->save();

    // Reload the request from the database.
    $request->refresh();

    // Verify the recorded decision.
    expect($request->status)->toBe(DispenseRequest::STATUS_ACCEPTED)
        ->and($request->decision_reason)
        ->toBe('Les acquis correspondent aux objectifs du cours.')
        ->and($request->decided_at)->not->toBeNull();
});


it('records a dispense refusal and its reason', function () {

    $section = Section::create([
        'name' => 'Informatique',
    ]);

    $student = User::factory()->create([
        'role' => 'student',
        'section_id' => $section->id,
    ]);

    $course = Course::create([
        'name' => 'Initiation aux bases de données',
        'session_count' => 24,
    ]);

    $request = new DispenseRequest();

    $request->forceFill([
        'student_id' => $student->id,
        'course_id' => $course->id,
        'status' => DispenseRequest::STATUS_AWAITING_DECISION,
        'basis' => 'Cours similaire déjà réussi.',
        'submitted_at' => now(),
    ])->save();

    // Record the unfavorable decision.
    $request->forceFill([
        'status' => DispenseRequest::STATUS_REFUSED,
        'decision_reason' => 'Les acquis ne couvrent pas suffisamment les objectifs du cours.',
        'decided_at' => now(),
    ])->save();

    $request->refresh();

    expect($request->status)->toBe(DispenseRequest::STATUS_REFUSED)
        ->and($request->decision_reason)
        ->toBe('Les acquis ne couvrent pas suffisamment les objectifs du cours.')
        ->and($request->decided_at)->not->toBeNull();
});
