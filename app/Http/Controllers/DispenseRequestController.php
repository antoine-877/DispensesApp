<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\DispenseRequest;
use App\Models\DispenseRequestOpinion;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DispenseRequestController extends Controller
{
    /**
     * Display a listing of the resource.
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

        return Inertia::render('DispenseRequests/Index', [
            'dispenseRequests' => $dispenseRequests,
        ]);
    }

    public function create(): Response
    {
        $user = auth()->user();

        abort_unless($user instanceof User && $user->isStudent(), 403);

        abort_if($user->section_id === null, 403);

        $courses = Course::whereHas('sections', function ($query) use ($user) {
            $query->where('sections.id', $user->section_id);
        })->orderBy('name')->get(['id', 'name', 'session_count']);

        return Inertia::render('DispenseRequests/Create', [
            'courses' => $courses,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = auth()->user();

        abort_unless($user instanceof User && $user->isStudent(), 403);

        abort_if($user->section_id === null, 403);

        $validated = $request->validate([
            'course_id' => ['required', 'integer', 'exists:courses,id'],
            'basis' => ['required', 'string'],
        ]);

        $course = Course::whereHas('sections', function ($query) use ($user) {
            $query->where('sections.id', $user->section_id);
        })->findOrFail((int) $validated['course_id']);

        $dispenseRequest = new DispenseRequest;

        $dispenseRequest->student_id = $user->id;
        $dispenseRequest->course_id = $course->id;
        $dispenseRequest->basis = $validated['basis'];
        $dispenseRequest->status = DispenseRequest::STATUS_DRAFT;

        $dispenseRequest->save();

        return redirect()->route('dispense-requests.show', $dispenseRequest);
    }

    public function show(DispenseRequest $dispenseRequest): Response
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);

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

        } elseif ($user->isCoordinator()) {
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
            'documents:id,dispense_request_id,type,uploaded_at',
        ]);

        $data = $dispenseRequest->only([
            'id',
            'status',
            'basis',
            'submitted_at',
            'completed_at',
            'decided_at',
            'student',
            'course',
            'documents',
        ]);

        if ($user->isStudent() || $user->isCoordinator()) {
            $data['incomplete_reason'] = $dispenseRequest->incomplete_reason;
            $data['decision_reason'] = $dispenseRequest->decision_reason;
        }

        if ($user->isCoordinator() || $user->isTeacher()) {
            $opinions = $dispenseRequest->opinions();

            if ($user->isTeacher()) {
                $opinions->where('teacher_id', $user->id);
            }

            $data['opinions'] = $opinions
                ->with('teacher:id,first_name,last_name')
                ->get();
        }

        return Inertia::render('DispenseRequests/Show', [
            'dispenseRequest' => $data,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(DispenseRequest $dispenseRequest): Response
    {
        $user = auth()->user();

        abort_unless($user instanceof User && $user->isStudent(), 403);

        abort_unless($dispenseRequest->student_id === $user->id, 403);

        abort_unless(in_array($dispenseRequest->status, [
            DispenseRequest::STATUS_DRAFT,
            DispenseRequest::STATUS_INCOMPLETE,
        ], true), 403);

        abort_if($user->section_id === null, 403);

        $courses = Course::whereHas('sections', function ($query) use ($user) {
            $query->where('sections.id', $user->section_id);
        })->orderBy('name')->get(['id', 'name', 'session_count']);

        return Inertia::render('DispenseRequests/Edit', [
            'dispenseRequest' => $dispenseRequest->only([
                'id',
                'course_id',
                'basis',
                'status',
                'incomplete_reason',
            ]),
            'courses' => $courses,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, DispenseRequest $dispenseRequest): RedirectResponse
    {
        $user = auth()->user();

        abort_unless($user instanceof User && $user->isStudent(), 403);

        abort_unless($dispenseRequest->student_id === $user->id, 403);

        abort_unless(in_array($dispenseRequest->status, [
            DispenseRequest::STATUS_DRAFT,
            DispenseRequest::STATUS_INCOMPLETE,
        ], true), 403);

        abort_if($user->section_id === null, 403);

        $validated = $request->validate([
            'course_id' => ['required', 'integer', 'exists:courses,id'],
            'basis' => ['required', 'string'],
        ]);

        $course = Course::whereHas('sections', function ($query) use ($user) {
            $query->where('sections.id', $user->section_id);
        })->findOrFail((int) $validated['course_id']);

        $dispenseRequest->update([
            'course_id' => $course->id,
            'basis' => $validated['basis'],
        ]);

        return redirect()->route('dispense-requests.show', $dispenseRequest);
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


    /**
     * Confirme la complétude du dossier et le transmet aux professeurs concernés.
     *
     * La coordinatrice vérifie manuellement les documents et décide si le dossier
     * est complet. Une fois confirmé, chaque professeur concerné doit rendre
     * son avis avant le retour de la demande à la coordinatrice pour décision.
     */
    public function markComplete(DispenseRequest $dispenseRequest): RedirectResponse
    {
        // Seule la coordinatrice peut confirmer la complétude d'une demande.
        $user = auth()->user();

        abort_unless($user instanceof User && $user->isCoordinator(), 403);

        DB::transaction(function () use ($dispenseRequest) {

            // Verrouiller la demande pour éviter deux transmissions simultanées.
            $request = DispenseRequest::whereKey($dispenseRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Seule une demande soumise peut être déclarée complète.
            abort_unless(
                $request->status === DispenseRequest::STATUS_SUBMITTED,
                403
            );

            // Récupérer les professeurs qui enseignent le cours concerné.
            $teacherIds = $request->course()
                ->firstOrFail()
                ->teachers()
                ->where('users.role', 'teacher')
                ->pluck('users.id');

            // Empêcher la transmission si aucun professeur n'est associé au cours.
            abort_if(
                $teacherIds->isEmpty(),
                422,
                'Aucun professeur associé au cours.'
            );

            // La coordinatrice ayant confirmé la complétude,
            // la demande passe en attente des avis des professeurs.
            $request->forceFill([
                'status' => DispenseRequest::STATUS_AWAITING_OPINION,
                'completed_at' => now(),
                'incomplete_reason' => null,
            ])->save();

            // Créer un avis en attente pour chaque professeur concerné.
            foreach ($teacherIds as $teacherId) {
                $opinion = new DispenseRequestOpinion;

                // Associer l'avis au professeur concerné.
                $opinion->teacher_id = $teacherId;

                // La relation renseigne automatiquement dispense_request_id.
                $request->opinions()->save($opinion);
            }

            // Le statut et tous les avis sont enregistrés dans la même transaction.
            // En cas d'erreur, toutes les opérations sont annulées.
        });

        // Rediriger vers la demande après sa transmission.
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
