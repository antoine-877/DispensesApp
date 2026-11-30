
<?php

use App\Models\Course;
use App\Models\DispenseRequest;
use App\Models\DispenseRequestOpinion;
use App\Models\Section;
use App\Models\User;

/*
|--------------------------------------------------------------------------
| SCÉNARIO LÉA — DEUX PROFESSEURS
|--------------------------------------------------------------------------
|
| Vérifie le parcours d'une demande nécessitant deux avis :
| - Dépôt par Léa.
| - Vérification des documents par Sophie.
| - Transmission à Olivier et Nadia.
| - Avis indépendants des deux professeurs.
| - Décision finale de Sophie après les deux avis.
|
| La règle qui interdit réellement une décision prématurée
| reste à implémenter et à tester dans la logique métier.
|
*/

it('permet de suivre le parcours de Léa avec deux avis de professeurs', function () {

    // 1. Création de la section.
    $section = Section::create([
        'name' => 'Informatique',
    ]);

    // 2. Création des acteurs.
    $lea = User::factory()->create([
        'first_name' => 'Léa',
        'last_name' => 'Gilson',
        'email' => 'lea.gilson@example.com',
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

    // Le cours est enseigné par les deux professeurs.
    $course->teachers()->attach([
        $olivier->id,
        $nadia->id,
    ]);

    // 4. Léa dépose sa demande.
    $request = new DispenseRequest();

    $request->forceFill([
        'student_id' => $lea->id,
        'course_id' => $course->id,
        'status' => DispenseRequest::STATUS_SUBMITTED,
        'basis' => 'Cours similaire déjà suivi.',
        'submitted_at' => now(),
    ])->save();

    // 5. Léa fournit les documents requis.
    $request->documents()->createMany([
        [
            'type' => 'transcript',
            'file_path' => 'documents/lea/releve-cotes.pdf',
        ],
        [
            'type' => 'course_description',
            'file_path' => 'documents/lea/descriptif-cours.pdf',
        ],
    ]);

    // 6. Sophie vérifie la complétude.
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

    // Simulation de la transmission aux deux professeurs.
    $request->forceFill([
        'status' => DispenseRequest::STATUS_AWAITING_OPINION,
        'completed_at' => now(),
    ])->save();

    // 7. Création des deux avis en attente.
    $olivierOpinion = new DispenseRequestOpinion();

    $olivierOpinion->forceFill([
        'dispense_request_id' => $request->id,
        'teacher_id' => $olivier->id,
    ])->save();

    $nadiaOpinion = new DispenseRequestOpinion();

    $nadiaOpinion->forceFill([
        'dispense_request_id' => $request->id,
        'teacher_id' => $nadia->id,
    ])->save();

    expect($request->opinions)->toHaveCount(2)
        ->and($olivierOpinion->isPending())->toBeTrue()
        ->and($nadiaOpinion->isPending())->toBeTrue();

    // 8. Olivier transmet un avis favorable.
    $olivierOpinion->forceFill([
        'opinion_type' => DispenseRequest::OPINION_FAVORABLE,
        'opinion_comment' => 'Les acquis sont suffisants.',
        'opinion_given_at' => now(),
    ])->save();

    $pendingOpinions = $request->opinions()
        ->whereNull('opinion_given_at')
        ->count();

    // Nadia n'a pas encore transmis son avis.
    expect($pendingOpinions)->toBe(1);

    // 9. Nadia transmet un avis défavorable.
    $nadiaOpinion->forceFill([
        'opinion_type' => DispenseRequest::OPINION_UNFAVORABLE,
        'opinion_comment' => 'Certains objectifs du cours ne sont pas maîtrisés.',
        'opinion_given_at' => now(),
    ])->save();

    $pendingOpinions = $request->opinions()
        ->whereNull('opinion_given_at')
        ->count();

    expect($pendingOpinions)->toBe(0)
        ->and($olivierOpinion->isPending())->toBeFalse()
        ->and($nadiaOpinion->isPending())->toBeFalse();

    // 10. Sophie prend sa décision après les deux avis.
    // La transition est simulée dans ce test.
    $request->forceFill([
        'status' => DispenseRequest::STATUS_AWAITING_DECISION,
    ])->save();

    $request->forceFill([
        'status' => DispenseRequest::STATUS_REFUSED,
        'decision_reason' => 'Les avis indiquent que certains objectifs ne sont pas suffisamment maîtrisés.',
        'decided_at' => now(),
    ])->save();

    $request->refresh();

    // 11. Vérification de la décision finale.
    expect($request->status)
        ->toBe(DispenseRequest::STATUS_REFUSED)
        ->and($request->decision_reason)->not->toBeNull()
        ->and($request->decided_at)->not->toBeNull()
        ->and(
            $request->opinions()
                ->whereNotNull('opinion_given_at')
                ->count()
        )->toBe(2)
        ->and($request->student->id)->toBe($lea->id)
        ->and($sophie->isCoordinator())->toBeTrue();
});
