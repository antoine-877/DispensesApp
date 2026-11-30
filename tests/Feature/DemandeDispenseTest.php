
<?php

use App\Models\Section;
use App\Models\User;
use App\Models\Course;
use App\Models\DispenseRequest;
use App\Models\DispenseRequestOpinion;

/*
|--------------------------------------------------------------------------
| TESTS TECHNIQUES DES MODÈLES DE DISPENSE
|--------------------------------------------------------------------------
|
| Ces tests vérifient les créations, les relations et les données
| enregistrées en base de données.
|
| Ils ne remplacent pas les tests fonctionnels des routes, des
| autorisations, des notifications et des actions des utilisateurs.
|
*/


/*
|--------------------------------------------------------------------------
| 1. ACTEURS ET RÔLES
|--------------------------------------------------------------------------
*/

it('crée les acteurs nécessaires aux scénarios de dispense', function () {

    $section = Section::create([
        'name' => 'Informatique',
    ]);

    // Étudiants.
    $camille = User::factory()->create([
        'first_name' => 'Camille',
        'last_name' => 'Dethier',
        'email' => 'camille.dethier@example.com',
        'role' => 'student',
        'section_id' => $section->id,
    ]);

    $thomas = User::factory()->create([
        'first_name' => 'Thomas',
        'last_name' => 'Collignon',
        'email' => 'thomas.collignon@example.com',
        'role' => 'student',
        'section_id' => $section->id,
    ]);

    $lea = User::factory()->create([
        'first_name' => 'Léa',
        'last_name' => 'Gilson',
        'email' => 'lea.gilson@example.com',
        'role' => 'student',
        'section_id' => $section->id,
    ]);

    // Coordinatrice.
    $sophie = User::factory()->coordinator()->create([
        'first_name' => 'Sophie',
        'last_name' => 'Coordinatrice',
    ]);

    // Professeurs.
    $olivier = User::factory()->teacher()->create([
        'first_name' => 'Olivier',
        'last_name' => 'Lardinois',
    ]);

    $nadia = User::factory()->teacher()->create([
        'first_name' => 'Nadia',
        'last_name' => 'Renard',
    ]);

    // Vérification des rôles.
    expect($camille->isStudent())->toBeTrue()
        ->and($thomas->isStudent())->toBeTrue()
        ->and($lea->isStudent())->toBeTrue()
        ->and($sophie->isCoordinator())->toBeTrue()
        ->and($olivier->isTeacher())->toBeTrue()
        ->and($nadia->isTeacher())->toBeTrue();
});


it('distingue les étudiants, professeurs et coordinateurs selon leur rôle', function () {

    $student = User::factory()->create([
        'role' => 'student',
    ]);

    $teacher = User::factory()->teacher()->create();

    $coordinator = User::factory()->coordinator()->create();

    expect($student->isStudent())->toBeTrue()
        ->and($student->isTeacher())->toBeFalse()
        ->and($teacher->isTeacher())->toBeTrue()
        ->and($teacher->isStudent())->toBeFalse()
        ->and($coordinator->isCoordinator())->toBeTrue()
        ->and($coordinator->isTeacher())->toBeFalse();
});


/*
|--------------------------------------------------------------------------
| 2. RELATIONS ENTRE LES COURS, SECTIONS ET PROFESSEURS
|--------------------------------------------------------------------------
*/

it('associe plusieurs professeurs à un cours via la table pivot', function () {

    $section = Section::create([
        'name' => 'Informatique',
    ]);

    $olivier = User::factory()->teacher()->create([
        'first_name' => 'Olivier',
        'last_name' => 'Lardinois',
    ]);

    $nadia = User::factory()->teacher()->create([
        'first_name' => 'Nadia',
        'last_name' => 'Renard',
    ]);

    $course = Course::create([
        'name' => 'Initiation aux bases de données',
        'session_count' => 24,
    ]);

    $course->sections()->attach($section->id);

    // Association des deux professeurs au cours.
    $course->teachers()->attach([
        $olivier->id,
        $nadia->id,
    ]);

    // Vérification depuis le cours.
    $teacherIds = $course->teachers()
        ->pluck('users.id')
        ->sort()
        ->values()
        ->all();

    expect($teacherIds)->toBe(
        collect([$olivier->id, $nadia->id])
            ->sort()
            ->values()
            ->all()
    );

    // Vérification dans le sens inverse.
    expect($olivier->taughtCourses->contains($course))->toBeTrue()
        ->and($nadia->taughtCourses->contains($course))->toBeTrue();
});


