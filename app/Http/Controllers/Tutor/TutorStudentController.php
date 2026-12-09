<?php

namespace App\Http\Controllers\Tutor;

use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\Student;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TutorStudentController extends Controller
{
    public function index(Request $request): Response
    {
        $tutorId = $request->user()->id;
        $classroomFilter = $request->integer('classroom_id');

        $classrooms = Classroom::where('tutor_id', $tutorId)
            ->orderBy('name')
            ->get(['id', 'name', 'level']);

        $classroomIds = $classrooms->pluck('id');

        // Hanya mengambil kolom akademik/pembelajaran (tanpa kontak wali/keuangan)
        $students = Student::with('classroom:id,name,level')
            ->whereIn('classroom_id', $classroomIds)
            ->when($classroomFilter, fn ($q) => $q->where('classroom_id', $classroomFilter))
            ->where('status', 'aktif')
            ->orderBy('name')
            ->get(['id', 'classroom_id', 'nis', 'name', 'grade_level', 'school_origin', 'status']);

        return Inertia::render('tutor/Students/Index', [
            'students' => $students,
            'classrooms' => $classrooms,
            'selectedClassroom' => $classroomFilter ?: null,
        ]);
    }
}