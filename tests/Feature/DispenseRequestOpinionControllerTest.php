<?php

use App\Models\Course;
use App\Models\DispenseRequest;
use App\Models\DispenseRequestOpinion;
use App\Models\Section;
use App\Models\User;

test('a teacher can give a favorable opinion', function () {
    $section = Section::create([
        'name' => 'Informatique',
    ]);

    $student = User::factory()->create([
        'role' => 'student',
        'section_id' => $section->id,
    ]);

    $teacher = User::factory()->create([
        'role' => 'teacher',
        'email_verified_at' => now(),
    ]);

    $course = Course::create([
        'name' => 'Bases de données',
        'session_count' => 24,
    ]);

    $course->sections()->attach($section->id);
    $course->teachers()->attach($teacher->id);

    $dispenseRequest = new DispenseRequest;

    $dispenseRequest->forceFill([
        'student_id' => $student->id,
        'course_id' => $course->id,
        'basis' => 'Cours similaire réussi avec 15/20.',
        'status' => DispenseRequest::STATUS_AWAITING_OPINION,
        'submitted_at' => now(),
        'completed_at' => now(),
    ])->save();

    $opinion = new DispenseRequestOpinion;

    $opinion->teacher_id = $teacher->id;

    $dispenseRequest->opinions()->save($opinion);

    $response = $this->actingAs($teacher)
        ->patch(route('dispense-request-opinions.update', $opinion), [
            'opinion_type' => 'favorable',
            'opinion_comment' => 'Les compétences sont acquises.',
        ]);

    $response->assertRedirect(
        route('teacher.dispense-requests.show', $dispenseRequest)
    );

    $this->assertDatabaseHas('dispense_request_opinions', [
        'id' => $opinion->id,
        'opinion_type' => 'favorable',
        'opinion_comment' => 'Les compétences sont acquises.',
    ]);

    expect($opinion->refresh()->opinion_given_at)
        ->not->toBeNull();
});

test('a teacher can give an unfavorable opinion', function () {
    $section = Section::create([
        'name' => 'Informatique',
    ]);

    $student = User::factory()->create([
        'role' => 'student',
        'section_id' => $section->id,
    ]);

    $teacher = User::factory()->create([
        'role' => 'teacher',
        'email_verified_at' => now(),
    ]);

    $course = Course::create([
        'name' => 'Bases de données',
        'session_count' => 24,
    ]);

    $course->sections()->attach($section->id);
    $course->teachers()->attach($teacher->id);

    $dispenseRequest = new DispenseRequest;

    $dispenseRequest->forceFill([
        'student_id' => $student->id,
        'course_id' => $course->id,
        'basis' => 'Cours similaire suivi précédemment.',
        'status' => DispenseRequest::STATUS_AWAITING_OPINION,
        'submitted_at' => now(),
        'completed_at' => now(),
    ])->save();

    $opinion = new DispenseRequestOpinion;

    $opinion->teacher_id = $teacher->id;

    $dispenseRequest->opinions()->save($opinion);

    $response = $this->actingAs($teacher)
        ->patch(route('dispense-request-opinions.update', $opinion), [
            'opinion_type' => 'unfavorable',
            'opinion_comment' => 'Les compétences sont insuffisantes.',
        ]);

    $response->assertRedirect(
        route('teacher.dispense-requests.show', $dispenseRequest)
    );

    $this->assertDatabaseHas('dispense_request_opinions', [
        'id' => $opinion->id,
        'opinion_type' => 'unfavorable',
        'opinion_comment' => 'Les compétences sont insuffisantes.',
    ]);

    expect($opinion->refresh()->opinion_given_at)
        ->not->toBeNull();
});

test('a teacher can give a conditional opinion', function () {
    $section = Section::create([
        'name' => 'Informatique',
    ]);

    $student = User::factory()->create([
        'role' => 'student',
        'section_id' => $section->id,
    ]);

    $teacher = User::factory()->create([
        'role' => 'teacher',
        'email_verified_at' => now(),
    ]);

    $course = Course::create([
        'name' => 'Bases de données',
        'session_count' => 24,
    ]);

    $course->sections()->attach($section->id);
    $course->teachers()->attach($teacher->id);

    $dispenseRequest = new DispenseRequest;

    $dispenseRequest->forceFill([
        'student_id' => $student->id,
        'course_id' => $course->id,
        'basis' => 'Cours similaire suivi précédemment.',
        'status' => DispenseRequest::STATUS_AWAITING_OPINION,
        'submitted_at' => now(),
        'completed_at' => now(),
    ])->save();

    $opinion = new DispenseRequestOpinion;

    $opinion->teacher_id = $teacher->id;

    $dispenseRequest->opinions()->save($opinion);

    $response = $this->actingAs($teacher)
        ->patch(route('dispense-request-opinions.update', $opinion), [
            'opinion_type' => 'conditional',
            'opinion_comment' => 'Sous réserve de réussir un exercice complémentaire.',
        ]);

    $response->assertRedirect(
        route('teacher.dispense-requests.show', $dispenseRequest)
    );

    $this->assertDatabaseHas('dispense_request_opinions', [
        'id' => $opinion->id,
        'opinion_type' => 'conditional',
        'opinion_comment' => 'Sous réserve de réussir un exercice complémentaire.',
    ]);

    expect($opinion->refresh()->opinion_given_at)
        ->not->toBeNull();
});

