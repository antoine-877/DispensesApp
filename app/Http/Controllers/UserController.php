<?php

namespace App\Http\Controllers;

use App\Models\Section;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): Response
    {
        abort_unless(auth()->user()?->isCoordinator(), 403);

        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'role' => [
                'nullable',
                Rule::in(['student', 'teacher', 'coordinator', 'admin']),
            ],
        ]);

        $query = User::query()
            ->with('section:id,name')
            ->where('id', '!=', auth()->id())
            ->orderBy('last_name')
            ->orderBy('first_name');

        // Recherche par prénom ou nom
        if (! empty($validated['search'])) {
            $search = $validated['search'];

            $query->where(function ($query) use ($search) {
                $query->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%");
            });
        }

        // Filtre par rôle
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

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => ['required', Rule::in(['student', 'teacher'])],
            'section_id' => ['nullable', 'required_if:role,student', 'exists:sections,id'],
        ]);

        $user = new User;

        $user->first_name = $validated['first_name'];
        $user->last_name = $validated['last_name'];
        $user->email = $validated['email'];
        $user->password = $validated['password'];
        $user->role = $validated['role'];
        $user->section_id = $user->isStudent()
            ? $validated['section_id']
            : null;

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
        abort_unless(auth()->user()?->isCoordinator(), 403);

        // Empêcher la modification de son propre compte
        abort_unless($user->id !== auth()->id(), 403);

        // Seuls les étudiants et professeurs peuvent être modifiés
        abort_unless($user->isStudent() || $user->isTeacher(), 404);

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'role' => ['required', Rule::in(['student', 'teacher', 'coordinator'])],
            'section_id' => [
                'nullable',
                'required_if:role,student',
                'exists:sections,id',
            ],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'section_id' => [
                'nullable',
                'exists:sections,id',
            ],
        ]);

        $user->fill(Arr::except($validated, ['section_id', 'role']));

        // Mise à jour du rôle
        $user->role = $validated['role'];

        // Si l'adresse e-mail change, elle doit être vérifiée à nouveau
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

        // Empêcher l'administrateur de modifier son propre rôle
        abort_unless($user->id !== auth()->id(), 403);

        $validated = $request->validate([
            'role' => ['required', Rule::in(['coordinator', 'admin'])],
        ]);

        $user->role = $validated['role'];
        $user->section_id = null;
        $user->save();

        return redirect()->route('admin.users.index')
            ->with('success', 'Rôle attribué avec succès.');
    }
}
