<?php

namespace App\Http\Controllers\Tutor;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Classroom;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class TutorAttendanceController extends Controller
{
    public function index(Request $request): Response
    {
        $tutorId = $request->user()->id;

        $classrooms = Classroom::where('tutor_id', $tutorId)
            ->where('status', 'aktif')
            ->orderBy('name')
            ->get(['id', 'name', 'subject', 'level']);

        $selectedClassroomId = $request->integer('classroom_id') ?: ($classrooms->first()?->id ?? 0);
        $selectedDate = $request->string('date')->toString() ?: now()->toDateString();

        $students = [];
        $existingLessonSummary = '';

        if ($selectedClassroomId) {
            $existingMap = Attendance::where('classroom_id', $selectedClassroomId)
                ->whereDate('date', $selectedDate)
                ->get()
                ->keyBy('student_id');

            $existingLessonSummary = $existingMap->first()?->lesson_summary ?? '';

            $students = Student::where('classroom_id', $selectedClassroomId)
                ->where('status', 'aktif')
                ->orderBy('name')
                ->get(['id', 'nis', 'name'])
                ->map(function ($student) use ($existingMap) {
                    $record = $existingMap->get($student->id);

                    return [
                        'id' => $student->id,
                        'nis' => $student->nis,
                        'name' => $student->name,
                        'status' => $record?->status ?? 'hadir',
                        'notes' => $record?->notes ?? '',
                    ];
                });
        }

        $historyDates = Attendance::with('classroom:id,name')
            ->where('tutor_id', $tutorId)
            ->select('classroom_id', 'date', 'lesson_summary')
            ->distinct()
            ->latest('date')
            ->take(10)
            ->get();

        return Inertia::render('tutor/Attendances/Index', [
            'classrooms' => $classrooms,
            'selectedClassroomId' => $selectedClassroomId,
            'selectedDate' => $selectedDate,
            'students' => $students,
            'lessonSummary' => $existingLessonSummary,
            'historyDates' => $historyDates,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $tutorId = $request->user()->id;

        $validated = $request->validate([
            'classroom_id' => ['required', 'exists:classrooms,id'],
            'date' => ['required', 'date'],
            'lesson_summary' => ['nullable', 'string', 'max:1000'],
            'records' => ['required', 'array', 'min:1'],
            'records.*.student_id' => ['required', 'exists:students,id'],
            'records.*.status' => ['required', 'in:hadir,izin,sakit,alpa'],
            'records.*.notes' => ['nullable', 'string', 'max:255'],
        ]);

        // Validasi kepemilikan kelas
        $classroom = Classroom::where('id', $validated['classroom_id'])
            ->where('tutor_id', $tutorId)
            ->firstOrFail();

        DB::transaction(function () use ($validated, $classroom, $tutorId) {
            foreach ($validated['records'] as $item) {
                Attendance::updateOrCreate(
                    [
                        'classroom_id' => $classroom->id,
                        'student_id' => $item['student_id'],
                        'date' => $validated['date'],
                    ],
                    [
                        'tutor_id' => $tutorId,
                        'status' => $item['status'],
                        'notes' => $item['notes'] ?? null,
                        'lesson_summary' => $validated['lesson_summary'] ?? null,
                    ]
                );
            }
        });

        return back()->with('status', 'Absensi siswa dan ringkasan materi berhasil disimpan.');
    }
}