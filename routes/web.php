<?php

use App\Http\Controllers\Admin\AcademicPeriodController as AdminAcademicPeriodController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AttendanceController as AdminAttendanceController;
use App\Http\Controllers\Admin\ClassroomController as AdminClassroomController;
use App\Http\Controllers\Admin\InvoiceController as AdminInvoiceController;
use App\Http\Controllers\Admin\PaymentController as AdminPaymentController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\ScheduleController as AdminScheduleController;
use App\Http\Controllers\Admin\StudentController as AdminStudentController;
use App\Http\Controllers\Admin\TutorApplicationController as AdminTutorApplicationController;
use App\Http\Controllers\Admin\TutorController as AdminTutorController;
use App\Http\Controllers\Public\TutorRegistrationController;
use App\Http\Controllers\Student\StudentAttendanceController;
use App\Http\Controllers\Student\StudentClassroomController;
use App\Http\Controllers\Student\StudentDashboardController;
use App\Http\Controllers\Student\StudentInvoiceController;
use App\Http\Controllers\Student\StudentScheduleController;
use App\Http\Controllers\Student\StudentProfileController;
use App\Http\Controllers\Student\StudentAssessmentController;
use App\Http\Controllers\Tutor\TutorAssessmentController;
use App\Http\Controllers\Tutor\TutorAnnouncementController;
use App\Http\Controllers\Tutor\TutorAttendanceController;
use App\Http\Controllers\Tutor\TutorClassroomController;
use App\Http\Controllers\Tutor\TutorDashboardController;
use App\Http\Controllers\Tutor\TutorMaterialController;
use App\Http\Controllers\Tutor\TutorProfileController;
use App\Http\Controllers\Tutor\TutorScheduleController;
use App\Http\Controllers\Tutor\TutorStudentController;
use App\Http\Controllers\Admin\StudentRegistrationController as AdminStudentRegistrationController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\StudentRegistrationController as PublicStudentRegistrationController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// ==========================================
// 1. HALAMAN UMUM (SEBELUM LOGIN)
// ==========================================
Route::get('/', [HomeController::class, 'index'])->name('home');

// Pendaftaran Calon Siswa Baru (Publik)
Route::get('/daftar-siswa', [PublicStudentRegistrationController::class, 'create'])->name('student.register');
Route::post('/daftar-siswa', [PublicStudentRegistrationController::class, 'store'])->name('student.register.store');
Route::get('/cek-pendaftaran-siswa', [PublicStudentRegistrationController::class, 'checkStatus'])->name('student.register.status');

