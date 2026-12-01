<?php

namespace App\Http\Controllers;

use App\Models\Section;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SectionController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): Response
    {
        abort_unless(auth()->user()?->isCoordinator(), 403);

        $sections = Section::orderBy('name')->get();

        return Inertia::render('Sections/Index', [
            'sections' => $sections,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): Response
    {
        abort_unless(auth()->user()?->isCoordinator(), 403);

        return Inertia::render('Sections/Create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()?->isCoordinator(), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:sections,name'],
        ]);

        Section::create($validated);

        return redirect()->route('sections.index');
    }

    /**
     * Display the specified resource.
     */
    public function show(Section $section): Response
    {
        abort_unless(auth()->user()?->isCoordinator(), 403);

        $section->load([
            'courses:id,name,session_count',
            'users:id,section_id,first_name,last_name',
        ]);

        return Inertia::render('Sections/Show', [
            'section' => $section,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Section $section): Response
    {
        abort_unless(auth()->user()?->isCoordinator(), 403);

        return Inertia::render('Sections/Edit', [
            'section' => $section,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Section $section): RedirectResponse
    {
        abort_unless(auth()->user()?->isCoordinator(), 403);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('sections', 'name')->ignore($section->id),
            ],
        ]);

        $section->update($validated);

        return redirect()->route('sections.index');
    }
}