test('a dispense request remains awaiting opinion when another opinion is pending', function () {
    $section = Section::create([
        'name' => 'Informatique',
    ]);

    $student = User::factory()->create([
        'role' => 'student',
        'section_id' => $section->id,
    ]);

    $teacher1 = User::factory()->create([
        'role' => 'teacher',
        'email_verified_at' => now(),
    ]);

    $teacher2 = User::factory()->create([
        'role' => 'teacher',
    ]);

    $course = Course::create([
        'name' => 'Bases de données',
        'session_count' => 24,
    ]);

    $course->sections()->attach($section->id);

    $course->teachers()->attach([
        $teacher1->id,
        $teacher2->id,
    ]);

    $dispenseRequest = new DispenseRequest;

    $dispenseRequest->forceFill([
        'student_id' => $student->id,
        'course_id' => $course->id,
        'basis' => 'Cours similaire réussi avec 15/20.',
        'status' => DispenseRequest::STATUS_AWAITING_OPINION,
        'submitted_at' => now(),
        'completed_at' => now(),
    ])->save();

    $opinion1 = new DispenseRequestOpinion;
    $opinion1->teacher_id = $teacher1->id;

    $dispenseRequest->opinions()->save($opinion1);

    $opinion2 = new DispenseRequestOpinion;
    $opinion2->teacher_id = $teacher2->id;

    $dispenseRequest->opinions()->save($opinion2);

    $response = $this->actingAs($teacher1)
        ->patch(route('dispense-request-opinions.update', $opinion1), [
            'opinion_type' => 'favorable',
            'opinion_comment' => 'Les compétences sont acquises.',
        ]);

    $response->assertRedirect(
        route('teacher.dispense-requests.show', $dispenseRequest)
    );

    $this->assertDatabaseHas('dispense_request_opinions', [
        'id' => $opinion1->id,
        'opinion_type' => 'favorable',
    ]);

    expect($opinion2->refresh()->opinion_given_at)->toBeNull();

    $this->assertDatabaseHas('dispense_requests', [
        'id' => $dispenseRequest->id,
        'status' => DispenseRequest::STATUS_AWAITING_OPINION,
    ]);
});

test('a dispense request becomes awaiting decision after the last opinion', function () {
    $section = Section::create([
        'name' => 'Informatique',
    ]);

    $student = User::factory()->create([
        'role' => 'student',
        'section_id' => $section->id,
    ]);

    $teacher1 = User::factory()->create([
        'role' => 'teacher',
    ]);

    $teacher2 = User::factory()->create([
        'role' => 'teacher',
        'email_verified_at' => now(),
    ]);

    $course = Course::create([
        'name' => 'Bases de données',
        'session_count' => 24,
    ]);

    $course->sections()->attach($section->id);

    $course->teachers()->attach([
        $teacher1->id,
        $teacher2->id,
    ]);

    $dispenseRequest = new DispenseRequest;

    $dispenseRequest->forceFill([
        'student_id' => $student->id,
        'course_id' => $course->id,
        'basis' => 'Cours similaire réussi avec 15/20.',
        'status' => DispenseRequest::STATUS_AWAITING_OPINION,
        'submitted_at' => now(),
        'completed_at' => now(),
    ])->save();

    $opinion1 = new DispenseRequestOpinion;

    $opinion1->forceFill([
        'teacher_id' => $teacher1->id,
        'opinion_type' => 'favorable',
        'opinion_comment' => 'Les compétences sont acquises.',
        'opinion_given_at' => now(),
    ]);

    $dispenseRequest->opinions()->save($opinion1);

    $opinion2 = new DispenseRequestOpinion;

    $opinion2->teacher_id = $teacher2->id;

    $dispenseRequest->opinions()->save($opinion2);

    $response = $this->actingAs($teacher2)
        ->patch(route('dispense-request-opinions.update', $opinion2), [
            'opinion_type' => 'unfavorable',
            'opinion_comment' => 'Certaines compétences sont insuffisantes.',
        ]);

    $response->assertRedirect(
        route('teacher.dispense-requests.show', $dispenseRequest)
    );

    expect($opinion2->refresh()->opinion_given_at)
        ->not->toBeNull();

    $this->assertDatabaseHas('dispense_requests', [
        'id' => $dispenseRequest->id,
        'status' => DispenseRequest::STATUS_AWAITING_DECISION,
        'decided_at' => null,
    ]);
});