/*
|--------------------------------------------------------------------------
| 3. CRÉATION DES DEMANDES ET GESTION DES DOCUMENTS
|--------------------------------------------------------------------------
*/

it('associe les documents à une demande et identifie les documents manquants', function () {

    $student = User::factory()->create();

    $course = Course::create([
        'name' => 'Initiation aux bases de données',
        'session_count' => 24,
    ]);

    $request = new DispenseRequest();

    $request->forceFill([
        'student_id' => $student->id,
        'course_id' => $course->id,
        'status' => DispenseRequest::STATUS_SUBMITTED,
        'basis' => 'Cours similaire déjà réussi.',
        'submitted_at' => now(),
    ])->save();

    // L'étudiant ne fournit que son relevé de cotes.
    $request->documents()->create([
        'type' => 'transcript',
        'file_path' => 'documents/transcript.pdf',
    ]);

    $documents = $request->documents()->get();

    expect($documents)->toHaveCount(1)
        ->and($documents->pluck('type')->all())->toContain('transcript')
        ->and($documents->pluck('type')->all())->not->toContain('course_description');

    // Identification du document manquant.
    $requiredDocuments = [
        'transcript',
        'course_description',
    ];

    $missingDocuments = array_values(array_diff(
        $requiredDocuments,
        $documents->pluck('type')->all()
    ));

    expect($missingDocuments)->toBe([
        'course_description',
    ]);
});


it('identifie les dossiers complets et incomplets', function () {

    $requiredDocuments = [
        'transcript',
        'course_description',
    ];

    // Dossier complet : les deux documents sont présents.
    $completeDocuments = [
        'transcript',
        'course_description',
    ];

    $missingComplete = array_values(array_diff(
        $requiredDocuments,
        $completeDocuments
    ));

    expect($missingComplete)->toBe([]);

    // Dossier incomplet : le descriptif du cours manque.
    $incompleteDocuments = [
        'transcript',
    ];

    $missingIncomplete = array_values(array_diff(
        $requiredDocuments,
        $incompleteDocuments
    ));

    expect($missingIncomplete)->toBe([
        'course_description',
    ]);
});


/*
|--------------------------------------------------------------------------
| 4. GESTION DES AVIS DES PROFESSEURS
|--------------------------------------------------------------------------
*/

it('permet à une demande de dispense de recevoir des avis indépendants de plusieurs professeurs', function () {

    // Création de la section.
    $section = Section::create([
        'name' => 'Informatique',
    ]);

    // Création des utilisateurs.
    $lea = User::factory()->create([
        'first_name' => 'Léa',
        'last_name' => 'Gilson',
        'role' => 'student',
        'section_id' => $section->id,
    ]);

    $olivier = User::factory()->teacher()->create();
    $nadia = User::factory()->teacher()->create();

    // Création du cours.
    $course = Course::create([
        'name' => 'Initiation aux bases de données',
        'session_count' => 24,
    ]);

    $course->sections()->attach($section->id);

    // Association des deux professeurs au cours.
    $course->teachers()->attach([
        $olivier->id,
        $nadia->id,
    ]);

    // Création de la demande.
    $request = new DispenseRequest();

    $request->forceFill([
        'student_id' => $lea->id,
        'course_id' => $course->id,
        'status' => DispenseRequest::STATUS_AWAITING_OPINION,
        'basis' => 'Cours similaire déjà réussi.',
        'submitted_at' => now(),
    ])->save();

    // Création de l'avis en attente d'Olivier.
    $olivierOpinion = new DispenseRequestOpinion();

    $olivierOpinion->forceFill([
        'dispense_request_id' => $request->id,
        'teacher_id' => $olivier->id,
    ])->save();

    // Création de l'avis en attente de Nadia.
    $nadiaOpinion = new DispenseRequestOpinion();

    $nadiaOpinion->forceFill([
        'dispense_request_id' => $request->id,
        'teacher_id' => $nadia->id,
    ])->save();

    // Vérification des relations et des avis en attente.
    expect($request->opinions)->toHaveCount(2)
        ->and($olivierOpinion->teacher->id)->toBe($olivier->id)
        ->and($nadiaOpinion->teacher->id)->toBe($nadia->id)
        ->and($olivierOpinion->isPending())->toBeTrue()
        ->and($nadiaOpinion->isPending())->toBeTrue();
});


