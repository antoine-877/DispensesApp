<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\DispenseRequest;
use App\Models\DispenseRequestOpinion;
use App\Models\Document;
use App\Models\Section;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class DispenseRequestController extends Controller
{
    public function index(): Response
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);

        $query = DispenseRequest::with([
            'student:id,first_name,last_name',
            'course:id,name',
        ]);

        if ($user->isStudent()) {
            $query->where('student_id', $user->id);

        } elseif ($user->isTeacher()) {
            $query->whereHas('opinions', function ($query) use ($user) {
                $query->where('teacher_id', $user->id);
            });

            $query->whereIn('status', [
                DispenseRequest::STATUS_AWAITING_OPINION,
                DispenseRequest::STATUS_AWAITING_DECISION,
                DispenseRequest::STATUS_ACCEPTED,
                DispenseRequest::STATUS_REFUSED,
            ]);

            $query->with([
                'opinions' => function ($query) use ($user) {
                    $query->where('teacher_id', $user->id);
                },
            ]);

        } elseif ($user->isCoordinator()) {
            $query->where('status', '!=', DispenseRequest::STATUS_DRAFT);

        } else {
            abort(403);
        }

        $dispenseRequests = $query->latest()->get([
            'id',
            'student_id',
            'course_id',
            'status',
            'submitted_at',
            'created_at',
        ]);

        if ($user->isStudent()) {
            return Inertia::render('Student/DispenseRequests/Index', [
                'dispenseRequests' => $dispenseRequests,
            ]);
        }

        if ($user->isTeacher()) {
            return Inertia::render('Teacher/DispenseRequests/Index', [
                'dispenseRequests' => $dispenseRequests,
            ]);
        }

        if ($user->isCoordinator()) {
            return Inertia::render('Coordinator/DispenseRequests/Index', [
                'dispenseRequests' => $dispenseRequests,
            ]);
        }

        abort(403);
    }

    public function create(): Response
    {
        $user = auth()->user();

        // Seul un étudiant peut créer une demande
        abort_unless($user->isStudent(), 403);

        // Récupérer les sections et leurs cours
        $sections = Section::with([
            'courses' => function ($query) {
                $query->select('courses.id', 'courses.name', 'courses.session_count')
                    ->orderBy('courses.name');
            },
        ])
            ->select('id', 'name')
            ->orderBy('name')
            ->get();

        return Inertia::render('Student/DispenseRequests/Create', [
            'sections' => $sections,

            // Informations de l'étudiant connecté
            'student' => [
                'first_name' => $user->first_name,
                'last_name' => $user->last_name,
                'email' => $user->email,
                'address' => $user->address,
                'phone' => $user->phone,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = auth()->user();

        // Seul un étudiant peut créer une demande
        abort_unless($user->isStudent(), 403);

        if (! $request->exists('document_types')) {
            $validated = $request->validate([
                'course_id' => ['required', 'integer', 'exists:courses,id'],
                'basis' => ['required', 'string', 'max:255'],
            ]);

            abort_unless(
                $user->section_id !== null
                    && Course::whereKey($validated['course_id'])
                        ->whereHas('sections', function ($query) use ($user) {
                            $query->where('sections.id', $user->section_id);
                        })
                        ->exists(),
                403
            );

            $dispenseRequest = DB::transaction(function () use ($validated, $user) {
                $dispenseRequest = new DispenseRequest;
                $dispenseRequest->course_id = $validated['course_id'];
                $dispenseRequest->basis = $validated['basis'];
                $dispenseRequest->status = DispenseRequest::STATUS_DRAFT;
                $dispenseRequest->student()->associate($user);
                $dispenseRequest->save();

                return $dispenseRequest;
            });

            return redirect()->route('dispense-requests.show', $dispenseRequest);
        }

        // Les types de documents autorisés
        $allowedDocumentTypes = [
            'diploma',
            'success_certificate',
            'transcript',
            'course_description',
            'table_of_contents',
            'cv',
            'job_description',
            'other',
        ];

        // Validation des données
        $validator = Validator::make($request->all(), [
            'section_id' => ['required', 'integer', 'exists:sections,id'],

            'course_id' => ['required', 'integer', 'exists:courses,id'],

            'basis' => ['required', Rule::in([
                'formation',
                'experience',
                'autre',
            ])],

            'document_types' => ['required', 'array', 'min:1'],

            'document_types.*' => [
                'required',
                'string',
                'distinct',
                Rule::in($allowedDocumentTypes),
            ],

            'other_document_type' => [
                Rule::requiredIf(
                    fn () => in_array('other', $request->input('document_types', []))
                ),
                'nullable',
                'string',
                'max:255',
            ],

            'documents_by_type' => ['required', 'array'],

            'documents_by_type.*' => ['required', 'array', 'min:1'],

            'documents_by_type.*.*' => [
                'required',
                'file',
                'max:10240',
            ],
        ], [
            'section_id.required' => 'Veuillez sélectionner une section.',
            'section_id.exists' => 'La section sélectionnée est invalide.',

            'course_id.required' => 'Veuillez sélectionner un cours.',
            'course_id.exists' => 'Le cours sélectionné est invalide.',

            'basis.required' => 'Veuillez sélectionner une base pour votre demande.',
            'basis.in' => 'La base sélectionnée est invalide.',

            'document_types.required' => 'Veuillez sélectionner au moins un type de document.',
            'document_types.min' => 'Veuillez sélectionner au moins un type de document.',
            'document_types.*.in' => 'Un type de document sélectionné est invalide.',

            'other_document_type.required' => 'Veuillez préciser le type de document.',
            'other_document_type.max' => 'Le nom du document ne peut pas dépasser 255 caractères.',

            'documents_by_type.*.*.file' => 'Le fichier envoyé est invalide.',
            'documents_by_type.*.*.max' => 'Chaque fichier ne peut pas dépasser 10 Mo.',
        ]);

        // Vérifications supplémentaires
        $validator->after(function ($validator) use ($request, $allowedDocumentTypes) {

            $sectionId = $request->input('section_id');
            $courseId = $request->input('course_id');

            // Vérifier que le cours appartient bien à la section choisie
            if (
                is_numeric($sectionId) &&
                is_numeric($courseId) &&
                ! Course::whereKey($courseId)
                    ->whereHas('sections', function ($query) use ($sectionId) {
                        $query->where('sections.id', $sectionId);
                    })
                    ->exists()
            ) {
                $validator->errors()->add(
                    'course_id',
                    'Ce cours ne fait pas partie de la section sélectionnée.'
                );
            }

            // Vérifier qu'au moins un fichier a été envoyé
            // pour chaque type de document sélectionné
            $documentTypes = $request->input('document_types', []);

            if (is_array($documentTypes)) {
                foreach ($documentTypes as $type) {

                    if (! in_array($type, $allowedDocumentTypes, true)) {
                        continue;
                    }

                    $files = $request->file("documents_by_type.$type", []);

                    if (! is_array($files) || count($files) === 0) {
                        $validator->errors()->add(
                            "documents_by_type.$type",
                            'Veuillez ajouter au moins un fichier pour ce type de document.'
                        );
                    }
                }
            }
        });

        // Si la validation échoue, Laravel renvoie automatiquement
        // les erreurs à Inertia et conserve les anciennes valeurs.
        $validated = $validator->validate();

        // Création de la demande et enregistrement des documents
        DB::transaction(function () use ($validated, $user) {

            $dispenseRequest = new DispenseRequest;

            $dispenseRequest->course_id = $validated['course_id'];
            $dispenseRequest->basis = $validated['basis'];
            $dispenseRequest->status = DispenseRequest::STATUS_SUBMITTED;

            // Associer la demande à l'étudiant connecté
            $dispenseRequest->student()->associate($user);

            $dispenseRequest->save();

            // Parcourir les types de documents sélectionnés
            foreach ($validated['document_types'] as $type) {

                // Parcourir les fichiers associés à chaque type
                foreach ($validated['documents_by_type'][$type] as $file) {

                    // Enregistrer le fichier dans storage/app/public
                    $path = $file->store(
                        'dispense-requests/'.$dispenseRequest->id,
                        'public'
                    );

                    // Créer l'enregistrement correspondant en base de données
                    $storedType = $type === 'other'
                        ? 'other: '.$validated['other_document_type']
                        : $type;

                    $dispenseRequest->documents()->create([
                        'type' => $storedType,
                        'file_path' => $path,
                    ]);
                }
            }
        });

        return to_route('student.dispense-requests.index')
            ->with('success', 'Votre demande de dispense a bien été envoyée.');
    }

    public function show(DispenseRequest $dispenseRequest): Response
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);

        // Vérifier les droits d'accès selon le rôle
        if ($user->isStudent()) {

            // L'étudiant ne peut voir que ses propres demandes
            abort_unless(
                $dispenseRequest->student_id === $user->id,
                403
            );

        } elseif ($user->isTeacher()) {

            // Le professeur doit être associé à cette demande
            abort_unless(
                $dispenseRequest->opinions()
                    ->where('teacher_id', $user->id)
                    ->exists(),
                403
            );

            // Le professeur ne peut voir que les demandes
            // qui lui sont transmises pour avis ou déjà traitées
            abort_unless(in_array($dispenseRequest->status, [
                DispenseRequest::STATUS_AWAITING_OPINION,
                DispenseRequest::STATUS_AWAITING_DECISION,
                DispenseRequest::STATUS_ACCEPTED,
                DispenseRequest::STATUS_REFUSED,
            ], true), 403);

        } elseif ($user->isCoordinator()) {

            // La coordinatrice ne peut pas consulter les brouillons
            abort_if(
                $dispenseRequest->status === DispenseRequest::STATUS_DRAFT,
                403
            );

        } else {
            abort(403);
        }

        // Charger les relations nécessaires
        $dispenseRequest->load([
            'student:id,first_name,last_name',
            'course:id,name,session_count',
            'documents:id,dispense_request_id,type,file_path,uploaded_at',
        ]);

        // Préparer les informations communes
        $data = [
            'id' => $dispenseRequest->id,
            'status' => $dispenseRequest->status,
            'basis' => $dispenseRequest->basis,
            'submitted_at' => $dispenseRequest->submitted_at,
            'completed_at' => $dispenseRequest->completed_at,
            'decided_at' => $dispenseRequest->decided_at,
            'student' => $dispenseRequest->student,
            'course' => $dispenseRequest->course,

            // Récupérer les documents avec leur URL
            'documents' => $dispenseRequest->documents->map(function ($document) {
                return [
                    'id' => $document->id,
                    'type' => $document->type,
                    'uploaded_at' => $document->uploaded_at,
                    'url' => route('documents.download', $document),
                ];
            }),
        ];

        // L'étudiant et la coordinatrice peuvent voir
        // les remarques enregistrées directement dans DispenseRequest
        if ($user->isStudent() || $user->isCoordinator()) {

            $data['incomplete_reason'] = $dispenseRequest->incomplete_reason;
            $data['decision_reason'] = $dispenseRequest->decision_reason;
        }
        // Charger les avis uniquement pour le professeur
        // et la coordinatrice
        if ($user->isTeacher() || $user->isCoordinator()) {

            $opinions = $dispenseRequest->opinions();

            // Le professeur ne voit que son propre avis
            if ($user->isTeacher()) {
                $opinions->where('teacher_id', $user->id);
            }

            // La coordinatrice voit tous les avis
            $data['opinions'] = $opinions
                ->with('teacher:id,first_name,last_name')
                ->get([
                    'id',
                    'dispense_request_id',
                    'teacher_id',
                    'opinion_type',
                    'opinion_comment',
                    'opinion_given_at',
                ]);
        }

        // Retourner la vue correspondant au rôle
        if ($user->isStudent()) {
            return Inertia::render('Student/DispenseRequests/Show', [
                'dispenseRequest' => $data,
            ]);
        }

        if ($user->isTeacher()) {
            return Inertia::render('Teacher/DispenseRequests/Show', [
                'dispenseRequest' => $data,
            ]);
        }

        return Inertia::render('Coordinator/DispenseRequests/Show', [
            'dispenseRequest' => $data,
        ]);
    }

    public function edit(DispenseRequest $dispenseRequest): Response
    {
        $user = auth()->user();

        // Seul l'étudiant propriétaire de la demande peut la modifier.
        abort_unless($user instanceof User && $user->isStudent(), 403);

        abort_unless($dispenseRequest->student_id === $user->id, 403);

        // La modification est autorisée uniquement pour ces statuts.
        abort_unless(in_array($dispenseRequest->status, [
            DispenseRequest::STATUS_DRAFT,
            DispenseRequest::STATUS_SUBMITTED,
            DispenseRequest::STATUS_INCOMPLETE,
        ], true), 403);

        // Charger le cours et les sections auxquelles il appartient.
        $dispenseRequest->load([
            'course.sections:id,name',
            'documents:id,dispense_request_id,type,file_path,uploaded_at',
        ]);

        // Récupérer toutes les sections avec leurs cours.
        // On reprend la même logique que dans create().
        $sections = Section::with([
            'courses' => function ($query) {
                $query->select('courses.id', 'courses.name', 'courses.session_count')
                    ->orderBy('courses.name');
            },
        ])
            ->select('id', 'name')
            ->orderBy('name')
            ->get();

        // Retrouver la section du cours actuellement sélectionné.
        // Si l'étudiant est inscrit dans cette section, on la privilégie.
        $courseSections = $dispenseRequest->course->sections;

        $selectedSectionId = $courseSections->contains('id', $user->section_id)
            ? $user->section_id
            : $courseSections->first()?->id;

        // Préparer les documents déjà enregistrés.
        $documents = $dispenseRequest->documents->map(function ($document) {
            return [
                'id' => $document->id,
                'type' => $document->type,
                'uploaded_at' => $document->uploaded_at,
                'url' => Storage::disk('public')->url($document->file_path),
            ];
        });

        return Inertia::render('Student/DispenseRequests/Edit', [
            'dispenseRequest' => [
                'id' => $dispenseRequest->id,
                'status' => $dispenseRequest->status,
                'section_id' => $selectedSectionId,
                'course_id' => $dispenseRequest->course_id,
                'basis' => $dispenseRequest->basis,
                'incomplete_reason' => $dispenseRequest->incomplete_reason,
                'documents' => $documents,
            ],

            'sections' => $sections,
        ]);
    }

    public function update(Request $request, DispenseRequest $dispenseRequest): RedirectResponse
    {
        $user = auth()->user();

        // Seul un étudiant peut modifier une demande.
        abort_unless($user instanceof User && $user->isStudent(), 403);

        // L'étudiant ne peut modifier que ses propres demandes.
        abort_unless($dispenseRequest->student_id === $user->id, 403);

        // Vérifier que le statut autorise encore la modification.
        abort_unless(in_array($dispenseRequest->status, [
            DispenseRequest::STATUS_DRAFT,
            DispenseRequest::STATUS_SUBMITTED,
            DispenseRequest::STATUS_INCOMPLETE,
        ], true), 403);

        // Validation des informations de la demande.
        $validated = $request->validate([
            'section_id' => ['nullable', 'integer', 'exists:sections,id'],
            'course_id' => ['required', 'exists:courses,id'],
            'basis' => ['required', 'string', 'max:255'],

            // Documents à supprimer.
            'delete_document_ids' => ['nullable', 'array'],
            'delete_document_ids.*' => ['integer', 'distinct'],

            // Nouveaux documents.
            'documents_by_type' => ['nullable', 'array'],
            'documents_by_type.*' => ['nullable', 'array'],
            'documents_by_type.*.*' => [
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:10240',
            ],

            'other_document_type' => ['nullable', 'string', 'max:255'],
        ]);

        // Vérifier que le cours appartient bien à la section sélectionnée.
        $sectionId = $validated['section_id'] ?? $user->section_id;

        if ($sectionId === null) {
            return back()
                ->withErrors([
                    'section_id' => 'Veuillez sélectionner une section.',
                ])
                ->withInput();
        }

        $courseBelongsToSection = Course::whereKey($validated['course_id'])
            ->whereHas('sections', function ($query) use ($sectionId) {
                $query->where('sections.id', $sectionId);
            })
            ->exists();

        if (! $courseBelongsToSection) {
            return back()
                ->withErrors([
                    'course_id' => 'Le cours sélectionné ne correspond pas à la section choisie.',
                ])
                ->withInput();
        }

        // Mettre à jour les informations principales.
        $dispenseRequest->course_id = $validated['course_id'];
        $dispenseRequest->basis = $validated['basis'];

        // Une demande incomplète redevient une demande envoyée
        // après avoir été modifiée par l'étudiant.
        if ($dispenseRequest->status === DispenseRequest::STATUS_INCOMPLETE) {
            $dispenseRequest->status = DispenseRequest::STATUS_SUBMITTED;
            $dispenseRequest->submitted_at = now();
            $dispenseRequest->incomplete_reason = null;
        }

        $dispenseRequest->save();

        // Supprimer les documents que l'étudiant a cochés.
        foreach ($validated['delete_document_ids'] ?? [] as $documentId) {

            // On vérifie que le document appartient bien à cette demande.
            $document = $dispenseRequest->documents()
                ->whereKey($documentId)
                ->first();

            if ($document) {
                Storage::disk('public')->delete($document->file_path);

                $document->delete();
            }
        }

        // Enregistrer les nouveaux documents.
        $documentsByType = $request->file('documents_by_type', []);

        foreach ($documentsByType as $type => $files) {

            if (! is_array($files)) {
                continue;
            }

            foreach ($files as $file) {

                if (! $file) {
                    continue;
                }

                // Déterminer le type du document.
                $documentType = $type;

                if ($type === 'other') {
                    $otherType = trim($validated['other_document_type'] ?? '');

                    $documentType = $otherType !== ''
                        ? 'other: '.$otherType
                        : 'other';
                }

                // Stocker le fichier dans storage/app/public/dispense-requests/{id}.
                $path = $file->store(
                    'dispense-requests/'.$dispenseRequest->id,
                    'public'
                );

                // Enregistrer le document en base de données.
                $dispenseRequest->documents()->create([
                    'type' => $documentType,
                    'file_path' => $path,
                    'uploaded_at' => now(),
                ]);
            }
        }

        return redirect()
            ->route('dispense-requests.show', $dispenseRequest->id)
            ->with('success', 'Votre demande a bien été modifiée.');
    }

    public function submit(DispenseRequest $dispenseRequest): RedirectResponse
    {
        $user = auth()->user();

        abort_unless($user instanceof User && $user->isStudent(), 403);

        abort_unless($dispenseRequest->student_id === $user->id, 403);

        abort_unless(in_array($dispenseRequest->status, [
            DispenseRequest::STATUS_DRAFT,
            DispenseRequest::STATUS_INCOMPLETE,
        ], true), 403);

        abort_if($user->section_id === null, 403);

        abort_unless(
            $dispenseRequest->course->sections()
                ->where('sections.id', $user->section_id)
                ->exists(),
            403
        );

        $dispenseRequest->forceFill([
            'status' => DispenseRequest::STATUS_SUBMITTED,
            'submitted_at' => now(),
            'incomplete_reason' => null,
        ])->save();

        return redirect()->route('dispense-requests.show', $dispenseRequest);
    }

    public function markIncomplete(Request $request, DispenseRequest $dispenseRequest): RedirectResponse
    {
        $user = auth()->user();

        abort_unless($user instanceof User && $user->isCoordinator(), 403);

        abort_unless(
            $dispenseRequest->status === DispenseRequest::STATUS_SUBMITTED,
            403
        );

        $validated = $request->validate([
            'incomplete_reason' => ['required', 'string'],
        ]);

        $dispenseRequest->forceFill([
            'status' => DispenseRequest::STATUS_INCOMPLETE,
            'incomplete_reason' => $validated['incomplete_reason'],
        ])->save();

        return redirect()->route('dispense-requests.show', $dispenseRequest);
    }

    public function markComplete(DispenseRequest $dispenseRequest): RedirectResponse
    {
        $user = auth()->user();

        abort_unless($user instanceof User && $user->isCoordinator(), 403);

        DB::transaction(function () use ($dispenseRequest) {
            $updated = DispenseRequest::whereKey($dispenseRequest->id)
                ->where('status', DispenseRequest::STATUS_SUBMITTED)
                ->update([
                    'status' => DispenseRequest::STATUS_AWAITING_OPINION,
                    'completed_at' => now(),
                    'incomplete_reason' => null,
                ]);

            abort_unless($updated === 1, 403);

            $dispenseRequest->refresh();

            $teacherIds = $dispenseRequest->course()
                ->firstOrFail()
                ->teachers()
                ->where('users.role', 'teacher')
                ->pluck('users.id');

            abort_if($teacherIds->isEmpty(), 422, 'Aucun professeur associé au cours.');

            foreach ($teacherIds as $teacherId) {
                $opinion = new DispenseRequestOpinion;

                $opinion->teacher_id = $teacherId;

                $dispenseRequest->opinions()->save($opinion);
            }
        });

        return redirect()->route('dispense-requests.show', $dispenseRequest);
    }

    public function decide(Request $request, DispenseRequest $dispenseRequest): RedirectResponse
    {
        $user = auth()->user();

        abort_unless($user instanceof User && $user->isCoordinator(), 403);

        $validated = $request->validate([
            'status' => ['required', 'in:accepted,refused'],
            'decision_reason' => ['required', 'string'],
        ]);

        $updated = DispenseRequest::whereKey($dispenseRequest->id)
            ->where('status', DispenseRequest::STATUS_AWAITING_DECISION)
            ->whereHas('opinions')
            ->whereDoesntHave('opinions', function ($query) {
                $query->whereNull('opinion_given_at');
            })
            ->update([
                'status' => $validated['status'],
                'decision_reason' => $validated['decision_reason'],
                'decided_at' => now(),
            ]);

        abort_unless($updated === 1, 403);

        return redirect()->route('dispense-requests.show', $dispenseRequest);
    }
}
