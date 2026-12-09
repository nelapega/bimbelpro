<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StudentAttendanceController extends Controller
{
    public function index(Request $request): Response
    {
        $student = $request->user()->student;

        $attendances = $student
            ? Attendance::with(['classroom:id,name,subject', 'tutor:id,name'])
                ->where('student_id', $student->id)
                ->latest('date')
                ->get()
            : collect();

        $summary = [
            'hadir' => $attendances->where('status', 'hadir')->count(),
            'izin' => $attendances->where('status', 'izin')->count(),
            'sakit' => $attendances->where('status', 'sakit')->count(),
            'alpa' => $attendances->where('status', 'alpa')->count(),
        ];

        return Inertia::render('Student/Attendances/Index', [
            'attendances' => $attendances,
            'summary' => $summary,
        ]);
    }
}