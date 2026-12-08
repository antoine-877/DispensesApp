<?php

use App\Models\Section;
use App\Models\User;

test('a coordinator can update a student profile and assign an allowed role', function () {
    $coordinator = User::factory()->coordinator()->create();
    $section = Section::create(['name' => 'Informatique']);
    $student = User::factory()->create([
        'role' => 'student',
        'section_id' => $section->id,
    ]);

    $response = $this->actingAs($coordinator)
        ->put(route('coordinator.users.update', $student), [
            'first_name' => 'Jean',
            'last_name' => 'Dupont',
            'email' => $student->email,
            'role' => 'teacher',
            'section_id' => null,
            'address' => 'Bruxelles',
            'phone' => '0470000000',
        ]);

    $response->assertRedirect(route('coordinator.users.index'));

    $this->assertDatabaseHas('users', [
        'id' => $student->id,
        'first_name' => 'Jean',
        'last_name' => 'Dupont',
        'role' => 'teacher',
        'section_id' => null,
        'address' => 'Bruxelles',
    ]);
});

test('a coordinator cannot assign the admin role through profile update', function () {
    $coordinator = User::factory()->coordinator()->create();
    $student = User::factory()->create(['role' => 'student']);

    $response = $this->actingAs($coordinator)
        ->put(route('coordinator.users.update', $student), [
            'first_name' => $student->first_name,
            'last_name' => $student->last_name,
            'email' => $student->email,
            'role' => 'admin',
            'section_id' => null,
        ]);

    $response->assertSessionHasErrors('role');

    $this->assertDatabaseHas('users', [
        'id' => $student->id,
        'role' => 'student',
    ]);
});
