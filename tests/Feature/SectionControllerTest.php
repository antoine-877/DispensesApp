<?php

use App\Models\Section;
use App\Models\User;

test('a coordinator can create a section', function () {
    $coordinator = User::factory()->create([
        'role' => 'coordinator',
        'email_verified_at' => now(),
    ]);

    $response = $this->actingAs($coordinator)
        ->post(route('sections.store'), [
            'name' => 'Comptabilité',
            'level' => 'BES',
        ]);

    $response->assertRedirect(route('sections.index'));

    $this->assertDatabaseHas('sections', [
        'name' => 'Comptabilité',
        'level' => 'BES',
    ]);
});

test('a coordinator can update a section', function () {
    $coordinator = User::factory()->create([
        'role' => 'coordinator',
        'email_verified_at' => now(),
    ]);

    $section = Section::create([
        'name' => 'Informatique',
    ]);

    $response = $this->actingAs($coordinator)
        ->put(route('sections.update', $section), [
            'name' => 'Développement Web',
            'level' => 'Bachelier',
        ]);

    $response->assertRedirect(route('sections.index'));

    $this->assertDatabaseHas('sections', [
        'id' => $section->id,
        'name' => 'Développement Web',
        'level' => 'Bachelier',
    ]);
});

test('only a coordinator can create sections', function (string $role) {
    $user = User::factory()->create([
        'role' => $role,
        'email_verified_at' => now(),
    ]);

    $response = $this->actingAs($user)
        ->post(route('sections.store'), [
            'name' => 'Marketing',
            'level' => 'BES',
        ]);

    $response->assertForbidden();

    $this->assertDatabaseMissing('sections', [
        'name' => 'Marketing',
    ]);
})->with(['student', 'teacher']);

test('a coordinator cannot create a section without a name', function () {
    $coordinator = User::factory()->create([
        'role' => 'coordinator',
        'email_verified_at' => now(),
    ]);

    $response = $this->actingAs($coordinator)
        ->post(route('sections.store'), [
            'name' => '',
            'level' => 'BES',
        ]);

    $response->assertSessionHasErrors('name');

    $this->assertDatabaseCount('sections', 0);
});

test('a coordinator cannot create a section without a level', function () {
    $coordinator = User::factory()->create([
        'role' => 'coordinator',
        'email_verified_at' => now(),
    ]);

    $response = $this->actingAs($coordinator)
        ->post(route('sections.store'), [
            'name' => 'Informatique',
            'level' => '',
        ]);

    $response->assertSessionHasErrors('level');

    $this->assertDatabaseCount('sections', 0);
});

test('a coordinator cannot create a duplicate section', function () {
    $coordinator = User::factory()->create([
        'role' => 'coordinator',
        'email_verified_at' => now(),
    ]);

    Section::create([
        'name' => 'Informatique',
    ]);

    $response = $this->actingAs($coordinator)
        ->post(route('sections.store'), [
            'name' => 'Informatique',
            'level' => 'BES',
        ]);

    $response->assertSessionHasErrors('name');

    $this->assertDatabaseCount('sections', 1);
});
