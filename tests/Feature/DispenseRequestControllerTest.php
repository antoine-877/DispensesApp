<?php

use App\Mail\DispenseRequestDecisionMail;
use App\Models\Course;
use App\Models\DispenseRequest;
use App\Models\DispenseRequestOpinion;
use App\Models\Section;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

    $section = Section::create([
        'name' => 'Informatique',
    ]);

    $student = User::factory()->create([
        'role' => 'student',
        'section_id' => $section->id,
        'email_verified_at' => now(),
    ]);

    $course = Course::create([
        'name' => 'Bases de données',
        'session_count' => 24,
    ]);

    $course->sections()->attach($section->id);

    $response = $this->actingAs($student)
        ->post(route('dispense-requests.store'), [
            'section_id' => $section->id,
            'course_id' => $course->id,
            'basis' => 'formation',
            'document_types' => ['transcript'],
            'documents_by_type' => [
                'transcript' => [UploadedFile::fake()->create('releve.pdf', 100, 'application/pdf')],
            ],
        ]);

    $response->assertRedirect(route('student.dispense-requests.index'));

    $this->assertDatabaseHas('dispense_requests', [
        'student_id' => $student->id,
        'course_id' => $course->id,
        'status' => DispenseRequest::STATUS_SUBMITTED,
    ]);

    $dispenseRequest = DispenseRequest::where('student_id', $student->id)
        ->firstOrFail();

    expect($dispenseRequest->submitted_at)->not->toBeNull()
        ->and($dispenseRequest->documents()->count())->toBe(1);
});

test('a student can update their draft dispense request', function () {
    $section = Section::create([
        'name' => 'Informatique',
    ]);

    $student = User::factory()->create([
        'role' => 'student',
        'section_id' => $section->id,
        'email_verified_at' => now(),
    ]);

    $course = Course::create([
        'name' => 'Bases de données',
        'session_count' => 24,
    ]);

    $course->sections()->attach($section->id);

    $dispenseRequest = new DispenseRequest;

    $dispenseRequest->forceFill([
        'student_id' => $student->id,
        'course_id' => $course->id,
        'basis' => 'Justification initiale.',
        'status' => DispenseRequest::STATUS_DRAFT,
    ])->save();

    $response = $this->actingAs($student)
        ->put(route('dispense-requests.update', $dispenseRequest), [
            'section_id' => $section->id,
            'course_id' => $course->id,
            'basis' => 'formation',
        ]);

    $response->assertRedirect(
        route('student.dispense-requests.show', $dispenseRequest)
    );

    $this->assertDatabaseHas('dispense_requests', [
        'id' => $dispenseRequest->id,
        'basis' => 'formation',
        'status' => DispenseRequest::STATUS_DRAFT,
    ]);
});

test('a student cannot update another student dispense request', function () {
    $section = Section::create([
        'name' => 'Informatique',
    ]);

    $student1 = User::factory()->create([
        'role' => 'student',
        'section_id' => $section->id,
    ]);

    $student2 = User::factory()->create([
        'role' => 'student',
        'section_id' => $section->id,
        'email_verified_at' => now(),
    ]);

    $course = Course::create([
        'name' => 'Bases de données',
        'session_count' => 24,
    ]);

    $course->sections()->attach($section->id);

    $dispenseRequest = new DispenseRequest;

    $dispenseRequest->forceFill([
        'student_id' => $student1->id,
        'course_id' => $course->id,
        'basis' => 'Justification initiale.',
        'status' => DispenseRequest::STATUS_DRAFT,
    ])->save();

    $response = $this->actingAs($student2)
        ->put(route('dispense-requests.update', $dispenseRequest), [
            'course_id' => $course->id,
            'basis' => 'Modification non autorisée.',
        ]);

    $response->assertForbidden();

    $this->assertDatabaseHas('dispense_requests', [
        'id' => $dispenseRequest->id,
        'basis' => 'Justification initiale.',
    ]);
});

