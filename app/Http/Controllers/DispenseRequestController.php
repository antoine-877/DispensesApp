<?php

namespace App\Http\Controllers;

use App\Mail\DispenseRequestDecisionMail;
use App\Models\Course;
use App\Models\DispenseRequest;
use App\Models\DispenseRequestOpinion;
use App\Models\Document;
use App\Models\Section;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class DispenseRequestController extends Controller
{
    /**
     * Afficher les demandes selon le rôle de l'utilisateur.
     */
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
        } elseif ($user->isCoordinator() || $user->isAdmin()) {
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

        if ($user->isCoordinator() || $user->isAdmin()) {
            return Inertia::render('Coordinator/DispenseRequests/Index', [
                'dispenseRequests' => $dispenseRequests,
            ]);
        }

        abort(403);
    }

    /**
     * Afficher le formulaire de création.
     */
    public function create(): Response
    {
        $user = auth()->user();

        abort_unless($user instanceof User && $user->isStudent(), 403);

        $sections = Section::with([
            'courses' => function ($query) {
                $query->select(
                    'courses.id',
                    'courses.name',
                    'courses.session_count'
                )->orderBy('courses.name');
            },
        ])
            ->select('id', 'name')
            ->orderBy('name')
            ->get();

        return Inertia::render('Student/DispenseRequests/Create', [
            'sections' => $sections,

            'student' => [
                'first_name' => $user->first_name,
                'last_name' => $user->last_name,
                'email' => $user->email,
                'address' => $user->address,
                'phone' => $user->phone,
            ],
        ]);
    }

    /**
     * Créer une demande de dispense.
     */
    public function store(Request $request): RedirectResponse
    {
        $user = auth()->user();

        abort_unless($user instanceof User && $user->isStudent(), 403);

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

        $validator = Validator::make($request->all(), [
            'section_id' => [
                'required',
                'integer',
                'exists:sections,id',
            ],

            'course_id' => [
                'required',
                'integer',
                'exists:courses,id',
            ],

            'basis' => [
                'required',
                Rule::in([
                    'formation',
                    'experience',
                    'autre',
                ]),
            ],

            'document_types' => [
                'required',
                'array',
                'min:1',
            ],

            'document_types.*' => [
                'required',
                'string',
                'distinct',
                Rule::in($allowedDocumentTypes),
            ],

            'other_document_type' => [
                Rule::requiredIf(
                    fn () => in_array(
                        'other',
                        $request->input('document_types', [])
                    )
                ),
                'nullable',
                'string',
                'max:255',
            ],

            'documents_by_type' => [
                'required',
                'array',
            ],

            'documents_by_type.*' => [
                'required',
                'array',
                'min:1',
            ],

            'documents_by_type.*.*' => [
                'required',
                'file',
                'mimes:pdf,jpg,jpeg,png',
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
            'documents_by_type.*.*.mimes' => 'Les fichiers doivent être au format PDF, JPG ou PNG.',
            'documents_by_type.*.*.max' => 'Chaque fichier ne peut pas dépasser 10 Mo.',
        ]);

        // Vérifications supplémentaires.
        $validator->after(function ($validator) use (
            $request,
            $allowedDocumentTypes
        ) {
            $sectionId = $request->input('section_id');
            $courseId = $request->input('course_id');

            // Vérifier que le cours appartient à la section sélectionnée.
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

            // Vérifier qu'un fichier a été envoyé pour chaque type sélectionné.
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

        $validated = $validator->validate();

        // Créer la demande et enregistrer les documents.
        DB::transaction(function () use ($validated, $user) {
            $dispenseRequest = new DispenseRequest;

            $dispenseRequest->course_id = $validated['course_id'];
            $dispenseRequest->basis = $validated['basis'];
            $dispenseRequest->status = DispenseRequest::STATUS_SUBMITTED;
            $dispenseRequest->submitted_at = now();

            $dispenseRequest->student()->associate($user);

            $dispenseRequest->save();

            foreach ($validated['document_types'] as $type) {
                foreach ($validated['documents_by_type'][$type] as $file) {
                    // Enregistrer le fichier sur le disque local.
                    $path = $file->store(
                        'dispense-requests/'.$dispenseRequest->id,
                        'local'
                    );

                    abort_if($path === false, 500);

                    $storedType = $type === 'other'
                        ? 'other: '.$validated['other_document_type']
                        : $type;

                    $dispenseRequest->documents()->create([
                        'type' => $storedType,
                        'file_path' => $path,
                        'uploaded_at' => now(),
                    ]);
                }
            }
        });

        return to_route('student.dispense-requests.index')
            ->with('success', 'Votre demande de dispense a bien été envoyée.');
    }

    /**
     * Afficher une demande de dispense.
     */
    public function show(DispenseRequest $dispenseRequest): Response
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);

        // Vérifier les droits d'accès selon le rôle.
        if ($user->isStudent()) {
            abort_unless(
                $dispenseRequest->student_id === $user->id,
                403
            );
        } elseif ($user->isTeacher()) {
            abort_unless(
                $dispenseRequest->opinions()
                    ->where('teacher_id', $user->id)
                    ->exists(),
                403
            );

            abort_unless(in_array($dispenseRequest->status, [
                DispenseRequest::STATUS_AWAITING_OPINION,
                DispenseRequest::STATUS_AWAITING_DECISION,
                DispenseRequest::STATUS_ACCEPTED,
                DispenseRequest::STATUS_REFUSED,
            ], true), 403);
        } elseif ($user->isCoordinator() || $user->isAdmin()) {
            abort_if(
                $dispenseRequest->status === DispenseRequest::STATUS_DRAFT,
                403
            );
        } else {
            abort(403);
        }

        $dispenseRequest->load([
            'student:id,first_name,last_name',
            'course:id,name,session_count',
            'documents:id,dispense_request_id,type,file_path,uploaded_at',
        ]);

        $data = [
            'id' => $dispenseRequest->id,
            'status' => $dispenseRequest->status,
            'basis' => $dispenseRequest->basis,
            'submitted_at' => $dispenseRequest->submitted_at,
            'completed_at' => $dispenseRequest->completed_at,
            'decided_at' => $dispenseRequest->decided_at,
            'student' => $dispenseRequest->student,
            'course' => $dispenseRequest->course,

            'documents' => $dispenseRequest->documents->map(function ($document) {
                return [
                    'id' => $document->id,
                    'type' => $document->type,
                    'uploaded_at' => $document->uploaded_at,
                    'url' => route('documents.download', $document),
                ];
            }),
        ];

        // Informations visibles par l'étudiant et la coordinatrice.
        if ($user->isStudent() || $user->isCoordinator() || $user->isAdmin()) {
            $data['incomplete_reason'] = $dispenseRequest->incomplete_reason;
            $data['decision_reason'] = $dispenseRequest->decision_reason;
        }

        // Charger les avis pour le professeur et la coordinatrice.
        if ($user->isTeacher() || $user->isCoordinator() || $user->isAdmin()) {
            $opinions = $dispenseRequest->opinions();

            if ($user->isTeacher()) {
                $opinions->where('teacher_id', $user->id);
            }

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

    /**
     * Afficher le formulaire de modification.
     */
    public function edit(DispenseRequest $dispenseRequest): Response
    {
        $user = auth()->user();

        abort_unless($user instanceof User && $user->isStudent(), 403);

        abort_unless($dispenseRequest->student_id === $user->id, 403);

        abort_unless(in_array($dispenseRequest->status, [
            DispenseRequest::STATUS_DRAFT,
            DispenseRequest::STATUS_SUBMITTED,
            DispenseRequest::STATUS_INCOMPLETE,
        ], true), 403);

        $dispenseRequest->load([
            'course.sections:id,name',
            'documents:id,dispense_request_id,type,file_path,uploaded_at',
        ]);

        $sections = Section::with([
            'courses' => function ($query) {
                $query->select(
                    'courses.id',
                    'courses.name',
                    'courses.session_count'
                )->orderBy('courses.name');
            },
        ])
            ->select('id', 'name')
            ->orderBy('name')
            ->get();

        // Déterminer la section sélectionnée par défaut.
        $courseSections = $dispenseRequest->course->sections;

        $selectedSectionId = $courseSections->contains('id', $user->section_id)
            ? $user->section_id
            : $courseSections->first()?->id;

        // Les téléchargements passent par la route sécurisée.
        $documents = $dispenseRequest->documents->map(function ($document) {
            return [
                'id' => $document->id,
                'type' => $document->type,
                'uploaded_at' => $document->uploaded_at,
                'url' => route('documents.download', $document),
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

    /**
     * Modifier une demande de dispense.
     */
    public function update(
        Request $request,
        DispenseRequest $dispenseRequest
    ): RedirectResponse {
        $user = auth()->user();

        abort_unless($user instanceof User && $user->isStudent(), 403);

        abort_unless($dispenseRequest->student_id === $user->id, 403);

        abort_unless(in_array($dispenseRequest->status, [
            DispenseRequest::STATUS_DRAFT,
            DispenseRequest::STATUS_SUBMITTED,
            DispenseRequest::STATUS_INCOMPLETE,
        ], true), 403);

        $validated = $request->validate([
            'section_id' => [
                'required',
                'integer',
                'exists:sections,id',
            ],

            'course_id' => [
                'required',
                'integer',
                'exists:courses,id',
            ],

            'basis' => [
                'required',
                'in:formation,experience,autre',
            ],

            'delete_document_ids' => [
                'nullable',
                'array',
            ],

            'delete_document_ids.*' => [
                'integer',
                'distinct',
            ],

            'documents_by_type' => [
                'nullable',
                'array',
            ],

            'documents_by_type.*' => [
                'nullable',
                'array',
            ],

            'documents_by_type.*.*' => [
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:10240',
            ],

            'other_document_type' => [
                'nullable',
                'string',
                'max:255',
            ],
        ], [
            'section_id.required' => 'Veuillez sélectionner une section.',
            'section_id.exists' => 'La section sélectionnée est invalide.',

            'course_id.required' => 'Veuillez sélectionner un cours.',
            'course_id.exists' => 'Le cours sélectionné est invalide.',

            'basis.required' => 'Veuillez sélectionner une base pour votre demande.',
            'basis.in' => 'La base sélectionnée est invalide.',

            'documents_by_type.*.*.mimes' => 'Les fichiers doivent être au format PDF, JPG ou PNG.',
            'documents_by_type.*.*.max' => 'Chaque fichier ne peut pas dépasser 10 Mo.',
        ]);

        // Vérifier que le cours appartient à la section choisie.
        $courseBelongsToSection = Course::whereKey($validated['course_id'])
            ->whereHas('sections', function ($query) use ($validated) {
                $query->where('sections.id', $validated['section_id']);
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

        if ($dispenseRequest->status === DispenseRequest::STATUS_INCOMPLETE) {
            $dispenseRequest->status = DispenseRequest::STATUS_SUBMITTED;
            $dispenseRequest->submitted_at = now();
            $dispenseRequest->incomplete_reason = null;
        }

        $dispenseRequest->save();

        // Supprimer les documents sélectionnés.
        foreach ($validated['delete_document_ids'] ?? [] as $documentId) {
            $document = $dispenseRequest->documents()
                ->whereKey($documentId)
                ->first();

            if ($document) {
                Storage::disk('local')->delete($document->file_path);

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

                $documentType = $type;

                if ($type === 'other') {
                    $otherType = trim($validated['other_document_type'] ?? '');

                    $documentType = $otherType !== ''
                        ? 'other: '.$otherType
                        : 'other';
                }

                // Stocker le fichier sur le disque local.
                $path = $file->store(
                    'dispense-requests/'.$dispenseRequest->id,
                    'local'
                );

                abort_if($path === false, 500);

                $dispenseRequest->documents()->create([
                    'type' => $documentType,
                    'file_path' => $path,
                    'uploaded_at' => now(),
                ]);
            }
        }

        return redirect()
            ->route('student.dispense-requests.show', $dispenseRequest->id)
            ->with('success', 'Votre demande a bien été modifiée.');
    }

    /**
     * Envoyer une demande de dispense.
     */
    public function submit(DispenseRequest $dispenseRequest): RedirectResponse
    {
        $user = auth()->user();

        abort_unless($user instanceof User && $user->isStudent(), 403);

        abort_unless($dispenseRequest->student_id === $user->id, 403);

        abort_unless(in_array($dispenseRequest->status, [
            DispenseRequest::STATUS_DRAFT,
            DispenseRequest::STATUS_INCOMPLETE,
        ], true), 403);

        // Vérifier que le cours est associé à au moins une section.
        abort_unless(
            $dispenseRequest->course()
                ->whereHas('sections')
                ->exists(),
            403
        );

        // Une demande doit contenir au moins un document.
        abort_unless(
            $dispenseRequest->documents()->exists(),
            422,
            'Veuillez ajouter au moins un document avant de soumettre votre demande.'
        );

        $dispenseRequest->forceFill([
            'status' => DispenseRequest::STATUS_SUBMITTED,
            'submitted_at' => now(),
            'incomplete_reason' => null,
        ])->save();

        return redirect()
            ->route('student.dispense-requests.show', $dispenseRequest)
            ->with('success', 'Votre demande a bien été envoyée.');
    }

    /**
     * Marquer une demande comme incomplète.
     */
    public function markIncomplete(
        Request $request,
        DispenseRequest $dispenseRequest
    ): RedirectResponse {
        $user = auth()->user();

        abort_unless($user instanceof User && $user->isCoordinator(), 403);

        abort_unless(
            $dispenseRequest->status === DispenseRequest::STATUS_SUBMITTED,
            403
        );

        $validated = $request->validate([
            'incomplete_reason' => [
                'required',
                'string',
            ],
        ], [
            'incomplete_reason.required' => 'Veuillez préciser les éléments manquants.',
        ]);

        $dispenseRequest->forceFill([
            'status' => DispenseRequest::STATUS_INCOMPLETE,
            'incomplete_reason' => $validated['incomplete_reason'],
        ])->save();

        return redirect()->route(
            'coordinator.dispense-requests.show',
            $dispenseRequest
        );
    }

    /**
     * Marquer une demande comme complète et demander les avis.
     */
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

            abort_if(
                $teacherIds->isEmpty(),
                422,
                'Aucun professeur associé au cours.'
            );

            foreach ($teacherIds as $teacherId) {
                $opinion = new DispenseRequestOpinion;

                $opinion->teacher_id = $teacherId;

                $dispenseRequest->opinions()->save($opinion);
            }
        });

        return redirect()->route(
            'coordinator.dispense-requests.show',
            $dispenseRequest
        );
    }

    /**
     * Prendre une décision concernant une demande.
     */
    public function decide(
        Request $request,
        DispenseRequest $dispenseRequest
    ): RedirectResponse {
        $user = auth()->user();

        abort_unless($user instanceof User && $user->isCoordinator(), 403);

        $validated = $request->validate([
            'status' => [
                'required',
                'in:accepted,refused',
            ],

            'decision_reason' => [
                'required',
                'string',
            ],
        ], [
            'status.required' => 'Veuillez sélectionner une décision.',
            'status.in' => 'La décision sélectionnée est invalide.',
            'decision_reason.required' => 'Veuillez expliquer votre décision.',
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

        $dispenseRequest->refresh()->load('course');

        $student = $dispenseRequest->student()
            ->where('role', 'student')
            ->first();

        $authorizedTeachers = $dispenseRequest->opinions()
            ->whereNotNull('opinion_given_at')
            ->with('teacher')
            ->get()
            ->pluck('teacher')
            ->filter(function ($teacher) use ($dispenseRequest) {
                return $teacher instanceof User
                    && $teacher->isTeacher()
                    && $teacher->taughtCourses()
                        ->whereKey($dispenseRequest->course_id)
                        ->exists();
            });

        $recipients = collect([$student])
            ->merge($authorizedTeachers)
            ->filter()
            ->filter(function (User $recipient) {
                $email = trim((string) $recipient->email);

                return $email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL);
            })
            ->unique(function (User $recipient) {
                return mb_strtolower(trim($recipient->email));
            });

        foreach ($recipients as $recipient) {
            try {
                Mail::to($recipient->email)->send(
                    new DispenseRequestDecisionMail($dispenseRequest)
                );
            } catch (\Throwable $exception) {
                \Illuminate\Support\Facades\Log::warning(
                    'Impossible d’envoyer le courriel de décision de dispense.',
                    ['exception' => get_class($exception)]
                );
            }
        }

        return redirect()->route(
            'coordinator.dispense-requests.show',
            $dispenseRequest
        );
    }
}
