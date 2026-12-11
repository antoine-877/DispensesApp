<?php

use App\Models\Course;
use App\Models\DispenseRequest;
use App\Models\DispenseRequestOpinion;
use App\Models\Document;
use App\Models\Section;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');

    $this->section = Section::create([
        'name' => 'Informatique',
    ]);

    $this->student = User::factory()->create([
        'role' => 'student',
        'section_id' => $this->section->id,
        'email_verified_at' => now(),
    ]);

    $this->otherStudent = User::factory()->create([
        'role' => 'student',
        'section_id' => $this->section->id,
        'email_verified_at' => now(),
    ]);

    $this->teacher = User::factory()->create([
        'role' => 'teacher',
        'email_verified_at' => now(),
    ]);

    $this->otherTeacher = User::factory()->create([
        'role' => 'teacher',
        'email_verified_at' => now(),
    ]);

    $this->coordinator = User::factory()->create([
        'role' => 'coordinator',
        'email_verified_at' => now(),
    ]);

    $this->admin = User::factory()->create([
        'role' => 'admin',
        'email_verified_at' => now(),
    ]);

    $this->course = Course::create([
        'name' => 'Bases de données',
        'session_count' => 24,
    ]);

    $this->course->sections()->attach($this->section->id);
    $this->course->teachers()->attach($this->teacher->id);

    $this->dispenseRequest = new DispenseRequest;

    $this->dispenseRequest->forceFill([
        'student_id' => $this->student->id,
        'course_id' => $this->course->id,
        'basis' => 'Cours similaire réussi avec 15/20.',
        'status' => DispenseRequest::STATUS_DRAFT,
    ])->save();
});

function createTestDocument(DispenseRequest $dispenseRequest): Document
{
    $path = 'dispense-documents/justificatif.pdf';

    Storage::disk('local')->put($path, 'Document fictif');

    return $dispenseRequest->documents()->create([
        'type' => 'transcript',
        'file_path' => $path,
    ]);
}

// TESTS 1 ET 2 : AJOUT AUTORISÉ

test('a student can upload a document to an editable request', function ($status) {
    $this->dispenseRequest->forceFill([
        'status' => $status,
    ])->save();

    $response = $this->actingAs($this->student)
        ->post(route('documents.store', $this->dispenseRequest), [
            'type' => 'transcript',
            'file' => UploadedFile::fake()
                ->create('justificatif.pdf', 100, 'application/pdf'),
        ]);

    $response->assertRedirect(
        route('student.dispense-requests.show', $this->dispenseRequest)
    );

    $document = $this->dispenseRequest->documents()->firstOrFail();

    expect($document->type)->toBe('transcript');

    Storage::disk('local')->assertExists($document->file_path);
})->with([
    'draft',
    'incomplete',
]);

// TEST 3 : AJOUT INTERDIT APRÈS DÉPÔT

test('a student cannot upload a document to a submitted request', function () {
    $this->dispenseRequest->forceFill([
        'status' => DispenseRequest::STATUS_SUBMITTED,
    ])->save();

    $this->actingAs($this->student)
        ->post(route('documents.store', $this->dispenseRequest), [
            'type' => 'transcript',
            'file' => UploadedFile::fake()
                ->create('justificatif.pdf', 100, 'application/pdf'),
        ])
        ->assertForbidden();

    expect($this->dispenseRequest->documents()->count())->toBe(0);
});

// TEST 4 : FORMAT NON AUTORISÉ

test('a student cannot upload an invalid file format', function () {
    $this->actingAs($this->student)
        ->post(route('documents.store', $this->dispenseRequest), [
            'type' => 'transcript',
            'file' => UploadedFile::fake()
                ->create('document.txt', 100, 'text/plain'),
        ])
        ->assertSessionHasErrors('file');

    expect($this->dispenseRequest->documents()->count())->toBe(0);
});

// TEST 5 : FICHIER TROP VOLUMINEUX

test('a student cannot upload a file larger than the maximum size', function () {
    $this->actingAs($this->student)
        ->post(route('documents.store', $this->dispenseRequest), [
            'type' => 'transcript',
            'file' => UploadedFile::fake()
                ->create('document.pdf', 11000, 'application/pdf'),
        ])
        ->assertSessionHasErrors('file');

    expect($this->dispenseRequest->documents()->count())->toBe(0);
});

// TESTS 6, 7 ET 8 : TÉLÉCHARGEMENTS AUTORISÉS

test('an authorized user can download a document', function ($actor) {
    $this->dispenseRequest->forceFill([
        'status' => DispenseRequest::STATUS_AWAITING_OPINION,
        'submitted_at' => now(),
        'completed_at' => now(),
    ])->save();

    $opinion = new DispenseRequestOpinion;
    $opinion->teacher_id = $this->teacher->id;

    $this->dispenseRequest->opinions()->save($opinion);

    $document = createTestDocument($this->dispenseRequest);

    $this->actingAs($this->{$actor})
        ->get(route('documents.download', $document))
        ->assertDownload();
})->with([
    'student',
    'teacher',
    'coordinator',
    'admin',
]);

// TESTS 9 ET 10 : TÉLÉCHARGEMENTS INTERDITS

test('an unauthorized user cannot download a document', function ($actor) {
    $this->dispenseRequest->forceFill([
        'status' => DispenseRequest::STATUS_AWAITING_OPINION,
        'submitted_at' => now(),
        'completed_at' => now(),
    ])->save();

    $opinion = new DispenseRequestOpinion;
    $opinion->teacher_id = $this->teacher->id;

    $this->dispenseRequest->opinions()->save($opinion);

    $document = createTestDocument($this->dispenseRequest);

    $this->actingAs($this->{$actor})
        ->get(route('documents.download', $document))
        ->assertForbidden();
})->with([
    'otherStudent',
    'otherTeacher',
]);

// TEST 11 : SUPPRESSION AUTORISÉE

test('a student can delete a document from a draft request', function () {
    $document = createTestDocument($this->dispenseRequest);

    $this->actingAs($this->student)
        ->delete(route('documents.destroy', $document))
        ->assertRedirect(
            route('student.dispense-requests.show', $this->dispenseRequest)
        );

    $this->assertDatabaseMissing('documents', [
        'id' => $document->id,
    ]);

    Storage::disk('local')->assertMissing($document->file_path);
});

// TEST 12 : SUPPRESSION INTERDITE APRÈS DÉPÔT

test('a student cannot delete a document from a submitted request', function () {
    $this->dispenseRequest->forceFill([
        'status' => DispenseRequest::STATUS_SUBMITTED,
    ])->save();

    $document = createTestDocument($this->dispenseRequest);

    $this->actingAs($this->student)
        ->delete(route('documents.destroy', $document))
        ->assertForbidden();

    $this->assertDatabaseHas('documents', [
        'id' => $document->id,
    ]);

    Storage::disk('local')->assertExists($document->file_path);
});
