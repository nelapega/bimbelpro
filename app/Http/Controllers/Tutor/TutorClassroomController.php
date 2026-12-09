<?php

namespace App\Http\Controllers\Tutor;

use App\Http\Controllers\Controller;
use App\Models\Classroom;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TutorClassroomController extends Controller
{
    public function index(Request $request): Response
    {
        $classrooms = Classroom::with([
            'academicPeriod:id,name',
            'schedules:id,classroom_id,day,start_time,end_time,room',
        ])
            ->withCount(['students', 'learningMaterials'])
            ->where('tutor_id', $request->user()->id)
            ->latest()
            ->get();

        return Inertia::render('tutor/Classrooms/Index', [
            'classrooms' => $classrooms,
        ]);
    }
}