<?php

use App\Models\Course;
use App\Models\Section;
use App\Models\User;

test('a coordinator can change the number of sessions on a course', function () {
    $coordinator = User::factory()->coordinator()->create();
    $teacher = User::factory()->teacher()->create();
    $section = Section::create(['name' => 'Informatique']);
    $course = Course::create([
        'name' => 'Bases de données',
        'session_count' => 24,
    ]);

    $this->actingAs($coordinator)
        ->put(route('courses.update', $course), [
            'name' => $course->name,
            'session_count' => 30,
            'teacher_ids' => [$teacher->id],
            'section_ids' => [$section->id],
        ])
        ->assertRedirect(route('courses.index'));

    $this->assertDatabaseHas('courses', [
        'id' => $course->id,
        'session_count' => 30,
    ]);
});

test('a coordinator cannot set an invalid number of sessions', function (mixed $sessionCount) {
    $coordinator = User::factory()->coordinator()->create();
    $teacher = User::factory()->teacher()->create();
    $section = Section::create(['name' => 'Informatique']);
    $course = Course::create([
        'name' => 'Bases de données',
        'session_count' => 24,
    ]);

    $this->actingAs($coordinator)
        ->put(route('courses.update', $course), [
            'name' => $course->name,
            'session_count' => $sessionCount,
            'teacher_ids' => [$teacher->id],
            'section_ids' => [$section->id],
        ])
        ->assertSessionHasErrors('session_count');

    $this->assertDatabaseHas('courses', [
        'id' => $course->id,
        'session_count' => 24,
    ]);
})->with([0, -1, 'not-a-number']);

test('non-coordinators cannot change the number of sessions', function (string $role) {
    $user = User::factory()->create(['role' => $role]);
    $course = Course::create([
        'name' => 'Bases de données',
        'session_count' => 24,
    ]);

    $this->actingAs($user)
        ->put(route('courses.update', $course), [])
        ->assertForbidden();

    $this->assertDatabaseHas('courses', [
        'id' => $course->id,
        'session_count' => 24,
    ]);
})->with(['student', 'teacher', 'admin']);
