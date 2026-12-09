<?php

namespace App\Http\Controllers\Tutor;

use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\StudentAssessment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TutorAssessmentController extends Controller
{
    public function index(Request $request): Response
    {
        $tutorId = $request->user()->id;

        $classrooms = Classroom::where('tutor_id', $tutorId)
            ->with(['students' => fn ($q) => $q->where('status', 'aktif')->orderBy('name')])
            ->orderBy('name')
            ->get(['id', 'name', 'subject', 'grade_level']);

        $selectedClassroomId = $request->integer('classroom_id') ?: ($classrooms->first()?->id ?? 0);

        $assessments = StudentAssessment::with([
            'student:id,nis,name',
            'classroom:id,name,subject',
        ])
            ->where('tutor_id', $tutorId)
            ->when($selectedClassroomId, fn ($q) => $q->where('classroom_id', $selectedClassroomId))
            ->orderByDesc('exam_date')
            ->orderByDesc('id')
            ->get();

        return Inertia::render('tutor/Assessments/Index', [
            'classrooms' => $classrooms,
            'selectedClassroomId' => $selectedClassroomId,
            'assessments' => $assessments,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $tutorId = $request->user()->id;

        $validated = $request->validate([
            'classroom_id' => ['required', 'exists:classrooms,id'],
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', 'in:tryout,kuis,tugas,evaluasi'],
            'exam_date' => ['required', 'date'],
            'scores' => ['required', 'array', 'min:1'],
            'scores.*.student_id' => ['required', 'exists:students,id'],
            'scores.*.score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'scores.*.notes' => ['nullable', 'string', 'max:500'],
        ]);

        $classroom = Classroom::where('id', $validated['classroom_id'])
            ->where('tutor_id', $tutorId)
            ->firstOrFail();

        $savedCount = 0;

        foreach ($validated['scores'] as $item) {
            if ($item['score'] === null || $item['score'] === '') {
                continue;
            }

            StudentAssessment::updateOrCreate(
                [
                    'classroom_id' => $classroom->id,
                    'student_id' => $item['student_id'],
                    'title' => $validated['title'],
                    'exam_date' => $validated['exam_date'],
                ],
                [
                    'tutor_id' => $tutorId,
                    'category' => $validated['category'],
                    'score' => $item['score'],
                    'notes' => $item['notes'] ?? null,
                ]
            );

            $savedCount++;
        }

        return back()->with('status', "Berhasil menyimpan {$savedCount} data nilai untuk {$validated['title']}.");
    }

    public function destroy(Request $request, StudentAssessment $assessment): RedirectResponse
    {
        if ($assessment->tutor_id !== $request->user()->id) {
            abort(403, 'Anda tidak berhak menghapus nilai ini.');
        }

        $assessment->delete();

        return back()->with('status', 'Data nilai berhasil dihapus.');
    }
}