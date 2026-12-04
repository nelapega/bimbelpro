<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicPeriod;
use App\Models\Classroom;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class StudentController extends Controller
{
    public function index(Request $request): Response
    {
        $search = $request->string('search')->toString();

        $students = Student::with([
            'classroom:id,name,level',
            'academicPeriod:id,name,is_active',
            'user:id,email',
        ])
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('nis', 'like', "%{$search}%")
                        ->orWhere('parent_name', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->get();

        $classrooms = Classroom::where('status', 'aktif')
            ->orderBy('name')
            ->get(['id', 'name', 'level', 'grade_level']);

        $academicPeriods = AcademicPeriod::orderByDesc('is_active')
            ->orderByDesc('start_date')
            ->get(['id', 'name', 'is_active']);

        return Inertia::render('Admin/Students/Index', [
            'students' => $students,
            'classrooms' => $classrooms,
            'academicPeriods' => $academicPeriods,
            'filters' => ['search' => $search],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nis' => ['required', 'string', 'max:50', 'unique:students,nis'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255', Rule::requiredIf($request->boolean('create_account')), 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'grade_level' => ['required', 'string', 'max:30'],
            'school_origin' => ['nullable', 'string', 'max:255'],
            'parent_name' => ['required', 'string', 'max:255'],
            'parent_phone' => ['required', 'string', 'max:30'],
            'address' => ['nullable', 'string'],
            'classroom_id' => ['nullable', 'exists:classrooms,id'],
            'academic_period_id' => ['nullable', 'exists:academic_periods,id'],
            'status' => ['required', 'in:aktif,nonaktif,lulus'],
            'create_account' => ['boolean'],
        ]);

        DB::transaction(function () use ($validated) {
            $userId = null;

            if (! empty($validated['create_account']) && ! empty($validated['email'])) {
                $user = User::create([
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'password' => Hash::make('siswa123'),
                    'role' => 'student',
                    'email_verified_at' => now(),
                ]);
                $userId = $user->id;
            }

            Student::create([
                ...$validated,
                'user_id' => $userId,
                'joined_at' => now(),
            ]);
        });

        $msg = ! empty($validated['create_account'])
            ? 'Data siswa & akun login berhasil dibuat (Password default: siswa123).'
            : 'Data siswa berhasil ditambahkan.';

        return back()->with('status', $msg);
    }

    public function update(Request $request, Student $student): RedirectResponse
    {
        $validated = $request->validate([
            'nis' => ['required', 'string', 'max:50', Rule::unique('students', 'nis')->ignore($student->id)],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($student->user_id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'grade_level' => ['required', 'string', 'max:30'],
            'school_origin' => ['nullable', 'string', 'max:255'],
            'parent_name' => ['required', 'string', 'max:255'],
            'parent_phone' => ['required', 'string', 'max:30'],
            'address' => ['nullable', 'string'],
            'classroom_id' => ['nullable', 'exists:classrooms,id'],
            'academic_period_id' => ['nullable', 'exists:academic_periods,id'],
            'status' => ['required', 'in:aktif,nonaktif,lulus'],
        ]);

        DB::transaction(function () use ($validated, $student) {
            $student->update($validated);

            if ($student->user && ! empty($validated['email'])) {
                $student->user->update([
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                ]);
            }
        });

        return back()->with('status', 'Data siswa berhasil diperbarui.');
    }

    public function createAccount(Student $student): RedirectResponse
    {
        if ($student->user_id) {
            return back()->with('status', 'Siswa ini sudah memiliki akun login aktif.');
        }

        if (! $student->email) {
            return back()->withErrors(['email' => 'Isi alamat email siswa terlebih dahulu melalui menu Edit sebelum mengaktifkan akun.']);
        }

        DB::transaction(function () use ($student) {
            $user = User::firstOrCreate(
                ['email' => $student->email],
                [
                    'name' => $student->name,
                    'password' => Hash::make('siswa123'),
                    'role' => 'student',
                    'email_verified_at' => now(),
                ]
            );

            $student->update(['user_id' => $user->id]);
        });

        return back()->with('status', "Akun portal siswa untuk {$student->name} aktif (Password default: siswa123).");
    }

    public function renewSemester(Student $student): RedirectResponse
    {
        $activeSemester = AcademicPeriod::where('is_active', true)->first();

        if (! $activeSemester) {
            return back()->withErrors(['semester' => 'Belum ada Periode Semester yang ditetapkan aktif.']);
        }

        $student->update([
            'academic_period_id' => $activeSemester->id,
            'status' => 'aktif',
        ]);

        return back()->with('status', "{$student->name} berhasil diperpanjang ke {$activeSemester->name}.");
    }

    public function destroy(Student $student): RedirectResponse
    {
        $student->delete();

        return back()->with('status', 'Data siswa berhasil dihapus.');
    }
}
