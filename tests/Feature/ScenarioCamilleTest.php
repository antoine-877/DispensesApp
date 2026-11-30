
<?php

use App\Models\Course;
use App\Models\DispenseRequest;
use App\Models\DispenseRequestOpinion;
use App\Models\Section;
use App\Models\User;

/*
|--------------------------------------------------------------------------
| SCÉNARIO CAMILLE — DEMANDE COMPLÈTE
|--------------------------------------------------------------------------
|
| Vérifie le parcours d'une demande complète :
| - Dépôt par Camille.
| - Vérification des documents par Sophie.
| - Transmission à Olivier uniquement.
| - Avis favorable d'Olivier.
| - Décision finale favorable de Sophie.
|
| Les actions métier sont simulées par des écritures en base.
| Les autorisations et notifications restent à tester.
|
*/

it('permet de suivre le parcours de Camille pour une demande complète', function () {

    // 1. Création de la section.
    $section = Section::create([
        'name' => 'Informatique',
    ]);

    // 2. Création des acteurs.
    $camille = User::factory()->create([
        'first_name' => 'Camille',
        'last_name' => 'Dethier',
        'email' => 'camille.dethier@example.com',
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

    $nadia = User::factory()->teacher()->create([
        'first_name' => 'Nadia',
        'last_name' => 'Renard',
    ]);

    // 3. Création du cours.
    $course = Course::create([
        'name' => 'Initiation aux bases de données',
        'session_count' => 24,
    ]);

    $course->sections()->attach($section->id);

    // Seul Olivier enseigne ce cours dans ce scénario.
    $course->teachers()->attach($olivier->id);

    // 4. Camille dépose sa demande.
    $request = new DispenseRequest();

    $request->forceFill([
        'student_id' => $camille->id,
        'course_id' => $course->id,
        'status' => DispenseRequest::STATUS_SUBMITTED,
        'basis' => 'Cours similaire réussi avec 15/20.',
        'submitted_at' => now(),
    ])->save();

    // 5. Camille fournit les deux documents requis.
    $request->documents()->createMany([
        [
            'type' => 'transcript',
            'file_path' => 'documents/camille/releve-cotes.pdf',
        ],
        [
            'type' => 'course_description',
            'file_path' => 'documents/camille/descriptif-cours.pdf',
        ],
    ]);

    // 6. Sophie vérifie la complétude du dossier.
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

    expect($missingDocuments)->toBe([]);

    // Simulation de la transmission à Olivier.
    $request->forceFill([
        'status' => DispenseRequest::STATUS_AWAITING_OPINION,
        'completed_at' => now(),
    ])->save();

    // 7. Création de l'avis d'Olivier uniquement.
    $olivierOpinion = new DispenseRequestOpinion();

    $olivierOpinion->forceFill([
        'dispense_request_id' => $request->id,
        'teacher_id' => $olivier->id,
    ])->save();

    // Nadia ne doit pas recevoir d'avis pour cette demande.
    expect($request->opinions()->count())->toBe(1)
        ->and(
            $request->opinions()
                ->where('teacher_id', $olivier->id)
                ->exists()
        )->toBeTrue()
        ->and(
            $request->opinions()
                ->where('teacher_id', $nadia->id)
                ->exists()
        )->toBeFalse();

    // 8. Olivier transmet son avis favorable.
    $olivierOpinion->forceFill([
        'opinion_type' => DispenseRequest::OPINION_FAVORABLE,
        'opinion_comment' => 'Les acquis de Camille correspondent au contenu du cours.',
        'opinion_given_at' => now(),
    ])->save();

    expect($olivierOpinion->isPending())->toBeFalse()
        ->and($olivierOpinion->opinion_type)
        ->toBe(DispenseRequest::OPINION_FAVORABLE)
        ->and($olivierOpinion->opinion_comment)
        ->toBe('Les acquis de Camille correspondent au contenu du cours.');

    // 9. Sophie prend la décision finale.
    $request->forceFill([
        'status' => DispenseRequest::STATUS_ACCEPTED,
        'decision_reason' => 'La demande est acceptée au vu des acquis présentés.',
        'decided_at' => now(),
    ])->save();

    $request->refresh();

    // 10. Vérification du résultat final.
    expect($request->status)
        ->toBe(DispenseRequest::STATUS_ACCEPTED)
        ->and($request->decision_reason)->not->toBeNull()
        ->and($request->decided_at)->not->toBeNull()
        ->and($request->student->id)->toBe($camille->id)
        ->and($request->course->id)->toBe($course->id)
        ->and($sophie->isCoordinator())->toBeTrue();
});
