<?php

namespace App\Http\Controllers\Tutor;

use App\Http\Controllers\Controller;
use App\Models\Schedule;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TutorScheduleController extends Controller
{
    public function index(Request $request): Response
    {
        $schedules = Schedule::with('classroom:id,name,subject,grade_level,level')
            ->where('tutor_id', $request->user()->id)
            ->orderByRaw("FIELD(day, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu')")
            ->orderBy('start_time')
            ->get();

        return Inertia::render('tutor/Schedules/Index', [
            'schedules' => $schedules,
        ]);
    }
}