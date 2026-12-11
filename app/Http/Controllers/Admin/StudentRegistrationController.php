<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicPeriod;
use App\Models\Invoice;
use App\Models\Student;
use App\Models\StudentRegistration;
use App\Models\User;
use App\Services\WhatsAppService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;

class StudentRegistrationController extends Controller
{
    public function index(Request $request): Response
    {
        $status = $request->string('status')->toString();

        $registrations = StudentRegistration::with([
            'classroom:id,name,subject,level,monthly_fee',
            'student:id,nis,name',
        ])
            ->when($status, fn ($q) => $q->where('status', $status))
            ->latest()
            ->get();

        $pendingCount = StudentRegistration::where('status', 'pending')->count();

        return Inertia::render('admin/StudentRegistrations/Index', [
            'registrations' => $registrations,
            'pendingCount' => $pendingCount,
            'filters' => ['status' => $status],
        ]);
    }

    public function approve(Request $request, StudentRegistration $registration): RedirectResponse
    {
        if ($registration->status !== 'pending') {
            return back()->withErrors(['status' => 'Pendaftaran ini sudah diproses sebelumnya.']);
        }

        $validated = $request->validate([
            'admin_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $createdStudent = null;
        $createdInvoice = null;

        DB::transaction(function () use ($registration, $validated, &$createdStudent, &$createdInvoice) {
            $activePeriod = AcademicPeriod::where('is_active', true)->first();

            // 1. Buat akun login siswa (password default: siswa123)
            $user = User::firstOrCreate(
                ['email' => $registration->email],
                [
                    'name' => $registration->name,
                    'password' => Hash::make('siswa123'),
                    'role' => 'student',
                    'email_verified_at' => now(),
                ]
            );

            // 2. Terbitkan NIS otomatis
            $nis = 'BP-'.now()->format('Y').'-'.str_pad((string) (Student::count() + 1), 3, '0', STR_PAD_LEFT);

            // 3. Simpan ke tabel students
            $student = Student::create([
                'user_id' => $user->id,
                'classroom_id' => $registration->classroom_id,
                'academic_period_id' => $activePeriod?->id,
                'nis' => $nis,
                'name' => $registration->name,
                'email' => $registration->email,
                'phone' => $registration->phone,
                'grade_level' => $registration->grade_level,
                'school_origin' => $registration->school_origin,
                'parent_name' => $registration->parent_name,
                'parent_phone' => $registration->parent_phone,
                'address' => $registration->address,
                'status' => 'aktif',
                'joined_at' => now(),
            ]);

            // 4. Buat tagihan SPP bulan pertama otomatis jika kelas memiliki tarif
            $classroom = $registration->classroom;
            if ($classroom && (float) $classroom->monthly_fee > 0) {
                $monthCode = now()->format('Ym');
                $monthLabel = now()->locale('id')->translatedFormat('F Y');

                $createdInvoice = Invoice::create([
                    'student_id' => $student->id,
                    'invoice_number' => "INV-{$monthCode}-".str_pad((string) $student->id, 3, '0', STR_PAD_LEFT).'-'.rand(10, 99),
                    'title' => "Biaya Pendaftaran & SPP {$monthLabel}",
                    'billing_month' => now()->format('Y-m'),
                    'amount' => $classroom->monthly_fee,
                    'due_date' => now()->addDays(7)->toDateString(),
                    'status' => 'belum_lunas',
                    'notes' => "Tagihan awal Kelas {$classroom->name}",
                ]);
            }

            // 5. Perbarui status pendaftaran
            $registration->update([
                'status' => 'diterima',
                'admin_notes' => $validated['admin_notes'] ?? 'Pendaftaran disetujui. Akun portal siswa telah aktif.',
                'student_id' => $student->id,
            ]);

            $createdStudent = $student;
        });

        $nominalSpp = $createdInvoice ? number_format((float) $createdInvoice->amount, 0, ',', '.') : '-';
        $noInvoice = $createdInvoice->invoice_number ?? '-';

        $waMessage = "Halo Bapak/Ibu *{$createdStudent->parent_name}*,\n"
            ."Semoga Bapak/Ibu dan keluarga selalu dalam keadaan sehat ya. 😊\n\n"
            ."Kabar gembira! Pendaftaran ananda *{$createdStudent->name}* di *BimbelPro* telah kami verifikasi dan resmi *AKTIF* ✅\n\n"
            ."Berikut detail akun Portal Belajar untuk ananda:\n\n"
            ."• Nama Siswa : *{$createdStudent->name}*\n"
            ."• Nomor Induk (NIS) : *{$createdStudent->nis}*\n"
            ."• Email Login : *{$createdStudent->email}*\n"
            ."• Password Default : *siswa123*\n"
            ."• Tagihan SPP Awal : *Rp {$nominalSpp}* (*{$noInvoice}*)\n\n"
            ."Silakan login melalui website *BimbelPro* untuk melihat jadwal kelas, mengakses materi belajar, serta mengonfirmasi pembayaran SPP awal. Demi keamanan, jangan lupa ganti password setelah berhasil masuk ya.\n\n"
            ."Terima kasih banyak telah mempercayakan pendampingan belajar ananda bersama kami. 🙏\n\n"
            ."Salam hangat,\n"
            .'*Tim Admin BimbelPro*';

        $waSent = WhatsAppService::send($createdStudent->parent_phone, $waMessage);
        $waStatusText = $waSent
            ? 'Notifikasi WhatsApp terkirim ke orang tua/wali.'
            : 'Namun notifikasi WhatsApp belum terkirim (cek token Fonnte / nomor HP).';

        return back()->with(
            'status',
            "Siswa {$createdStudent->name} resmi diterima! NIS: {$createdStudent->nis}, akun login aktif (password: siswa123), dan tagihan awal telah dibuat. {$waStatusText}"
        );
    }

    public function reject(Request $request, StudentRegistration $registration): RedirectResponse
    {
        $validated = $request->validate([
            'admin_notes' => ['required', 'string', 'max:500'],
        ]);

        $registration->update([
            'status' => 'ditolak',
            'admin_notes' => $validated['admin_notes'],
        ]);

        return back()->with('status', "Pendaftaran atas nama {$registration->name} telah ditolak.");
    }
}