test('a student can submit their draft dispense request', function () {
    $section = Section::create([
        'name' => 'Informatique',
    ]);

    $student = User::factory()->create([
        'role' => 'student',
        'section_id' => $section->id,
        'email_verified_at' => now(),
    ]);

    $course = Course::create([
        'name' => 'Bases de données',
        'session_count' => 24,
    ]);

    $course->sections()->attach($section->id);

    $dispenseRequest = new DispenseRequest;

    $dispenseRequest->forceFill([
        'student_id' => $student->id,
        'course_id' => $course->id,
        'basis' => 'Cours similaire réussi avec 15/20.',
        'status' => DispenseRequest::STATUS_DRAFT,
    ])->save();

    $dispenseRequest->documents()->create([
        'type' => 'transcript',
        'file_path' => 'test/transcript.pdf',
    ]);

    $response = $this->actingAs($student)
        ->patch(route('dispense-requests.submit', $dispenseRequest));

    $response->assertRedirect(
        route('student.dispense-requests.show', $dispenseRequest)
    );

    $this->assertDatabaseHas('dispense_requests', [
        'id' => $dispenseRequest->id,
        'status' => DispenseRequest::STATUS_SUBMITTED,
    ]);

    expect($dispenseRequest->refresh()->submitted_at)->not->toBeNull();
});

test('a coordinator can mark a dispense request as incomplete', function () {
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

    $course = Course::create([
        'name' => 'Bases de données',
        'session_count' => 24,
    ]);

    $course->sections()->attach($section->id);

    $dispenseRequest = new DispenseRequest;

    $dispenseRequest->forceFill([
        'student_id' => $student->id,
        'course_id' => $course->id,
        'basis' => 'Cours similaire réussi avec 15/20.',
        'status' => DispenseRequest::STATUS_SUBMITTED,
        'submitted_at' => now(),
    ])->save();

    $response = $this->actingAs($coordinator)
        ->patch(route('dispense-requests.incomplete', $dispenseRequest), [
            'incomplete_reason' => 'Description du cours manquante.',
        ]);

    $response->assertRedirect(
        route('coordinator.dispense-requests.show', $dispenseRequest)
    );

    $this->assertDatabaseHas('dispense_requests', [
        'id' => $dispenseRequest->id,
        'status' => DispenseRequest::STATUS_INCOMPLETE,
        'incomplete_reason' => 'Description du cours manquante.',
    ]);
});

test('a student can resubmit an incomplete dispense request', function () {
    $section = Section::create([
        'name' => 'Informatique',
    ]);

    $student = User::factory()->create([
        'role' => 'student',
        'section_id' => $section->id,
        'email_verified_at' => now(),
    ]);

    $course = Course::create([
        'name' => 'Bases de données',
        'session_count' => 24,
    ]);

    $course->sections()->attach($section->id);

    $dispenseRequest = new DispenseRequest;

    $dispenseRequest->forceFill([
        'student_id' => $student->id,
        'course_id' => $course->id,
        'basis' => 'Justification corrigée.',
        'status' => DispenseRequest::STATUS_INCOMPLETE,
        'incomplete_reason' => 'Description du cours manquante.',
        'submitted_at' => now()->subDays(2),
    ])->save();

    $dispenseRequest->documents()->create([
        'type' => 'transcript',
        'file_path' => 'test/transcript.pdf',
    ]);

    $response = $this->actingAs($student)
        ->patch(route('dispense-requests.submit', $dispenseRequest));

    $response->assertRedirect(
        route('student.dispense-requests.show', $dispenseRequest)
    );

    $this->assertDatabaseHas('dispense_requests', [
        'id' => $dispenseRequest->id,
        'status' => DispenseRequest::STATUS_SUBMITTED,
        'incomplete_reason' => null,
    ]);

    expect($dispenseRequest->refresh()->submitted_at->isToday())
        ->toBeTrue();
});

test('a coordinator can mark a dispense request as complete', function () {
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
        'status' => DispenseRequest::STATUS_SUBMITTED,
        'submitted_at' => now(),
    ])->save();

    $response = $this->actingAs($coordinator)
        ->patch(route('dispense-requests.complete', $dispenseRequest));

    $response->assertRedirect(
        route('coordinator.dispense-requests.show', $dispenseRequest)
    );

    $this->assertDatabaseHas('dispense_requests', [
        'id' => $dispenseRequest->id,
        'status' => DispenseRequest::STATUS_AWAITING_OPINION,
    ]);

    expect($dispenseRequest->refresh()->completed_at)
        ->not->toBeNull();
});

