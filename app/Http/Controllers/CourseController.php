<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Section;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CourseController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): Response
    {
        abort_unless(auth()->user()?->isCoordinator(), 403);

        $courses = Course::with([
            'teachers:id,first_name,last_name',
            'sections:id,name',
        ])->orderBy('name')->get();

        return Inertia::render('Courses/Index', [
            'courses' => $courses,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): Response
    {
        abort_unless(auth()->user()?->isCoordinator(), 403);

        $teachers = User::where('role', 'teacher')
            ->orderBy('last_name')
            ->get(['id', 'first_name', 'last_name']);

        $sections = Section::orderBy('name')
            ->get(['id', 'name']);

        return Inertia::render('Courses/Create', [
            'teachers' => $teachers,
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
            'name' => ['required', 'string', 'max:255'],
            'session_count' => ['required', 'integer', 'min:1'],

            'teacher_ids' => ['required', 'array', 'min:1'],
            'teacher_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('users', 'id')->where('role', 'teacher'),
            ],

            'section_ids' => ['required', 'array', 'min:1'],
            'section_ids.*' => [
                'integer',
                'distinct',
                'exists:sections,id',
            ],
        ]);

        DB::transaction(function () use ($validated) {
            $course = Course::create([
                'name' => $validated['name'],
                'session_count' => $validated['session_count'],
            ]);

            $course->teachers()->sync($validated['teacher_ids']);

            $course->sections()->sync($validated['section_ids']);
        });

        return redirect()->route('courses.index');
    }

    /**
     * Display the specified resource.
     */
    public function show(Course $course): Response
    {
        abort_unless(auth()->user()?->isCoordinator(), 403);

        $course->load([
            'teachers:id,first_name,last_name',
            'sections:id,name',
        ]);

        return Inertia::render('Courses/Show', [
            'course' => $course,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Course $course): Response
    {
        abort_unless(auth()->user()?->isCoordinator(), 403);

        $course->load([
            'teachers:id,first_name,last_name',
            'sections:id,name',
        ]);

        $teachers = User::where('role', 'teacher')
            ->orderBy('last_name')
            ->get(['id', 'first_name', 'last_name']);

        $sections = Section::orderBy('name')
            ->get(['id', 'name']);

        return Inertia::render('Courses/Edit', [
            'course' => $course,
            'teachers' => $teachers,
            'sections' => $sections,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Course $course): RedirectResponse
    {
        abort_unless(auth()->user()?->isCoordinator(), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'session_count' => ['required', 'integer', 'min:1'],

            'teacher_ids' => ['required', 'array', 'min:1'],
            'teacher_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('users', 'id')->where('role', 'teacher'),
            ],

            'section_ids' => ['required', 'array', 'min:1'],
            'section_ids.*' => [
                'integer',
                'distinct',
                'exists:sections,id',
            ],
        ]);

        DB::transaction(function () use ($validated, $course) {
            $course->update([
                'name' => $validated['name'],
                'session_count' => $validated['session_count'],
            ]);

            $course->teachers()->sync($validated['teacher_ids']);

            $course->sections()->sync($validated['section_ids']);
        });

        return redirect()->route('courses.index');
    }
}
