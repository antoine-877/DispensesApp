
<?php

use App\Models\Course;
use App\Models\DispenseRequest;
use App\Models\DispenseRequestOpinion;
use App\Models\Section;
use App\Models\User;

/*
|--------------------------------------------------------------------------
| SCÉNARIO THOMAS — DOSSIER INCOMPLET
|--------------------------------------------------------------------------
|
| Vérifie le parcours d'un dossier incomplet :
| - Dépôt initial par Thomas.
| - Document manquant.
| - Retour du dossier par Sophie avec un motif.
| - Ajout du document manquant par Thomas.
| - Préparation de la demande pour sa transmission au professeur.
|
| Les autorisations et la re-soumission via l'interface restent
| à tester lorsque les routes et contrôleurs seront disponibles.
|
*/

it('permet de suivre le parcours de Thomas pour compléter une demande incomplète', function () {

    // 1. Création de la section.
    $section = Section::create([
        'name' => 'Informatique',
    ]);

    // 2. Création des acteurs.
    $thomas = User::factory()->create([
        'first_name' => 'Thomas',
        'last_name' => 'Collignon',
        'email' => 'thomas.collignon@example.com',
        'role' => 'student',
        'section_id' => $section->id,
    ]);

    $sophie = User::factory()->coordinator()->create([
        'first_name' => 'Sophie',
        'last_name' => 'Coordinatrice',
    ]);

    $olivier = User::factory()->teacher()->create([
        'first_name' => 'Olivier',
        'last_name' => 'Lardinois',
    ]);

    // 3. Création du cours.
    $course = Course::create([
        'name' => 'Initiation aux bases de données',
        'session_count' => 24,
    ]);

    $course->sections()->attach($section->id);
    $course->teachers()->attach($olivier->id);

    // 4. Thomas dépose une demande.
    $request = new DispenseRequest();

    $request->forceFill([
        'student_id' => $thomas->id,
        'course_id' => $course->id,
        'status' => DispenseRequest::STATUS_SUBMITTED,
        'basis' => 'Cours similaire déjà suivi.',
        'submitted_at' => now(),
    ])->save();

    // 5. Thomas fournit uniquement son relevé de cotes.
    $request->documents()->create([
        'type' => 'transcript',
        'file_path' => 'documents/thomas/releve-cotes.pdf',
    ]);

    // 6. Sophie vérifie les documents requis.
    $requiredDocuments = [
        'transcript',
        'course_description',
    ];

    $providedDocuments = $request->documents()
        ->pluck('type')
        ->all();

    $missingDocuments = array_values(array_diff(
        $requiredDocuments,
        $providedDocuments
    ));

    expect($missingDocuments)->toBe([
        'course_description',
    ]);

    // Sophie renvoie le dossier en précisant le document manquant.
    $request->forceFill([
        'status' => DispenseRequest::STATUS_INCOMPLETE,
        'incomplete_reason' => 'Le descriptif du cours suivi est manquant.',
    ])->save();

    $request->refresh();

    expect($request->status)
        ->toBe(DispenseRequest::STATUS_INCOMPLETE)
        ->and($request->incomplete_reason)
        ->toBe('Le descriptif du cours suivi est manquant.');

    // 7. Aucun avis ne doit encore être créé pour Olivier.
    expect($request->opinions()->count())->toBe(0);

    // 8. Thomas ajoute le document manquant.
    $request->documents()->create([
        'type' => 'course_description',
        'file_path' => 'documents/thomas/descriptif-cours.pdf',
    ]);

    $providedDocuments = $request->documents()
        ->pluck('type')
        ->all();

    $missingDocuments = array_values(array_diff(
        $requiredDocuments,
        $providedDocuments
    ));

    expect($missingDocuments)->toBe([]);

    // 9. Simulation de la nouvelle soumission après complément.
    $request->forceFill([
        'status' => DispenseRequest::STATUS_AWAITING_OPINION,
        'incomplete_reason' => null,
        'completed_at' => now(),
    ])->save();

    // Création de l'avis en attente d'Olivier.
    $olivierOpinion = new DispenseRequestOpinion();

    $olivierOpinion->forceFill([
        'dispense_request_id' => $request->id,
        'teacher_id' => $olivier->id,
    ])->save();

    $request->refresh();

    // 10. Vérification de l'état après complément.
    expect($request->status)
        ->toBe(DispenseRequest::STATUS_AWAITING_OPINION)
        ->and($request->incomplete_reason)->toBeNull()
        ->and($request->completed_at)->not->toBeNull()
        ->and($request->documents()->count())->toBe(2)
        ->and($request->opinions()->count())->toBe(1)
        ->and($olivierOpinion->isPending())->toBeTrue()
        ->and($request->student->id)->toBe($thomas->id)
        ->and($sophie->isCoordinator())->toBeTrue();
});
