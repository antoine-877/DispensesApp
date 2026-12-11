<?php

use App\Models\Section;
use App\Models\User;
use Illuminate\Support\Facades\Route;

test('a coordinator can create and modify a section', function () {
    $coordinator = User::factory()->coordinator()->create();

    $this->actingAs($coordinator)
        ->post(route('sections.store'), [
            'name' => 'Comptabilité',
            'level' => 'BES',
        ])
        ->assertRedirect(route('sections.index'));

    $section = Section::where('name', 'Comptabilité')->firstOrFail();

    $this->assertDatabaseHas('sections', [
        'id' => $section->id,
        'name' => 'Comptabilité',
        'level' => 'BES',
    ]);

    $this->actingAs($coordinator)
        ->put(route('sections.update', $section), [
            'name' => 'Comptabilité supérieure',
            'level' => 'Bachelier',
        ])
        ->assertRedirect(route('sections.index'));

    $this->assertDatabaseHas('sections', [
        'id' => $section->id,
        'name' => 'Comptabilité supérieure',
        'level' => 'Bachelier',
    ]);
});

test('a coordinator cannot update a section with invalid data', function () {
    $coordinator = User::factory()->coordinator()->create();
    $section = Section::create(['name' => 'Comptabilité', 'level' => 'BES']);

    $this->actingAs($coordinator)
        ->put(route('sections.update', $section), [
            'name' => '',
            'level' => '',
        ])
        ->assertSessionHasErrors(['name', 'level']);

    $this->assertDatabaseHas('sections', [
        'id' => $section->id,
        'name' => 'Comptabilité',
        'level' => 'BES',
    ]);
});

test('students and teachers cannot create or modify a section', function (string $role) {
    $user = User::factory()->create(['role' => $role]);
    $section = Section::create(['name' => 'Comptabilité', 'level' => 'BES']);

    $this->actingAs($user)
        ->post(route('sections.store'), [
            'name' => 'Marketing',
            'level' => 'BES',
        ])
        ->assertForbidden();

    $this->actingAs($user)
        ->put(route('sections.update', $section), [
            'name' => 'Marketing',
            'level' => 'Bachelier',
        ])
        ->assertForbidden();

    $this->assertDatabaseMissing('sections', ['name' => 'Marketing']);
    $this->assertDatabaseHas('sections', ['id' => $section->id, 'name' => 'Comptabilité']);
})->with(['student', 'teacher']);

test('an admin can access and create and update sections', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $section = Section::create(['name' => 'Comptabilité', 'level' => 'BES']);

    $this->actingAs($admin)
        ->get(route('sections.index'))
        ->assertOk();

    $this->actingAs($admin)
        ->get(route('sections.edit', $section))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Sections/Edit')
            ->where('section.id', $section->id));

    $this->actingAs($admin)
        ->post(route('sections.store'), [
            'name' => 'Marketing',
            'level' => 'Bachelier',
        ])
        ->assertRedirect(route('sections.index'));

    $this->actingAs($admin)
        ->put(route('sections.update', $section), [
            'name' => 'Comptabilité supérieure',
            'level' => 'Bachelier',
        ])
        ->assertRedirect(route('sections.index'));

    $this->assertDatabaseHas('sections', [
        'id' => $section->id,
        'name' => 'Comptabilité supérieure',
        'level' => 'Bachelier',
    ]);
    $this->assertDatabaseHas('sections', [
        'name' => 'Marketing',
        'level' => 'Bachelier',
    ]);
});

test('unauthenticated users cannot manage sections', function () {
    $section = Section::create(['name' => 'Comptabilité', 'level' => 'BES']);

    $this->get(route('sections.index'))->assertRedirect(route('login'));
    $this->post(route('sections.store'), [])->assertRedirect(route('login'));
    $this->put(route('sections.update', $section), [])->assertRedirect(route('login'));
});

test('section deletion is not available in the current business rules', function () {
    $coordinator = User::factory()->coordinator()->create();
    $section = Section::create(['name' => 'Comptabilité', 'level' => 'BES']);

    expect(Route::has('sections.destroy'))->toBeFalse();

    $this->actingAs($coordinator)
        ->delete("/sections/{$section->id}")
        ->assertStatus(405);

    $this->assertDatabaseHas('sections', ['id' => $section->id]);
});
