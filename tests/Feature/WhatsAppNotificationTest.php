<?php

use App\Models\Classroom;
use App\Models\Invoice;
use App\Models\Student;
use App\Models\StudentRegistration;
use App\Models\TutorApplication;
use App\Models\User;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config()->set('services.fonnte.token', 'test-fonnte-token');
    config()->set('services.fonnte.admin_phone', '6281234567890');
});

test('approving student registration sends whatsapp notification to parent phone', function () {
    Http::fake([
        'https://api.fonnte.com/send' => Http::response(['status' => true], 200),
    ]);

    $admin = User::factory()->create(['role' => 'admin']);
    $classroom = Classroom::create([
        'name' => '10 SMA - Kimia',
        'subject' => 'Kimia',
        'grade_level' => 'SMA',
        'capacity' => 20,
        'monthly_fee' => 550000,
        'status' => 'aktif',
    ]);

    $registration = StudentRegistration::create([
        'registration_number' => 'REG-2026-001',
        'classroom_id' => $classroom->id,
        'name' => 'Budi Santoso',
        'email' => 'budi.santoso@example.com',
        'phone' => '08111111111',
        'grade_level' => 'SMA',
        'parent_name' => 'Pak Santoso',
        'parent_phone' => '081234567890',
        'status' => 'pending',
    ]);

    $response = $this->actingAs($admin)
        ->post("/admin/pendaftaran-siswa/{$registration->id}/terima");

    $response->assertRedirect();
    $response->assertSessionHas('status', fn (string $msg) => str_contains($msg, 'Notifikasi WhatsApp terkirim'));

    Http::assertSent(function ($request) {
        return $request->url() === 'https://api.fonnte.com/send'
            && $request->hasHeader('Authorization', 'test-fonnte-token')
            && $request['target'] === '6281234567890'
            && str_contains($request['message'], 'siswa123')
            && str_contains($request['message'], '550.000');
    });
});

test('creating and verifying invoice sends whatsapp notifications to parent', function () {
    Http::fake([
        'https://api.fonnte.com/send' => Http::response(['status' => true], 200),
    ]);

    $admin = User::factory()->create(['role' => 'admin']);
    $student = Student::create([
        'nis' => 'BP-2026-001',
        'name' => 'Siti Aminah',
        'email' => 'siti@example.com',
        'grade_level' => 'SMP',
        'parent_name' => 'Ibu Aminah',
        'parent_phone' => '+6289876543210',
        'status' => 'aktif',
    ]);

    $createResponse = $this->actingAs($admin)->post('/admin/tagihan', [
        'student_id' => $student->id,
        'title' => 'SPP Desember 2026',
        'billing_month' => '2026-12',
        'amount' => 450000,
        'due_date' => '2026-12-20',
    ]);

    $createResponse->assertRedirect();
    $createResponse->assertSessionHas('status', fn (string $msg) => str_contains($msg, 'Notifikasi WhatsApp terkirim'));

    $invoice = Invoice::firstOrFail();

    $verifyResponse = $this->actingAs($admin)
        ->post("/admin/tagihan/{$invoice->id}/verifikasi-bayar");

    $verifyResponse->assertRedirect();
    $verifyResponse->assertSessionHas('status', fn (string $msg) => str_contains($msg, 'Konfirmasi WhatsApp terkirim'));

    Http::assertSentCount(2);
    Http::assertSent(function ($request) use ($invoice) {
        return $request['target'] === '6289876543210'
            && str_contains($request['message'], $invoice->invoice_number)
            && str_contains($request['message'], 'LUNAS');
    });
});

test('approving tutor application sends whatsapp notification and handles failure gracefully', function () {
    Http::fake([
        'https://api.fonnte.com/send' => Http::response(['status' => false, 'reason' => 'invalid token'], 200),
    ]);

    $admin = User::factory()->create(['role' => 'admin']);
    $application = TutorApplication::create([
        'name' => 'Rina Kusuma, S.Pd.',
        'email' => 'rina.kusuma@example.com',
        'phone' => '085678901234',
        'education' => 'S1 Pendidikan Matematika',
        'subject_specialization' => 'Matematika SMA',
        'experience_years' => '3 tahun',
        'motivation' => 'Ingin membantu siswa memahami matematika dengan menyenangkan.',
        'status' => 'menunggu',
    ]);

    $response = $this->actingAs($admin)
        ->post("/admin/pendaftaran-tutor/{$application->id}/status", [
            'status' => 'diterima',
            'custom_password' => 'tutor123',
        ]);

    $response->assertRedirect();
    $response->assertSessionHas('status', fn (string $msg) => str_contains($msg, 'belum terkirim'));

    expect($application->fresh()->status)->toBe('diterima');
    expect(User::where('email', 'rina.kusuma@example.com')->exists())->toBeTrue();

    Http::assertSent(function ($request) {
        return $request['target'] === '6285678901234'
            && str_contains($request['message'], 'rina.kusuma@example.com')
            && str_contains($request['message'], 'tutor123');
    });
});
