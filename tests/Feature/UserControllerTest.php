<?php

use App\Models\Section;
use App\Models\User;

test('the coordinator user list includes the signed-in coordinator', function () {
    $coordinator = User::factory()->coordinator()->create();

    $this->actingAs($coordinator)
        ->get(route('coordinator.users.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Coordinator/UserList/Index')
            ->where('users.data', fn ($users) => collect($users)
                ->contains('id', $coordinator->id)));
});

test('a coordinator can change only a user role', function () {
    $coordinator = User::factory()->coordinator()->create();
    $section = Section::create(['name' => 'Informatique']);
    $student = User::factory()->create([
        'role' => 'student',
        'section_id' => $section->id,
        'first_name' => 'Jean',
        'last_name' => 'Dupont',
        'email' => 'jean@example.test',
        'address' => 'Adresse initiale',
        'phone' => '0470000000',
        'email_verified_at' => now(),
    ]);

    $response = $this->actingAs($coordinator)
        ->put(route('coordinator.users.update', $student), [
            'first_name' => 'Prénom falsifié',
            'last_name' => 'Nom falsifié',
            'email' => 'modifie@example.test',
            'role' => 'teacher',
            'section_id' => null,
            'address' => 'Adresse falsifiée',
            'phone' => '0499999999',
        ]);

    $response->assertRedirect(route('coordinator.users.index'));

    $this->assertDatabaseHas('users', [
        'id' => $student->id,
        'first_name' => 'Jean',
        'last_name' => 'Dupont',
        'email' => 'jean@example.test',
        'role' => 'teacher',
        'section_id' => null,
        'address' => 'Adresse initiale',
        'phone' => '0470000000',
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
