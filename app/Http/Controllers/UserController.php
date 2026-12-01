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
    public function index(): Response
    {
        abort_unless(auth()->user()?->isCoordinator(), 403);

        $users = User::whereIn('role', ['student', 'teacher'])
            ->orderBy('last_name')
            ->get(['id', 'first_name', 'last_name', 'email', 'role']);

        return Inertia::render('Users/Index', [
            'users' => $users,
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
            'section_id' => [
                'nullable',
                Rule::requiredIf($user->isStudent()),
                'exists:sections,id',
            ],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
        ]);

        $user->fill(Arr::except($validated, ['section_id']));

        $user->section_id = $user->isStudent()
            ? $validated['section_id']
            : null;

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        return redirect()->route('users.index');
    }

    /**
     * Remove the specified resource from storage.
     */
    // public function destroy(string $id)
    // {
    //     //
    // }
}
