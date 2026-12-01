<?php

use App\Models\Section;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('a coordinator can create a student', function () {
    $coordinator = User::factory()->create([
        'role' => 'coordinator',
        'email_verified_at' => now(),
    ]);

    $section = Section::create([
        'name' => 'Informatique',
    ]);

    $response = $this->actingAs($coordinator)
        ->post(route('users.store'), [
            'first_name' => 'Jean',
            'last_name' => 'Dupont',
            'email' => 'jean@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'student',
            'section_id' => $section->id,
        ]);

    $response->assertRedirect(route('users.index'));

    $this->assertDatabaseHas('users', [
        'email' => 'jean@example.com',
        'role' => 'student',
        'section_id' => $section->id,
    ]);

    $student = User::where('email', 'jean@example.com')->firstOrFail();

    expect(Hash::check('password123', $student->password))
        ->toBeTrue();
});

test('a coordinator can create a teacher', function () {
    $coordinator = User::factory()->create([
        'role' => 'coordinator',
        'email_verified_at' => now(),
    ]);

    $response = $this->actingAs($coordinator)
        ->post(route('users.store'), [
            'first_name' => 'Pierre',
            'last_name' => 'Martin',
            'email' => 'pierre@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'teacher',
        ]);

    $response->assertRedirect(route('users.index'));

    $this->assertDatabaseHas('users', [
        'email' => 'pierre@example.com',
        'role' => 'teacher',
        'section_id' => null,
    ]);
});

test('a coordinator can update a student', function () {
    $coordinator = User::factory()->create([
        'role' => 'coordinator',
        'email_verified_at' => now(),
    ]);

    $section = Section::create([
        'name' => 'Informatique',
    ]);

    $student = User::factory()->create([
        'role' => 'student',
        'section_id' => $section->id,
    ]);

    $response = $this->actingAs($coordinator)
        ->put(route('users.update', $student), [
            'first_name' => 'Jean',
            'last_name' => 'Dupont',
            'email' => $student->email,
            'section_id' => $section->id,
            'address' => 'Bruxelles',
        ]);

    $response->assertRedirect(route('users.index'));

    $this->assertDatabaseHas('users', [
        'id' => $student->id,
        'first_name' => 'Jean',
        'last_name' => 'Dupont',
        'address' => 'Bruxelles',
    ]);
});

test('only a coordinator can create users', function (string $role) {
    $user = User::factory()->create([
        'role' => $role,
        'email_verified_at' => now(),
    ]);

    $response = $this->actingAs($user)
        ->post(route('users.store'), [
            'first_name' => 'Jean',
            'last_name' => 'Dupont',
            'email' => 'jean@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'teacher',
        ]);

    $response->assertForbidden();

    $this->assertDatabaseMissing('users', [
        'email' => 'jean@example.com',
    ]);
})->with(['student', 'teacher']);

test('a coordinator cannot create a student without a section', function () {
    $coordinator = User::factory()->create([
        'role' => 'coordinator',
        'email_verified_at' => now(),
    ]);

    $response = $this->actingAs($coordinator)
        ->post(route('users.store'), [
            'first_name' => 'Jean',
            'last_name' => 'Dupont',
            'email' => 'jean@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'student',
        ]);

    $response->assertSessionHasErrors('section_id');

    $this->assertDatabaseMissing('users', [
        'email' => 'jean@example.com',
    ]);
});

test('a coordinator cannot create a user with an existing email', function () {
    $coordinator = User::factory()->create([
        'role' => 'coordinator',
        'email_verified_at' => now(),
    ]);

    $existingUser = User::factory()->create([
        'email' => 'jean@example.com',
    ]);

    $response = $this->actingAs($coordinator)
        ->post(route('users.store'), [
            'first_name' => 'Jean',
            'last_name' => 'Dupont',
            'email' => $existingUser->email,
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'teacher',
        ]);

    $response->assertSessionHasErrors('email');

    expect(User::where('email', $existingUser->email)->count())
        ->toBe(1);
});

test('a coordinator cannot create another coordinator', function () {
    $coordinator = User::factory()->create([
        'role' => 'coordinator',
        'email_verified_at' => now(),
    ]);

    $response = $this->actingAs($coordinator)
        ->post(route('users.store'), [
            'first_name' => 'Jean',
            'last_name' => 'Dupont',
            'email' => 'jean@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'coordinator',
        ]);

    $response->assertSessionHasErrors('role');

    $this->assertDatabaseMissing('users', [
        'email' => 'jean@example.com',
    ]);
});
