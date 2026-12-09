<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Attendance;
use App\Models\Invoice;
use App\Models\LearningMaterial;
use App\Models\Schedule;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StudentDashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $student = $request->user()->student()->with([
            'classroom.tutor:id,name,email',
            'academicPeriod:id,name',
        ])->first();

        if (! $student) {
            return Inertia::render('Student/Dashboard', [
                'student' => null,
                'stats' => [
                    'attendanceRate' => 0,
                    'totalMaterials' => 0,
                    'unpaidInvoices' => 0,
                    'weeklySessions' => 0,
                ],
                'todaySchedules' => [],
                'recentMaterials' => [],
                'announcements' => [],
            ]);
        }

        $classroomId = $student->classroom_id;

        $totalAttendances = Attendance::where('student_id', $student->id)->count();
        $presentCount = Attendance::where('student_id', $student->id)
            ->where('status', 'hadir')
            ->count();
        $attendanceRate = $totalAttendances > 0
            ? (int) round(($presentCount / $totalAttendances) * 100)
            : 100;

        $totalMaterials = $classroomId
            ? LearningMaterial::where('classroom_id', $classroomId)->count()
            : 0;

        $unpaidInvoices = Invoice::where('student_id', $student->id)
            ->where('status', '!=', 'lunas')
            ->count();

        $weeklySessions = $classroomId
            ? Schedule::where('classroom_id', $classroomId)->count()
            : 0;

        $todayDay = Carbon::now()->locale('id')->isoFormat('dddd');
        $todaySchedules = $classroomId
            ? Schedule::with('tutor:id,name')
                ->where('classroom_id', $classroomId)
                ->where('day', $todayDay)
                ->orderBy('start_time')
                ->get()
            : [];

        $recentMaterials = $classroomId
            ? LearningMaterial::where('classroom_id', $classroomId)
                ->orderByDesc('meeting_number')
                ->latest()
                ->take(3)
                ->get()
            : [];

        $announcements = Announcement::whereIn('target_role', ['all', 'student'])
            ->orderByDesc('is_pinned')
            ->latest()
            ->take(3)
            ->get();

        return Inertia::render('Student/Dashboard', [
            'student' => $student,
            'stats' => [
                'attendanceRate' => $attendanceRate,
                'totalMaterials' => $totalMaterials,
                'unpaidInvoices' => $unpaidInvoices,
                'weeklySessions' => $weeklySessions,
            ],
            'todaySchedules' => $todaySchedules,
            'recentMaterials' => $recentMaterials,
            'announcements' => $announcements,
        ]);
    }
}