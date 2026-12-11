<?php

namespace App\Http\Controllers;

use App\Concerns\UserValidationRules;
use App\Models\Section;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    use UserValidationRules;

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): Response
    {
        $user = auth()->user();
        abort_unless($user?->isCoordinator() || $user?->isAdmin(), 403);

        $validated = $request->validate(
            $this->userIndexRules(),
            $this->userValidationMessages()
        );

        $query = User::query()
            ->with('section:id,name')
            ->where('id', '!=', auth()->id())
            ->orderBy('last_name')
            ->orderBy('first_name');

        if (! empty($validated['search'])) {
            $search = $validated['search'];

            $query->where(function ($query) use ($search) {
                $query->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%");
            });
        }

        if (! empty($validated['role'])) {
            $query->where('role', $validated['role']);
        }

        $users = $query->paginate(10)->withQueryString();

        return Inertia::render('Coordinator/UserList/Index', [
            'users' => $users,
            'filters' => [
                'search' => $validated['search'] ?? '',
                'role' => $validated['role'] ?? '',
                'sections' => Section::orderBy('name')->get(['id', 'name']),
            ],
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): Response
    {
        abort_unless(auth()->user()?->isCoordinator(), 403);

        $sections = Section::orderBy('name')->get(['id', 'name']);

        return Inertia::render('Users/Create', [
            'sections' => $sections,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()?->isCoordinator(), 403);

        $validated = $request->validate(
            $this->userStoreRules(),
            $this->userValidationMessages()
        );

        $user = new User;

        $user->first_name = $validated['first_name'];
        $user->last_name = $validated['last_name'];
        $user->email = $validated['email'];
        $user->password = $validated['password'];
        $user->role = $validated['role'];

        $user->section_id = $validated['role'] === 'student'
            ? $validated['section_id']
            : null;

        $user->address = $validated['address'] ?? null;
        $user->phone = $validated['phone'] ?? null;

        $user->save();

        return redirect()->route('users.index');
    }

    /**
     * Display the specified resource.
     */
    public function show(User $user): Response
    {
        abort_unless(auth()->user()?->isCoordinator(), 403);

        abort_unless($user->isStudent() || $user->isTeacher(), 404);

        return Inertia::render('Users/Show', [
            'user' => $user->only([
                'id',
                'first_name',
                'last_name',
                'email',
                'role',
                'address',
                'phone',
            ]),
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(User $user): Response
    {
        abort_unless(auth()->user()?->isCoordinator(), 403);

        abort_unless($user->isStudent() || $user->isTeacher(), 404);

        $sections = Section::orderBy('name')->get(['id', 'name']);

        return Inertia::render('Users/Edit', [
            'user' => $user->only([
                'id',
                'first_name',
                'last_name',
                'email',
                'role',
                'section_id',
                'address',
                'phone',
            ]),
            'sections' => $sections,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        $currentUser = auth()->user();
        abort_unless($currentUser?->isCoordinator() || $currentUser?->isAdmin(), 403);

        // Empêcher la modification de son propre compte.
        abort_unless($user->id !== auth()->id(), 403);

        // Seuls les étudiants et professeurs peuvent être modifiés.
        abort_unless($user->isStudent() || $user->isTeacher(), 404);

        $validated = $request->validate(
            $this->userUpdateRules($user),
            $this->userValidationMessages()
        );

        $user->fill(Arr::except($validated, ['section_id', 'role']));

        $user->role = $validated['role'];

        // Une section est uniquement associée à un étudiant.
        $user->section_id = $validated['role'] === 'student'
            ? $validated['section_id']
            : null;

        // Si l'adresse e-mail change, elle doit être vérifiée à nouveau.
        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        return redirect()->route('coordinator.users.index')
            ->with('success', 'Utilisateur modifié avec succès.');
    }

    public function adminIndex(): Response
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $users = User::query()
            ->with('section:id,name')
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->paginate(10);

        return Inertia::render('Admin/UserList/Index', [
            'users' => $users,
            'authUserId' => auth()->id(),
        ]);
    }

    public function adminUpdateRole(Request $request, User $user): RedirectResponse
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        // Empêcher l'administrateur de modifier son propre rôle.
        abort_unless($user->id !== auth()->id(), 403);

        $validated = $request->validate(
            $this->adminUpdateRoleRules(),
            $this->userValidationMessages()
        );

        $user->role = $validated['role'];
        $user->section_id = null;
        $user->save();

        return redirect()->route('admin.users.index')
            ->with('success', 'Rôle attribué avec succès.');
    }
}
