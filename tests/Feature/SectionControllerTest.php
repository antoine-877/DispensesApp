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
        ]);

    $response->assertRedirect(route('sections.index'));

    $this->assertDatabaseHas('sections', [
        'name' => 'Comptabilité',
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
        ]);

    $response->assertRedirect(route('sections.index'));

    $this->assertDatabaseHas('sections', [
        'id' => $section->id,
        'name' => 'Développement Web',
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
        ]);

    $response->assertSessionHasErrors('name');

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
        ]);

    $response->assertSessionHasErrors('name');

    $this->assertDatabaseCount('sections', 1);
});
