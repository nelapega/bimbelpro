<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\StudentRegistration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StudentRegistrationController extends Controller
{
    public function create(Request $request): Response
    {
        $classrooms = Classroom::with('tutor:id,name')
            ->withCount(['students' => fn ($q) => $q->where('status', 'aktif')])
            ->where('status', 'aktif')
            ->orderBy('grade_level')
            ->orderBy('name')
            ->get();

        return Inertia::render('public/StudentRegister', [
            'classrooms' => $classrooms,
            'selectedClassroomId' => $request->integer('classroom_id') ?: null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'classroom_id' => ['required', 'exists:classrooms,id'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'grade_level' => ['required', 'in:SD,SMP,SMA,UTBK'],
            'school_origin' => ['nullable', 'string', 'max:255'],
            'parent_name' => ['required', 'string', 'max:255'],
            'parent_phone' => ['required', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'email.unique' => 'Email ini sudah terdaftar sebagai akun aktif. Silakan gunakan email lain.',
        ]);

        $regNumber = 'REG-'.now()->format('Y').'-'.str_pad((string) (StudentRegistration::count() + 1), 3, '0', STR_PAD_LEFT).'-'.rand(10, 99);

        $registration = StudentRegistration::create([
            ...$validated,
            'registration_number' => $regNumber,
            'status' => 'pending',
        ]);

        return redirect()
            ->route('student.register.status', ['q' => $registration->registration_number])
            ->with('status', "Pendaftaran berhasil dikirim! Simpan Nomor Registrasi Anda: {$registration->registration_number}");
    }

    public function checkStatus(Request $request): Response
    {
        $query = trim($request->string('q')->toString());
        $registrations = collect();

        if ($query !== '') {
            $registrations = StudentRegistration::with([
                'classroom:id,name,subject,level,monthly_fee',
                'student:id,nis,name,email',
            ])
                ->where('registration_number', $query)
                ->orWhere('parent_phone', 'like', "%{$query}%")
                ->orWhere('email', $query)
                ->latest()
                ->get();
        }

        return Inertia::render('public/StudentRegistrationStatus', [
            'query' => $query,
            'registrations' => $registrations,
        ]);
    }
}