test('completing a dispense request creates an opinion for each teacher', function () {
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

    $teacher1 = User::factory()->create([
        'role' => 'teacher',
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
        'status' => DispenseRequest::STATUS_SUBMITTED,
        'submitted_at' => now(),
    ])->save();

    $response = $this->actingAs($coordinator)
        ->patch(route('dispense-requests.complete', $dispenseRequest));

    $response->assertRedirect(
        route('coordinator.dispense-requests.show', $dispenseRequest)
    );

    $this->assertDatabaseHas('dispense_request_opinions', [
        'dispense_request_id' => $dispenseRequest->id,
        'teacher_id' => $teacher1->id,
        'opinion_type' => null,
        'opinion_given_at' => null,
    ]);

    $this->assertDatabaseHas('dispense_request_opinions', [
        'dispense_request_id' => $dispenseRequest->id,
        'teacher_id' => $teacher2->id,
        'opinion_type' => null,
        'opinion_given_at' => null,
    ]);

    expect($dispenseRequest->opinions()->count())->toBe(0);
});

test('a teacher cannot decide a dispense request', function () {
    Mail::fake();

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
        'status' => DispenseRequest::STATUS_AWAITING_DECISION,
        'submitted_at' => now()->subDays(3),
        'completed_at' => now()->subDays(2),
    ])->save();

    $opinion = new DispenseRequestOpinion;

    $opinion->forceFill([
        'teacher_id' => $teacher->id,
        'opinion_type' => 'favorable',
        'opinion_comment' => 'Compétences acquises.',
        'opinion_given_at' => now(),
    ]);

    $dispenseRequest->opinions()->save($opinion);

    $response = $this->actingAs($teacher)
        ->patch(route('dispense-requests.decide', $dispenseRequest), [
            'status' => DispenseRequest::STATUS_ACCEPTED,
            'decision_reason' => 'Dispense accordée.',
        ]);

    $response->assertForbidden();

    $this->assertDatabaseHas('dispense_requests', [
        'id' => $dispenseRequest->id,
        'status' => DispenseRequest::STATUS_AWAITING_DECISION,
        'decision_reason' => null,
        'decided_at' => null,
    ]);

    Mail::assertNothingSent();
});

test('a mail server failure does not turn a saved decision into a server error', function () {
    $section = Section::create(['name' => 'Informatique']);
    $student = User::factory()->create(['role' => 'student', 'section_id' => $section->id]);
    $coordinator = User::factory()->create([
        'role' => 'coordinator',
        'email_verified_at' => now(),
    ]);
    $teacher = User::factory()->create(['role' => 'teacher']);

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
        'basis' => 'Cours réussi précédemment.',
        'status' => DispenseRequest::STATUS_AWAITING_DECISION,
        'submitted_at' => now()->subDays(3),
        'completed_at' => now()->subDays(2),
    ])->save();

    $dispenseRequest->opinions()->create([
        'teacher_id' => $teacher->id,
        'opinion_type' => 'favorable',
        'opinion_comment' => 'Compétences acquises.',
        'opinion_given_at' => now()->subDay(),
    ]);

    Mail::shouldReceive('to')
        ->twice()
        ->andThrow(new \RuntimeException('Serveur SMTP indisponible'));

    $response = $this->actingAs($coordinator)
        ->patch(route('dispense-requests.decide', $dispenseRequest), [
            'status' => DispenseRequest::STATUS_ACCEPTED,
            'decision_reason' => 'Dispense accordée après avis favorable.',
        ]);

    $response->assertRedirect(
        route('coordinator.dispense-requests.show', $dispenseRequest)
    );

    $this->assertDatabaseHas('dispense_requests', [
        'id' => $dispenseRequest->id,
        'status' => DispenseRequest::STATUS_ACCEPTED,
        'decision_reason' => 'Dispense accordée après avis favorable.',
    ]);
});
