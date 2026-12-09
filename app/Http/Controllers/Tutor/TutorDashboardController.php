<?php

namespace App\Http\Controllers\Tutor;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Attendance;
use App\Models\Classroom;
use App\Models\LearningMaterial;
use App\Models\Schedule;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TutorDashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $tutorId = $request->user()->id;

        $classrooms = Classroom::with('academicPeriod:id,name')
            ->withCount('students')
            ->where('tutor_id', $tutorId)
            ->where('status', 'aktif')
            ->get();

        $classroomIds = $classrooms->pluck('id');
        $totalStudents = Student::whereIn('classroom_id', $classroomIds)
            ->where('status', 'aktif')
            ->count();

        $totalMaterials = LearningMaterial::where('tutor_id', $tutorId)->count();

        $todayDay = Carbon::now()->locale('id')->isoFormat('dddd');
        $todaySchedules = Schedule::with('classroom:id,name,subject,level')
            ->where('tutor_id', $tutorId)
            ->where('day', $todayDay)
            ->orderBy('start_time')
            ->get();

        $recentAttendances = Attendance::with(['classroom:id,name', 'student:id,name'])
            ->where('tutor_id', $tutorId)
            ->latest('date')
            ->take(5)
            ->get();

        $announcements = Announcement::whereIn('target_role', ['all', 'tutor'])
            ->orderByDesc('is_pinned')
            ->latest()
            ->take(3)
            ->get();

        return Inertia::render('tutor/Dashboard', [
            'stats' => [
                'totalClassrooms' => $classrooms->count(),
                'totalStudents' => $totalStudents,
                'totalMaterials' => $totalMaterials,
                'todaySessions' => $todaySchedules->count(),
            ],
            'classrooms' => $classrooms,
            'todaySchedules' => $todaySchedules,
            'recentAttendances' => $recentAttendances,
            'announcements' => $announcements,
        ]);
    }
}