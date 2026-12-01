<?php

use App\Models\Course;
use App\Models\Section;
use App\Models\User;

test('a coordinator can create a course with teachers and sections', function () {
    $coordinator = User::factory()->create([
        'role' => 'coordinator',
        'email_verified_at' => now(),
    ]);

    $teacher1 = User::factory()->create(['role' => 'teacher']);
    $teacher2 = User::factory()->create(['role' => 'teacher']);

    $section1 = Section::create(['name' => 'Informatique']);
    $section2 = Section::create(['name' => 'Développement Web']);

    $response = $this->actingAs($coordinator)
        ->post(route('courses.store'), [
            'name' => 'Bases de données',
            'session_count' => 24,
            'teacher_ids' => [$teacher1->id, $teacher2->id],
            'section_ids' => [$section1->id, $section2->id],
        ]);

    $response->assertRedirect(route('courses.index'));

    $this->assertDatabaseHas('courses', [
        'name' => 'Bases de données',
        'session_count' => 24,
    ]);

    $course = Course::where('name', 'Bases de données')->firstOrFail();

    expect($course->teachers()->count())->toBe(2);
    expect($course->sections()->count())->toBe(2);

    foreach ([$teacher1, $teacher2] as $teacher) {
        $this->assertDatabaseHas('course_teacher', [
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
        ]);
    }

    foreach ([$section1, $section2] as $section) {
        $this->assertDatabaseHas('course_sections', [
            'course_id' => $course->id,
            'section_id' => $section->id,
        ]);
    }
});

test('a coordinator can update a course with teachers and sections', function () {
    $coordinator = User::factory()->create([
        'role' => 'coordinator',
        'email_verified_at' => now(),
    ]);

    $teacher1 = User::factory()->create(['role' => 'teacher']);
    $teacher2 = User::factory()->create(['role' => 'teacher']);

    $section1 = Section::create(['name' => 'Informatique']);
    $section2 = Section::create(['name' => 'Développement Web']);

    $course = Course::create([
        'name' => 'Bases de données',
        'session_count' => 24,
    ]);

    $course->teachers()->attach($teacher1->id);
    $course->sections()->attach($section1->id);

    $response = $this->actingAs($coordinator)
        ->put(route('courses.update', $course), [
            'name' => 'Bases de données avancées',
            'session_count' => 30,
            'teacher_ids' => [$teacher2->id],
            'section_ids' => [$section2->id],
        ]);

    $response->assertRedirect(route('courses.index'));

    $this->assertDatabaseHas('courses', [
        'id' => $course->id,
        'name' => 'Bases de données avancées',
        'session_count' => 30,
    ]);

    expect($course->teachers()->pluck('users.id')->all())
        ->toBe([$teacher2->id]);

    expect($course->sections()->pluck('sections.id')->all())
        ->toBe([$section2->id]);
});

test('only a coordinator can create courses', function (string $role) {
    $user = User::factory()->create([
        'role' => $role,
        'email_verified_at' => now(),
    ]);

    $teacher = User::factory()->create(['role' => 'teacher']);

    $section = Section::create(['name' => 'Informatique']);

    $response = $this->actingAs($user)
        ->post(route('courses.store'), [
            'name' => 'Programmation PHP',
            'session_count' => 24,
            'teacher_ids' => [$teacher->id],
            'section_ids' => [$section->id],
        ]);

    $response->assertForbidden();

    $this->assertDatabaseMissing('courses', [
        'name' => 'Programmation PHP',
    ]);
})->with(['student', 'teacher']);

test('a coordinator cannot create a course without a teacher', function () {
    $coordinator = User::factory()->create([
        'role' => 'coordinator',
        'email_verified_at' => now(),
    ]);

    $section = Section::create(['name' => 'Informatique']);

    $response = $this->actingAs($coordinator)
        ->post(route('courses.store'), [
            'name' => 'Programmation PHP',
            'session_count' => 24,
            'teacher_ids' => [],
            'section_ids' => [$section->id],
        ]);

    $response->assertSessionHasErrors('teacher_ids');

    $this->assertDatabaseMissing('courses', [
        'name' => 'Programmation PHP',
    ]);
});

test('a coordinator cannot create a course without a section', function () {
    $coordinator = User::factory()->create([
        'role' => 'coordinator',
        'email_verified_at' => now(),
    ]);

    $teacher = User::factory()->create(['role' => 'teacher']);

    $response = $this->actingAs($coordinator)
        ->post(route('courses.store'), [
            'name' => 'Programmation PHP',
            'session_count' => 24,
            'teacher_ids' => [$teacher->id],
            'section_ids' => [],
        ]);

    $response->assertSessionHasErrors('section_ids');

    $this->assertDatabaseMissing('courses', [
        'name' => 'Programmation PHP',
    ]);
});

test('a coordinator cannot assign a student as a teacher', function () {
    $coordinator = User::factory()->create([
        'role' => 'coordinator',
        'email_verified_at' => now(),
    ]);

    $student = User::factory()->create([
        'role' => 'student',
    ]);

    $section = Section::create(['name' => 'Informatique']);

    $response = $this->actingAs($coordinator)
        ->post(route('courses.store'), [
            'name' => 'Programmation PHP',
            'session_count' => 24,
            'teacher_ids' => [$student->id],
            'section_ids' => [$section->id],
        ]);

    $response->assertSessionHasErrors('teacher_ids.0');

    $this->assertDatabaseMissing('courses', [
        'name' => 'Programmation PHP',
    ]);
});

test('a coordinator cannot create a course with an invalid session count', function (int $sessionCount) {
    $coordinator = User::factory()->create([
        'role' => 'coordinator',
        'email_verified_at' => now(),
    ]);

    $teacher = User::factory()->create(['role' => 'teacher']);

    $section = Section::create(['name' => 'Informatique']);

    $response = $this->actingAs($coordinator)
        ->post(route('courses.store'), [
            'name' => 'Programmation PHP',
            'session_count' => $sessionCount,
            'teacher_ids' => [$teacher->id],
            'section_ids' => [$section->id],
        ]);

    $response->assertSessionHasErrors('session_count');

    $this->assertDatabaseMissing('courses', [
        'name' => 'Programmation PHP',
    ]);
})->with([0, -5]);