test('a teacher cannot update another teacher opinion', function () {
    $section = Section::create([
        'name' => 'Informatique',
    ]);

    $student = User::factory()->create([
        'role' => 'student',
        'section_id' => $section->id,
    ]);

    $teacher1 = User::factory()->create([
        'role' => 'teacher',
    ]);

    $teacher2 = User::factory()->create([
        'role' => 'teacher',
        'email_verified_at' => now(),
    ]);

    $course = Course::create([
        'name' => 'Bases de données',
        'session_count' => 24,
    ]);

    $course->sections()->attach($section->id);

    $course->teachers()->attach([
        $teacher1->id,
        $teacher2->id,
    ]);

    $dispenseRequest = new DispenseRequest;

    $dispenseRequest->forceFill([
        'student_id' => $student->id,
        'course_id' => $course->id,
        'basis' => 'Cours similaire réussi avec 15/20.',
        'status' => DispenseRequest::STATUS_AWAITING_OPINION,
        'submitted_at' => now(),
        'completed_at' => now(),
    ])->save();

    $opinion = new DispenseRequestOpinion;

    $opinion->teacher_id = $teacher1->id;

    $dispenseRequest->opinions()->save($opinion);

    $response = $this->actingAs($teacher2)
        ->patch(route('dispense-request-opinions.update', $opinion), [
            'opinion_type' => 'favorable',
            'opinion_comment' => 'Modification non autorisée.',
        ]);

    $response->assertForbidden();

    $this->assertDatabaseHas('dispense_request_opinions', [
        'id' => $opinion->id,
        'opinion_type' => null,
        'opinion_comment' => null,
        'opinion_given_at' => null,
    ]);

    $this->assertDatabaseHas('dispense_requests', [
        'id' => $dispenseRequest->id,
        'status' => DispenseRequest::STATUS_AWAITING_OPINION,
    ]);
});

test('a teacher cannot submit the same opinion twice', function () {
    $section = Section::create([
        'name' => 'Informatique',
    ]);

    $student = User::factory()->create([
        'role' => 'student',
        'section_id' => $section->id,
    ]);

    $teacher1 = User::factory()->create([
        'role' => 'teacher',
        'email_verified_at' => now(),
    ]);

    $teacher2 = User::factory()->create([
        'role' => 'teacher',
    ]);

    $course = Course::create([
        'name' => 'Bases de données',
        'session_count' => 24,
    ]);

    $course->sections()->attach($section->id);

    $course->teachers()->attach([
        $teacher1->id,
        $teacher2->id,
    ]);

    $dispenseRequest = new DispenseRequest;

    $dispenseRequest->forceFill([
        'student_id' => $student->id,
        'course_id' => $course->id,
        'basis' => 'Cours similaire réussi avec 15/20.',
        'status' => DispenseRequest::STATUS_AWAITING_OPINION,
        'submitted_at' => now(),
        'completed_at' => now(),
    ])->save();

    $opinion1 = new DispenseRequestOpinion;
    $opinion1->teacher_id = $teacher1->id;

    $dispenseRequest->opinions()->save($opinion1);

    $opinion2 = new DispenseRequestOpinion;
    $opinion2->teacher_id = $teacher2->id;

    $dispenseRequest->opinions()->save($opinion2);

    $this->actingAs($teacher1)
        ->patch(route('dispense-request-opinions.update', $opinion1), [
            'opinion_type' => 'favorable',
            'opinion_comment' => 'Les compétences sont acquises.',
        ])
        ->assertRedirect(
            route('teacher.dispense-requests.show', $dispenseRequest)
        );

    $response = $this->actingAs($teacher1)
        ->patch(route('dispense-request-opinions.update', $opinion1), [
            'opinion_type' => 'unfavorable',
            'opinion_comment' => 'Modification du premier avis.',
        ]);

    $response->assertForbidden();

    $this->assertDatabaseHas('dispense_request_opinions', [
        'id' => $opinion1->id,
        'opinion_type' => 'favorable',
        'opinion_comment' => 'Les compétences sont acquises.',
    ]);

    $this->assertDatabaseHas('dispense_requests', [
        'id' => $dispenseRequest->id,
        'status' => DispenseRequest::STATUS_AWAITING_OPINION,
    ]);
});

