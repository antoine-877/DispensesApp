<?php

use App\Models\Course;
use App\Models\Section;
use App\Models\User;
use Illuminate\Support\Facades\Route;

test('a coordinator can read the course index and its persisted course data', function () {
    $coordinator = User::factory()->coordinator()->create();
    $course = Course::create([
        'name' => 'Bases de données',
        'session_count' => 24,
    ]);

    $this->actingAs($coordinator)
        ->get(route('courses.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Courses/Index')
            ->where('courses.0.id', $course->id)
            ->where('courses.0.name', 'Bases de données')
            ->where('courses.0.session_count', 24));
});

test('a coordinator cannot create a course with missing or inconsistent data', function (array $invalidFields, array $errors) {
    $coordinator = User::factory()->coordinator()->create();
    $teacher = User::factory()->teacher()->create();
    $section = Section::create(['name' => 'Informatique']);
    $payload = [
        'name' => 'Bases de données',
        'session_count' => 24,
        'teacher_ids' => [$teacher->id],
        'section_ids' => [$section->id],
    ];

    $response = $this->actingAs($coordinator)
        ->post(route('courses.store'), [...$payload, ...$invalidFields]);

    $response->assertSessionHasErrors($errors);
    $this->assertDatabaseMissing('courses', ['name' => 'Bases de données']);
})->with([
    'missing name' => [['name' => ''], ['name']],
    'missing session count' => [['session_count' => null], ['session_count']],
    'invalid teacher id' => [['teacher_ids' => [999999]], ['teacher_ids.0']],
    'invalid section id' => [['section_ids' => [999999]], ['section_ids.0']],
]);

test('a coordinator cannot update a course with invalid data', function () {
    $coordinator = User::factory()->coordinator()->create();
    $course = Course::create([
        'name' => 'Bases de données',
        'session_count' => 24,
    ]);

    $response = $this->actingAs($coordinator)
        ->put(route('courses.update', $course), [
            'name' => '',
            'session_count' => 0,
            'teacher_ids' => [],
            'section_ids' => [],
        ]);

    $response->assertSessionHasErrors(['name', 'session_count', 'teacher_ids', 'section_ids']);
    $this->assertDatabaseHas('courses', [
        'id' => $course->id,
        'name' => 'Bases de données',
        'session_count' => 24,
    ]);
});

test('students and teachers cannot update a course', function (string $role) {
    $user = User::factory()->create(['role' => $role]);
    $course = Course::create([
        'name' => 'Bases de données',
        'session_count' => 24,
    ]);
    $teacher = User::factory()->teacher()->create();
    $section = Section::create(['name' => 'Informatique']);

    $this->actingAs($user)
        ->put(route('courses.update', $course), [
            'name' => 'Tentative de modification',
            'session_count' => 30,
            'teacher_ids' => [$teacher->id],
            'section_ids' => [$section->id],
        ])
        ->assertForbidden();

    $this->assertDatabaseHas('courses', [
        'id' => $course->id,
        'name' => 'Bases de données',
        'session_count' => 24,
    ]);
})->with(['student', 'teacher']);

test('an admin can access and update a course', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $course = Course::create([
        'name' => 'Bases de données',
        'session_count' => 24,
    ]);
    $teacher = User::factory()->teacher()->create();
    $section = Section::create(['name' => 'Informatique']);

    $this->actingAs($admin)
        ->get(route('courses.index'))
        ->assertOk();

    $this->actingAs($admin)
        ->get(route('courses.edit', $course))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Courses/Edit')
            ->where('course.id', $course->id));

    $this->actingAs($admin)
        ->put(route('courses.update', $course), [
            'name' => 'Bases de données avancées',
            'session_count' => 30,
            'teacher_ids' => [$teacher->id],
            'section_ids' => [$section->id],
        ])
        ->assertRedirect(route('courses.index'));

    $this->assertDatabaseHas('courses', [
        'id' => $course->id,
        'name' => 'Bases de données avancées',
        'session_count' => 30,
    ]);
});

test('unauthenticated users cannot access course management', function () {
    $this->get(route('courses.index'))->assertRedirect(route('login'));
    $this->post(route('courses.store'), [])->assertRedirect(route('login'));
});

test('course deletion is not available in the current business rules', function () {
    $coordinator = User::factory()->coordinator()->create();
    $course = Course::create([
        'name' => 'Bases de données',
        'session_count' => 24,
    ]);

    expect(Route::has('courses.destroy'))->toBeFalse();

    $this->actingAs($coordinator)
        ->delete("/courses/{$course->id}")
        ->assertStatus(405);

    $this->assertDatabaseHas('courses', ['id' => $course->id]);
});