it('distingue les avis transmis des avis en attente', function () {

    $section = Section::create([
        'name' => 'Informatique',
    ]);

    $lea = User::factory()->create([
        'role' => 'student',
        'section_id' => $section->id,
    ]);

    $olivier = User::factory()->teacher()->create();
    $nadia = User::factory()->teacher()->create();

    $course = Course::create([
        'name' => 'Initiation aux bases de données',
        'session_count' => 24,
    ]);

    $course->sections()->attach($section->id);

    $request = new DispenseRequest();

    $request->forceFill([
        'student_id' => $lea->id,
        'course_id' => $course->id,
        'status' => DispenseRequest::STATUS_AWAITING_OPINION,
        'basis' => 'Cours similaire déjà réussi.',
        'submitted_at' => now(),
    ])->save();

    // Avis défavorable déjà transmis par Olivier.
    $olivierOpinion = new DispenseRequestOpinion();

    $olivierOpinion->forceFill([
        'dispense_request_id' => $request->id,
        'teacher_id' => $olivier->id,
        'opinion_type' => DispenseRequest::OPINION_UNFAVORABLE,
        'opinion_comment' => 'Le contenu du cours est insuffisant.',
        'opinion_given_at' => now(),
    ])->save();

    // Avis de Nadia encore en attente.
    $nadiaOpinion = new DispenseRequestOpinion();

    $nadiaOpinion->forceFill([
        'dispense_request_id' => $request->id,
        'teacher_id' => $nadia->id,
    ])->save();

    expect($olivierOpinion->isPending())->toBeFalse()
        ->and($nadiaOpinion->isPending())->toBeTrue();
});


it('identifie lorsque tous les avis des professeurs ont été transmis', function () {

    $section = Section::create([
        'name' => 'Informatique',
    ]);

    $lea = User::factory()->create([
        'role' => 'student',
        'section_id' => $section->id,
    ]);

    $olivier = User::factory()->teacher()->create();
    $nadia = User::factory()->teacher()->create();

    $course = Course::create([
        'name' => 'Initiation aux bases de données',
        'session_count' => 24,
    ]);

    $course->sections()->attach($section->id);

    $request = new DispenseRequest();

    $request->forceFill([
        'student_id' => $lea->id,
        'course_id' => $course->id,
        'status' => DispenseRequest::STATUS_AWAITING_OPINION,
        'basis' => 'Cours similaire déjà réussi.',
        'submitted_at' => now(),
    ])->save();

    // Création des deux avis attendus.
    foreach ([$olivier, $nadia] as $teacher) {

        $opinion = new DispenseRequestOpinion();

        $opinion->forceFill([
            'dispense_request_id' => $request->id,
            'teacher_id' => $teacher->id,
        ])->save();
    }

    // Aucun avis n'a encore été transmis.
    expect(
        $request->opinions()
            ->whereNull('opinion_given_at')
            ->count()
    )->toBe(2);

    // Olivier transmet son avis.
    $request->opinions()
        ->where('teacher_id', $olivier->id)
        ->update([
            'opinion_type' => DispenseRequest::OPINION_FAVORABLE,
            'opinion_given_at' => now(),
        ]);

    expect(
        $request->opinions()
            ->whereNull('opinion_given_at')
            ->count()
    )->toBe(1);

    // Nadia transmet son avis.
    $request->opinions()
        ->where('teacher_id', $nadia->id)
        ->update([
            'opinion_type' => DispenseRequest::OPINION_UNFAVORABLE,
            'opinion_given_at' => now(),
        ]);

    expect(
        $request->opinions()
            ->whereNull('opinion_given_at')
            ->count()
    )->toBe(0);
});


