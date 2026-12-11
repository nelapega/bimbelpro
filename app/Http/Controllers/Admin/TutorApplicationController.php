<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TutorApplication;
use App\Models\User;
use App\Services\WhatsAppService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;

class TutorApplicationController extends Controller
{
    public function index(Request $request): Response
    {
        $status = $request->query('status');

        $applications = TutorApplication::query()
            ->when($status, fn ($q) => $q->where('status', $status))
            ->latest()
            ->get();

        return Inertia::render('Admin/TutorApplications/Index', [
            'applications' => $applications,
            'currentFilter' => $status ?? 'all',
            'counts' => [
                'all' => TutorApplication::count(),
                'menunggu' => TutorApplication::where('status', 'menunggu')->count(),
                'sedang_ditinjau' => TutorApplication::where('status', 'sedang_ditinjau')->count(),
                'diterima' => TutorApplication::where('status', 'diterima')->count(),
                'ditolak' => TutorApplication::where('status', 'ditolak')->count(),
            ],
        ]);
    }

    public function updateStatus(Request $request, TutorApplication $application): RedirectResponse
    {
        $validated = $request->validate([
            'status' => 'required|in:menunggu,sedang_ditinjau,diterima,ditolak',
            'admin_notes' => 'nullable|string',
            'custom_password' => 'nullable|string|min:6',
        ]);

        $newStatus = $validated['status'];
        $createdAccountMessage = '';
        $assignedPassword = $validated['custom_password'] ?: 'tutor123';
        $justApproved = $newStatus === 'diterima' && $application->status !== 'diterima';

        // JIKA DITERIMA: Otomatis buat / aktifkan akun User dengan role 'tutor'
        if ($newStatus === 'diterima' && ! $application->user_id) {
            $existingUser = User::where('email', $application->email)->first();

            if (! $existingUser) {
                $password = $assignedPassword;
                $newUser = User::create([
                    'name' => $application->name,
                    'email' => $application->email,
                    'password' => Hash::make($password),
                    'role' => 'tutor',
                    'email_verified_at' => now(),
                ]);

                $application->user()->associate($newUser);
                $createdAccountMessage = " Akun login tutor telah dibuat (Password awal: {$password}).";
            } else {
                $existingUser->update([
                    'role' => 'tutor',
                    'email_verified_at' => $existingUser->email_verified_at ?? now(),
                ]);
                $application->user()->associate($existingUser);
                $createdAccountMessage = ' Akun pengguna yang sudah ada diubah menjadi role Tutor.';
            }
        }

        $application->update([
            'status' => $newStatus,
            'admin_notes' => $validated['admin_notes'] ?? $application->admin_notes,
            'reviewed_at' => now(),
        ]);

        $waStatusText = '';

        if ($justApproved) {
            $waMessage = "Halo Kak *{$application->name}*,\n"
                ."Semoga selalu dalam keadaan sehat dan penuh semangat ya. 😊\n\n"
                ."Selamat! Pengajuan pendaftaran Kakak sebagai *Tenaga Pengajar (Tutor) BimbelPro* telah ditinjau dan dinyatakan *DITERIMA* ✅\n\n"
                ."Berikut detail akun Portal Mengajar yang sudah aktif untuk Kakak:\n\n"
                ."• Nama Pengajar : *{$application->name}*\n"
                ."• Email Login : *{$application->email}*\n"
                ."• Password Default : *{$assignedPassword}*\n\n"
                ."Silakan login ke *Portal Tutor BimbelPro* untuk melengkapi foto profil, mengecek pembagian kelas, serta melihat jadwal mengajar. Jangan lupa segera ganti password setelah login pertama kali ya, Kak.\n\n"
                ."Selamat bergabung dan mari berkolaborasi membimbing siswa meraih prestasi terbaik! 🙌\n\n"
                ."Salam hangat,\n"
                .'*Tim Akademik BimbelPro*';

            $waSent = WhatsAppService::send($application->phone, $waMessage);
            $waStatusText = $waSent
                ? ' Notifikasi WhatsApp terkirim ke calon tutor.'
                : ' Namun notifikasi WhatsApp belum terkirim.';
        }

        return back()->with('status', "Status pendaftaran calon tutor berhasil diperbarui menjadi {$newStatus}.{$createdAccountMessage}{$waStatusText}");
    }
}
