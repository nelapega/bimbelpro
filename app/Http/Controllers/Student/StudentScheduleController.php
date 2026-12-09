<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Schedule;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StudentScheduleController extends Controller
{
    public function index(Request $request): Response
    {
        $student = $request->user()->student()->with('classroom:id,name,subject,level')->first();

        $schedules = $student?->classroom_id
            ? Schedule::with('tutor:id,name')
                ->where('classroom_id', $student->classroom_id)
                ->orderByRaw("FIELD(day, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu')")
                ->orderBy('start_time')
                ->get()
            : [];

        return Inertia::render('Student/Schedules/Index', [
            'classroom' => $student?->classroom,
            'schedules' => $schedules,
        ]);
    }
}