/*
|--------------------------------------------------------------------------
| 5. STATUTS DES DEMANDES DE DISPENSE
|--------------------------------------------------------------------------
*/

it('définit tous les statuts requis pour une demande de dispense', function () {

    expect(DispenseRequest::STATUS_SUBMITTED)->toBe('submitted')
        ->and(DispenseRequest::STATUS_INCOMPLETE)->toBe('incomplete')
        ->and(DispenseRequest::STATUS_AWAITING_OPINION)->toBe('awaiting_opinion')
        ->and(DispenseRequest::STATUS_AWAITING_DECISION)->toBe('awaiting_decision')
        ->and(DispenseRequest::STATUS_ACCEPTED)->toBe('accepted')
        ->and(DispenseRequest::STATUS_REFUSED)->toBe('refused');
});


/*
|--------------------------------------------------------------------------
| 6. DÉCISIONS FINALES
|--------------------------------------------------------------------------
*/

it('enregistre une décision finale favorable et son motif', function () {

    // Création de la section.
    $section = Section::create([
        'name' => 'Informatique',
    ]);

    // Création de l'étudiant.
    $student = User::factory()->create([
        'role' => 'student',
        'section_id' => $section->id,
    ]);

    // Création du cours.
    $course = Course::create([
        'name' => 'Initiation aux bases de données',
        'session_count' => 24,
    ]);

    // Création de la demande.
    // forceFill permet de renseigner les champs protégés par Fillable.
    $request = new DispenseRequest();

    $request->forceFill([
        'student_id' => $student->id,
        'course_id' => $course->id,
        'status' => DispenseRequest::STATUS_SUBMITTED,
        'basis' => 'Cours similaire réussi avec 15/20.',
        'submitted_at' => now(),
    ])->save();

    // Enregistrement de la décision favorable.
    $decisionDate = now();

    $request->forceFill([
        'status' => DispenseRequest::STATUS_ACCEPTED,
        'decision_reason' => 'Les acquis correspondent aux objectifs du cours.',
        'decided_at' => $decisionDate,
    ])->save();

    // Rechargement depuis la base de données.
    $request->refresh();

    // Vérification de la décision enregistrée.
    expect($request->status)->toBe(DispenseRequest::STATUS_ACCEPTED)
        ->and($request->decision_reason)
        ->toBe('Les acquis correspondent aux objectifs du cours.')
        ->and($request->decided_at)->not->toBeNull();
});


it('enregistre un refus de dispense et son motif', function () {

    $section = Section::create([
        'name' => 'Informatique',
    ]);

    $student = User::factory()->create([
        'role' => 'student',
        'section_id' => $section->id,
    ]);

    $course = Course::create([
        'name' => 'Initiation aux bases de données',
        'session_count' => 24,
    ]);

    $request = new DispenseRequest();

    $request->forceFill([
        'student_id' => $student->id,
        'course_id' => $course->id,
        'status' => DispenseRequest::STATUS_AWAITING_DECISION,
        'basis' => 'Cours similaire déjà réussi.',
        'submitted_at' => now(),
    ])->save();

    // Enregistrement de la décision défavorable.
    $request->forceFill([
        'status' => DispenseRequest::STATUS_REFUSED,
        'decision_reason' => 'Les acquis ne couvrent pas suffisamment les objectifs du cours.',
        'decided_at' => now(),
    ])->save();

    $request->refresh();

    expect($request->status)->toBe(DispenseRequest::STATUS_REFUSED)
        ->and($request->decision_reason)
        ->toBe('Les acquis ne couvrent pas suffisamment les objectifs du cours.')
        ->and($request->decided_at)->not->toBeNull();
});