test('a teacher cannot give an opinion on a submitted request', function () {
    $section = Section::create([
        'name' => 'Informatique',
    ]);

    $student = User::factory()->create([
        'role' => 'student',
        'section_id' => $section->id,
    ]);

    $teacher = User::factory()->create([
        'role' => 'teacher',
        'email_verified_at' => now(),
    ]);

    $course = Course::create([
        'name' => 'Bases de données',
        'session_count' => 24,
    ]);

    $course->sections()->attach($section->id);
    $course->teachers()->attach($teacher->id);

    $dispenseRequest = new DispenseRequest;

    $dispenseRequest->forceFill([
        'student_id' => $student->id,
        'course_id' => $course->id,
        'basis' => 'Cours similaire réussi avec 15/20.',
        'status' => DispenseRequest::STATUS_SUBMITTED,
        'submitted_at' => now(),
    ])->save();

    $opinion = new DispenseRequestOpinion;

    $opinion->teacher_id = $teacher->id;

    $dispenseRequest->opinions()->save($opinion);

    $response = $this->actingAs($teacher)
        ->patch(route('dispense-request-opinions.update', $opinion), [
            'opinion_type' => 'favorable',
            'opinion_comment' => 'Les compétences sont acquises.',
        ]);

    $response->assertForbidden();

    $this->assertDatabaseHas('dispense_request_opinions', [
        'id' => $opinion->id,
        'opinion_type' => null,
        'opinion_comment' => null,
        'opinion_given_at' => null,
    ]);

    $this->assertDatabaseHas('dispense_requests', [
        'id' => $dispenseRequest->id,
        'status' => DispenseRequest::STATUS_SUBMITTED,
    ]);
});

test('a student cannot give an opinion on a dispense request', function () {
    $section = Section::create([
        'name' => 'Informatique',
    ]);

    $student = User::factory()->create([
        'role' => 'student',
        'section_id' => $section->id,
        'email_verified_at' => now(),
    ]);

    $teacher = User::factory()->create([
        'role' => 'teacher',
    ]);

    $course = Course::create([
        'name' => 'Bases de données',
        'session_count' => 24,
    ]);

    $course->sections()->attach($section->id);
    $course->teachers()->attach($teacher->id);

    $dispenseRequest = new DispenseRequest;

    $dispenseRequest->forceFill([
        'student_id' => $student->id,
        'course_id' => $course->id,
        'basis' => 'Cours similaire réussi avec 15/20.',
        'status' => DispenseRequest::STATUS_AWAITING_OPINION,
        'submitted_at' => now(),
        'completed_at' => now(),
    ])->save();

    $opinion = new DispenseRequestOpinion;

    $opinion->teacher_id = $teacher->id;

    $dispenseRequest->opinions()->save($opinion);

    $response = $this->actingAs($student)
        ->patch(route('dispense-request-opinions.update', $opinion), [
            'opinion_type' => 'favorable',
            'opinion_comment' => 'Les compétences sont acquises.',
        ]);

    $response->assertForbidden();

    $this->assertDatabaseHas('dispense_request_opinions', [
        'id' => $opinion->id,
        'opinion_type' => null,
        'opinion_comment' => null,
        'opinion_given_at' => null,
    ]);

    $this->assertDatabaseHas('dispense_requests', [
        'id' => $dispenseRequest->id,
        'status' => DispenseRequest::STATUS_AWAITING_OPINION,
    ]);
});

test('a coordinator cannot give an opinion on a dispense request', function () {
    $section = Section::create([
        'name' => 'Informatique',
    ]);

    $student = User::factory()->create([
        'role' => 'student',
        'section_id' => $section->id,
    ]);

    $coordinator = User::factory()->create([
        'role' => 'coordinator',
        'email_verified_at' => now(),
    ]);

    $teacher = User::factory()->create([
        'role' => 'teacher',
    ]);

    $course = Course::create([
        'name' => 'Bases de données',
        'session_count' => 24,
    ]);

    $course->sections()->attach($section->id);
    $course->teachers()->attach($teacher->id);

    $dispenseRequest = new DispenseRequest;

    $dispenseRequest->forceFill([
        'student_id' => $student->id,
        'course_id' => $course->id,
        'basis' => 'Cours similaire réussi avec 15/20.',
        'status' => DispenseRequest::STATUS_AWAITING_OPINION,
        'submitted_at' => now(),
        'completed_at' => now(),
    ])->save();

    $opinion = new DispenseRequestOpinion;

    $opinion->teacher_id = $teacher->id;

    $dispenseRequest->opinions()->save($opinion);

    $response = $this->actingAs($coordinator)
        ->patch(route('dispense-request-opinions.update', $opinion), [
            'opinion_type' => 'favorable',
            'opinion_comment' => 'Les compétences sont acquises.',
        ]);

    $response->assertForbidden();

    $this->assertDatabaseHas('dispense_request_opinions', [
        'id' => $opinion->id,
        'opinion_type' => null,
        'opinion_comment' => null,
        'opinion_given_at' => null,
    ]);

    $this->assertDatabaseHas('dispense_requests', [
        'id' => $dispenseRequest->id,
        'status' => DispenseRequest::STATUS_AWAITING_OPINION,
    ]);
});
