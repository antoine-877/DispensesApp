<?php

use App\Models\User;
use Laravel\Fortify\Features;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::registration());
});

test('registration screen can be rendered', function () {
    $response = $this->get(route('register'));

    $response->assertOk();
});

test('new users can register', function () {
    $response = $this->post(route('register.store'), [
        'first_name' => 'Test',
        'last_name' => 'User',
        'email' => 'test@example.com',
        'password' => 'Password1234',
        'password_confirmation' => 'Password1234',
        'role' => 'coordinator', // doit être ignoré : le rôle est fixé par le serveur
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));

    $this->assertDatabaseHas('users', [
        'email' => 'test@example.com',
        'first_name' => 'Test',
        'last_name' => 'User',
        'role' => 'student',
        'section_id' => null,
    ]);
});

test('registration stores optional profile fields and ignores the submitted section', function () {
    $this->post(route('register.store'), [
        'first_name' => 'Test',
        'last_name' => 'User',
        'email' => 'test@example.com',
        'password' => 'Password1234',
        'password_confirmation' => 'Password1234',
        'address' => 'Rue du Test 1',
        'phone' => '0470000000',
        'section_id' => 1,
    ]);

    $user = User::where('email', 'test@example.com')->firstOrFail();

    expect($user->address)->toBe('Rue du Test 1')
        ->and($user->phone)->toBe('0470000000')
        ->and($user->section_id)->toBeNull();
});