// Pendaftaran Calon Tutor (Publik)
Route::get('/daftar-tutor', [TutorRegistrationController::class, 'create'])->name('tutor.register');
Route::post('/daftar-tutor', [TutorRegistrationController::class, 'store'])->name('tutor.register.store');
Route::get('/informasi-pendaftaran', [TutorRegistrationController::class, 'info'])->name('tutor.register.info');
Route::get('/informasi-pendaftaran/cek', [TutorRegistrationController::class, 'checkStatus'])->name('tutor.register.status');
// ==========================================
// 2. HALAMAN PENGGUNA TERAUTENTIKASI
// ==========================================
Route::middleware(['auth', 'verified'])->group(function () {

    // REDIRECT DASHBOARD BERDASARKAN ROLE
    Route::get('/dashboard', function (Request $request) {
        $user = $request->user();

        if ($user->isAdmin()) {
            return redirect()->intended(route('admin.dashboard', absolute: false));
        }

        if ($user->isTutor()) {
            return redirect()->intended(route('tutor.dashboard', absolute: false));
        }

        if ($user->isStudent()) {
            return redirect()->intended(route('student.dashboard', absolute: false));
        }

        abort(403, 'Role pengguna tidak dikenali.');
    })->name('dashboard');

    // ==========================================
    // 3. FITUR ADMIN (PENGELOLA UTAMA)
    // ==========================================
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        // 1. Dashboard
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

        // 2. Pendaftaran Tutor
        Route::get('/pendaftaran-tutor', [AdminTutorApplicationController::class, 'index'])->name('tutor-applications.index');
        Route::post('/pendaftaran-tutor/{application}/status', [AdminTutorApplicationController::class, 'updateStatus'])->name('tutor-applications.update-status');

        // 2B. Periode Semester
        Route::get('/semester', [AdminAcademicPeriodController::class, 'index'])->name('academic-periods.index');
        Route::post('/semester', [AdminAcademicPeriodController::class, 'store'])->name('academic-periods.store');
        Route::put('/semester/{academicPeriod}', [AdminAcademicPeriodController::class, 'update'])->name('academic-periods.update');
        Route::post('/semester/{academicPeriod}/activate', [AdminAcademicPeriodController::class, 'activate'])->name('academic-periods.activate');
        Route::delete('/semester/{academicPeriod}', [AdminAcademicPeriodController::class, 'destroy'])->name('academic-periods.destroy');

        // 3. Data Siswa (+ Aktivasi Akun & Perpanjang Semester)
        Route::get('/siswa', [AdminStudentController::class, 'index'])->name('students.index');
        Route::post('/siswa', [AdminStudentController::class, 'store'])->name('students.store');
        Route::put('/siswa/{student}', [AdminStudentController::class, 'update'])->name('students.update');
        Route::post('/siswa/{student}/akun', [AdminStudentController::class, 'createAccount'])->name('students.create-account');
        Route::post('/siswa/{student}/perpanjang', [AdminStudentController::class, 'renewSemester'])->name('students.renew-semester');
        Route::delete('/siswa/{student}', [AdminStudentController::class, 'destroy'])->name('students.destroy');

        // 3B. Verifikasi Pendaftaran Siswa Baru
        Route::get('/pendaftaran-siswa', [AdminStudentRegistrationController::class, 'index'])->name('student-registrations.index');
        Route::post('/pendaftaran-siswa/{registration}/terima', [AdminStudentRegistrationController::class, 'approve'])->name('student-registrations.approve');
        Route::post('/pendaftaran-siswa/{registration}/tolak', [AdminStudentRegistrationController::class, 'reject'])->name('student-registrations.reject');

        // 4. Data Tutor
        Route::get('/tutor', [AdminTutorController::class, 'index'])->name('tutors.index');
        Route::put('/tutor/{user}', [AdminTutorController::class, 'update'])->name('tutors.update');

        // 5. Data Kelas
        Route::get('/kelas', [AdminClassroomController::class, 'index'])->name('classrooms.index');
        Route::post('/kelas', [AdminClassroomController::class, 'store'])->name('classrooms.store');
        Route::put('/kelas/{classroom}', [AdminClassroomController::class, 'update'])->name('classrooms.update');
        Route::delete('/kelas/{classroom}', [AdminClassroomController::class, 'destroy'])->name('classrooms.destroy');

        // 6. Jadwal
        Route::get('/jadwal', [AdminScheduleController::class, 'index'])->name('schedules.index');
        Route::post('/jadwal', [AdminScheduleController::class, 'store'])->name('schedules.store');
        Route::delete('/jadwal/{schedule}', [AdminScheduleController::class, 'destroy'])->name('schedules.destroy');

        // 7. Absensi
        Route::get('/absensi', [AdminAttendanceController::class, 'index'])->name('attendances.index');

    // 8. Tagihan (+ Generate Bulanan Otomatis, Verifikasi Bukti Bayar & Log Kirim WA)
        Route::get('/tagihan', [AdminInvoiceController::class, 'index'])->name('invoices.index');
        Route::post('/tagihan', [AdminInvoiceController::class, 'store'])->name('invoices.store');
        Route::post('/tagihan/generate-bulanan', [AdminInvoiceController::class, 'generateMonthly'])->name('invoices.generate-monthly');
        Route::post('/tagihan/{invoice}/verifikasi-bayar', [AdminInvoiceController::class, 'verifyPayment'])->name('invoices.verify-payment');
        Route::post('/tagihan/{invoice}/tolak-bayar', [AdminInvoiceController::class, 'rejectPayment'])->name('invoices.reject-payment');
        Route::post('/tagihan/{invoice}/kirim-wa', [AdminInvoiceController::class, 'markWhatsappSent'])->name('invoices.mark-wa');
        Route::delete('/tagihan/{invoice}', [AdminInvoiceController::class, 'destroy'])->name('invoices.destroy');
        Route::get('/tagihan/{invoice}/kwitansi', [AdminInvoiceController::class, 'receipt'])->name('invoices.receipt');

        // 9. Pembayaran
        Route::get('/pembayaran', [AdminPaymentController::class, 'index'])->name('payments.index');
        Route::post('/pembayaran', [AdminPaymentController::class, 'store'])->name('payments.store');

        // 10. Laporan
        Route::get('/laporan', [AdminReportController::class, 'index'])->name('reports.index');
    });

    // ==========================================
    // 4. FITUR TUTOR (TENAGA PENGAJAR)
    // ==========================================
    Route::middleware('role:tutor')->prefix('tutor')->name('tutor.')->group(function () {
        // 1. Dashboard
        Route::get('/dashboard', [TutorDashboardController::class, 'index'])->name('dashboard');

        // 2. Jadwal Mengajar
        Route::get('/jadwal', [TutorScheduleController::class, 'index'])->name('schedules.index');

        // 3. Kelas Saya
        Route::get('/kelas-saya', [TutorClassroomController::class, 'index'])->name('classrooms.index');

        // 4. Bahan Ajar (Upload Dokumen & Video)
        Route::get('/bahan-ajar', [TutorMaterialController::class, 'index'])->name('materials.index');
        Route::post('/bahan-ajar', [TutorMaterialController::class, 'store'])->name('materials.store');
        Route::delete('/bahan-ajar/{material}', [TutorMaterialController::class, 'destroy'])->name('materials.destroy');

        // 5. Daftar Siswa
        Route::get('/siswa', [TutorStudentController::class, 'index'])->name('students.index');

        // 6. Absensi & Ringkasan Materi
        Route::get('/absensi', [TutorAttendanceController::class, 'index'])->name('attendances.index');
        Route::post('/absensi', [TutorAttendanceController::class, 'store'])->name('attendances.store');

        // 6B. Nilai Tryout & Evaluasi Siswa
        Route::get('/nilai', [TutorAssessmentController::class, 'index'])->name('assessments.index');
        Route::post('/nilai', [TutorAssessmentController::class, 'store'])->name('assessments.store');
        Route::delete('/nilai/{assessment}', [TutorAssessmentController::class, 'destroy'])->name('assessments.destroy');

        // 7. Pengumuman
        Route::get('/pengumuman', [TutorAnnouncementController::class, 'index'])->name('announcements.index');

        // 8. Profil Saya & Upload Foto
        Route::get('/profil', [TutorProfileController::class, 'index'])->name('profile.index');
        Route::put('/profil', [TutorProfileController::class, 'update'])->name('profile.update');
        Route::post('/profil/foto', [TutorProfileController::class, 'updateAvatar'])->name('profile.avatar');
        Route::put('/profil/password', [TutorProfileController::class, 'updatePassword'])->name('profile.password');
    });

    // ==========================================
    // 5. FITUR SISWA (PORTAL BELAJAR)
    // ==========================================
    Route::middleware('role:student')->prefix('siswa')->name('student.')->group(function () {
        // 1. Dashboard Siswa
        Route::get('/dashboard', [StudentDashboardController::class, 'index'])->name('dashboard');

        // 2. Kelas & Bahan Ajar (Modul Dokumen & Video)
        Route::get('/kelas', [StudentClassroomController::class, 'index'])->name('classrooms.index');

        // 3. Jadwal Belajar
        Route::get('/jadwal', [StudentScheduleController::class, 'index'])->name('schedules.index');

        // 4. Rekap Absensi & Jurnal Materi
        Route::get('/absensi', [StudentAttendanceController::class, 'index'])->name('attendances.index');

        // 4B. Nilai Tryout & Rapor Perkembangan
        Route::get('/nilai', [StudentAssessmentController::class, 'index'])->name('assessments.index');
        Route::get('/rapor', [StudentAssessmentController::class, 'report'])->name('assessments.report');

        // 5. Status Tagihan SPP, Upload Bukti & Cetak Kwitansi
        Route::get('/tagihan', [StudentInvoiceController::class, 'index'])->name('invoices.index');
        Route::post('/tagihan/{invoice}/upload-bukti', [StudentInvoiceController::class, 'uploadProof'])->name('invoices.upload-proof');
        Route::get('/tagihan/{invoice}/kwitansi', [StudentInvoiceController::class, 'receipt'])->name('invoices.receipt');

        // 6. Pengaturan Profil, Foto, Kartu Pelajar & Akun Siswa
        Route::get('/profil', [StudentProfileController::class, 'index'])->name('profile.index');
        Route::get('/kartu-pelajar', [StudentProfileController::class, 'idCard'])->name('profile.id-card');
        Route::put('/profil', [StudentProfileController::class, 'update'])->name('profile.update');
        Route::post('/profil/foto', [StudentProfileController::class, 'updateAvatar'])->name('profile.avatar');
        Route::put('/profil/password', [StudentProfileController::class, 'updatePassword'])->name('profile.password');
    });

});

// PENGATURAN AKUN
require __DIR__.'/settings.php';