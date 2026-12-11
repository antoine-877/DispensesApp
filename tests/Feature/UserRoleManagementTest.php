<?php

use App\Models\Section;
use App\Models\User;

test('a coordinator can assign an operational role', function () {
    $coordinator = User::factory()->coordinator()->create();
    $student = User::factory()->create(['role' => 'student']);

    $this->actingAs($coordinator)
        ->put(route('coordinator.users.update', $student), [
            'first_name' => $student->first_name,
            'last_name' => $student->last_name,
            'email' => $student->email,
            'role' => 'teacher',
            'section_id' => null,
        ])
        ->assertRedirect(route('coordinator.users.index'));

    $this->assertDatabaseHas('users', [
        'id' => $student->id,
        'role' => 'teacher',
        'section_id' => null,
    ]);
});

test('a coordinator cannot assign admin to another user', function () {
    $coordinator = User::factory()->coordinator()->create();
    $student = User::factory()->create(['role' => 'student']);

    $this->actingAs($coordinator)
        ->put(route('coordinator.users.update', $student), [
            'first_name' => $student->first_name,
            'last_name' => $student->last_name,
            'email' => $student->email,
            'role' => 'admin',
            'section_id' => null,
        ])
        ->assertSessionHasErrors('role');

    $this->assertDatabaseHas('users', ['id' => $student->id, 'role' => 'student']);
});

test('a coordinator cannot change their own privileges', function () {
    $coordinator = User::factory()->coordinator()->create();

    $this->actingAs($coordinator)
        ->put(route('coordinator.users.update', $coordinator), [
            'first_name' => $coordinator->first_name,
            'last_name' => $coordinator->last_name,
            'email' => $coordinator->email,
            'role' => 'admin',
            'section_id' => null,
        ])
        ->assertForbidden();

    $this->assertDatabaseHas('users', ['id' => $coordinator->id, 'role' => 'coordinator']);
});

test('a coordinator cannot change another coordinator role', function () {
    $coordinator = User::factory()->coordinator()->create();
    $otherCoordinator = User::factory()->coordinator()->create();

    $this->actingAs($coordinator)
        ->put(route('coordinator.users.update', $otherCoordinator), [
            'role' => 'teacher',
        ])
        ->assertNotFound();

    $this->assertDatabaseHas('users', [
        'id' => $otherCoordinator->id,
        'role' => 'coordinator',
    ]);
});

test('an administrator can assign admin and coordinator roles', function (string $role) {
    $admin = User::factory()->create(['role' => 'admin']);
    $user = User::factory()->create([
        'role' => 'student',
        'first_name' => 'Alice',
        'last_name' => 'Martin',
        'email' => 'alice@example.test',
        'address' => 'Adresse initiale',
        'phone' => '0470000000',
    ]);

    $this->actingAs($admin)
        ->put(route('admin.users.update-role', $user), [
            'role' => $role,
            'first_name' => 'Prénom falsifié',
            'last_name' => 'Nom falsifié',
            'email' => 'modifie@example.test',
            'address' => 'Adresse falsifiée',
            'phone' => '0499999999',
        ])
        ->assertRedirect(route('admin.users.index'));

    $this->assertDatabaseHas('users', [
        'id' => $user->id,
        'role' => $role,
        'section_id' => null,
        'first_name' => 'Alice',
        'last_name' => 'Martin',
        'email' => 'alice@example.test',
        'address' => 'Adresse initiale',
        'phone' => '0470000000',
    ]);
})->with(['admin', 'coordinator']);

test('an administrator can assign other permitted operational roles', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $section = Section::create(['name' => 'Informatique', 'level' => 'BES']);
    $student = User::factory()->create([
        'role' => 'student',
        'section_id' => $section->id,
    ]);

    $this->actingAs($admin)
        ->put(route('coordinator.users.update', $student), [
            'first_name' => 'Prénom falsifié',
            'last_name' => 'Nom falsifié',
            'email' => 'modifie@example.test',
            'role' => 'teacher',
            'section_id' => $section->id,
            'address' => 'Adresse falsifiée',
            'phone' => '0499999999',
        ])
        ->assertRedirect(route('coordinator.users.index'));

    $this->assertDatabaseHas('users', [
        'id' => $student->id,
        'role' => 'teacher',
        'section_id' => null,
        'first_name' => $student->first_name,
        'last_name' => $student->last_name,
        'email' => $student->email,
        'address' => $student->address,
        'phone' => $student->phone,
    ]);
});

test('an administrator can change a user role back according to the role rules', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $user = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->put(route('admin.users.update-role', $user), ['role' => 'coordinator'])
        ->assertRedirect(route('admin.users.index'));

    $this->assertDatabaseHas('users', ['id' => $user->id, 'role' => 'coordinator']);
});

test('only an administrator can change a coordinator role', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $coordinator = User::factory()->coordinator()->create();

    $this->actingAs($admin)
        ->put(route('admin.users.update-role', $coordinator), ['role' => 'admin'])
        ->assertRedirect(route('admin.users.index'));

    $this->assertDatabaseHas('users', [
        'id' => $coordinator->id,
        'role' => 'admin',
    ]);
});

test('an administrator cannot change their own role', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->put(route('admin.users.update-role', $admin), ['role' => 'coordinator'])
        ->assertForbidden();

    $this->assertDatabaseHas('users', ['id' => $admin->id, 'role' => 'admin']);
});

test('standard users cannot modify roles through either management endpoint', function (string $role) {
    $user = User::factory()->create(['role' => $role]);
    $target = User::factory()->create(['role' => 'student']);

    $this->actingAs($user)
        ->put(route('coordinator.users.update', $target), [
            'first_name' => $target->first_name,
            'last_name' => $target->last_name,
            'email' => $target->email,
            'role' => 'teacher',
            'section_id' => null,
        ])
        ->assertForbidden();

    $this->actingAs($user)
        ->put(route('admin.users.update-role', $target), ['role' => 'admin'])
        ->assertForbidden();

    $this->assertDatabaseHas('users', ['id' => $target->id, 'role' => 'student']);
})->with(['student', 'teacher']);

test('unauthenticated users cannot access role management endpoints', function () {
    $target = User::factory()->create(['role' => 'student']);

    $this->put(route('coordinator.users.update', $target), [])
        ->assertRedirect(route('login'));
    $this->put(route('admin.users.update-role', $target), ['role' => 'admin'])
        ->assertRedirect(route('login'));

    $this->assertDatabaseHas('users', ['id' => $target->id, 'role' => 'student']);
});
