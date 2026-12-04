<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicPeriod;
use App\Models\Classroom;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ClassroomController extends Controller
{
    public function index(): Response
    {
        $classrooms = Classroom::with(['tutor:id,name', 'academicPeriod:id,name,is_active'])
            ->withCount('students')
            ->latest()
            ->get();

        $tutors = User::where('role', 'tutor')
            ->orderBy('name')
            ->get(['id', 'name']);

        $academicPeriods = AcademicPeriod::orderByDesc('is_active')
            ->orderByDesc('start_date')
            ->get(['id', 'name', 'is_active']);

        return Inertia::render('Admin/Classrooms/Index', [
            'classrooms' => $classrooms,
            'tutors' => $tutors,
            'academicPeriods' => $academicPeriods,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'subject' => ['required', 'string', 'max:255'],
            'grade_level' => ['required', 'string', 'max:50'],
            'level' => ['nullable', 'string', 'max:100'],
            'tutor_id' => ['nullable', 'exists:users,id'],
            'academic_period_id' => ['nullable', 'exists:academic_periods,id'],
            'capacity' => ['required', 'integer', 'min:1', 'max:100'],
            'monthly_fee' => ['required', 'numeric', 'min:0'],
            'room' => ['nullable', 'string', 'max:100'],
            'status' => ['required', 'in:aktif,nonaktif,selesai'],
        ]);

        Classroom::create($validated);

        return back()->with('status', 'Data kelas berhasil ditambahkan.');
    }

    public function update(Request $request, Classroom $classroom): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'subject' => ['required', 'string', 'max:255'],
            'grade_level' => ['required', 'string', 'max:50'],
            'level' => ['nullable', 'string', 'max:100'],
            'tutor_id' => ['nullable', 'exists:users,id'],
            'academic_period_id' => ['nullable', 'exists:academic_periods,id'],
            'capacity' => ['required', 'integer', 'min:1', 'max:100'],
            'monthly_fee' => ['required', 'numeric', 'min:0'],
            'room' => ['nullable', 'string', 'max:100'],
            'status' => ['required', 'in:aktif,nonaktif,selesai'],
        ]);

        $classroom->update($validated);

        return back()->with('status', 'Data kelas berhasil diperbarui.');
    }

    public function destroy(Classroom $classroom): RedirectResponse
    {
        $classroom->delete();

        return back()->with('status', 'Data kelas berhasil dihapus.');
    }
}
