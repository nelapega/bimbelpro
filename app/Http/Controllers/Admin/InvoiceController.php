<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Student;
use App\Services\WhatsAppService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class InvoiceController extends Controller
{
    public function index(Request $request): Response
    {
        $filter = $request->string('filter')->toString();

        $invoices = Invoice::with(['student.classroom:id,name'])
            ->when($filter === 'pending_verification', fn ($q) => $q->where('verification_status', 'pending'))
            ->when($filter === 'belum_lunas', fn ($q) => $q->where('status', 'belum_lunas'))
            ->when($filter === 'lunas', fn ($q) => $q->where('status', 'lunas'))
            ->orderByRaw("CASE WHEN verification_status = 'pending' THEN 0 ELSE 1 END")
            ->latest()
            ->get();

        $students = Student::with('classroom:id,name,monthly_fee')
            ->where('status', 'aktif')
            ->orderBy('name')
            ->get(['id', 'nis', 'name', 'classroom_id', 'parent_phone']);

        $pendingVerificationCount = Invoice::where('verification_status', 'pending')->count();

        return Inertia::render('admin/Invoices/Index', [
            'invoices' => $invoices,
            'students' => $students,
            'pendingVerificationCount' => $pendingVerificationCount,
            'filters' => ['filter' => $filter],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'student_id' => ['required', 'exists:students,id'],
            'title' => ['required', 'string', 'max:255'],
            'billing_month' => ['required', 'string', 'max:20'],
            'amount' => ['required', 'numeric', 'min:0'],
            'due_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $monthCode = str_replace('-', '', $validated['billing_month']);

        $invoice = Invoice::create([
            ...$validated,
            'invoice_number' => "INV-{$monthCode}-".str_pad((string) $validated['student_id'], 3, '0', STR_PAD_LEFT).'-'.rand(10, 99),
            'status' => 'belum_lunas',
            'verification_status' => 'none',
        ]);

        $invoice->loadMissing('student');
        $waSent = false;

        if ($invoice->student) {
            $nominal = number_format((float) $invoice->amount, 0, ',', '.');
            $waSent = WhatsAppService::send(
                $invoice->student->parent_phone,
                "Halo Bapak/Ibu *{$invoice->student->parent_name}*,\n"
                ."Semoga Bapak/Ibu dan ananda *{$invoice->student->name}* selalu dalam keadaan sehat ya. 😊\n\n"
                ."Izin menginformasikan rincian biaya SPP bulanan untuk kegiatan belajar ananda di *BimbelPro* pada periode ini:\n\n"
                ."• Nama Siswa : *{$invoice->student->name}*\n"
                ."• Keterangan : *{$invoice->title}*\n"
                ."• Periode : *{$invoice->billing_month}*\n"
                ."• No. Invoice : *{$invoice->invoice_number}*\n"
                ."• Total Biaya : *Rp {$nominal}*\n"
                ."• Jatuh Tempo : *{$invoice->due_date}*\n\n"
                ."Pembayaran dapat dikonfirmasi dengan mengunggah bukti transfer langsung di *Portal Siswa BimbelPro* (menu *Status Tagihan*).\n\n"
                ."Jika ada hal yang ingin ditanyakan terkait rincian di atas, silakan membalas pesan ini ya, Bapak/Ibu. Terima kasih banyak atas perhatian dan kerja samanya. 🙏\n\n"
                ."Salam hangat,\n"
                .'*Tim Admin BimbelPro*'
            );
        }

        if ($waSent && Schema::hasColumn('invoices', 'whatsapp_sent_at')) {
            $invoice->update(['whatsapp_sent_at' => now()]);
        }

        $waStatusText = $waSent
            ? 'Notifikasi WhatsApp terkirim ke orang tua.'
            : 'Namun notifikasi WhatsApp belum terkirim.';

        return back()->with('status', "Tagihan {$invoice->invoice_number} berhasil dibuat. {$waStatusText}");
    }

    public function generateMonthly(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'billing_month' => ['required', 'date_format:Y-m'],
            'due_date' => ['required', 'date'],
        ]);

        $billingMonth = $validated['billing_month'];
        $monthCode = str_replace('-', '', $billingMonth);
        $monthLabel = Carbon::createFromFormat('Y-m', $billingMonth)->locale('id')->translatedFormat('F Y');

        $students = Student::with('classroom:id,name,monthly_fee')
            ->where('status', 'aktif')
            ->whereNotNull('classroom_id')
            ->get();

        $createdCount = 0;

        foreach ($students as $student) {
            $fee = (float) ($student->classroom?->monthly_fee ?? 0);
            if ($fee <= 0) {
                continue;
            }

            $exists = Invoice::where('student_id', $student->id)
                ->where('billing_month', $billingMonth)
                ->exists();

            if (! $exists) {
                Invoice::create([
                    'student_id' => $student->id,
                    'invoice_number' => "INV-{$monthCode}-".str_pad((string) $student->id, 3, '0', STR_PAD_LEFT).'-'.rand(10, 99),
                    'title' => "SPP Bulanan {$monthLabel}",
                    'billing_month' => $billingMonth,
                    'amount' => $fee,
                    'due_date' => $validated['due_date'],
                    'status' => 'belum_lunas',
                    'verification_status' => 'none',
                ]);
                $createdCount++;
            }
        }

        return back()->with('status', "Berhasil menerbitkan {$createdCount} tagihan SPP untuk periode {$monthLabel}.");
    }

    public function verifyPayment(Request $request, Invoice $invoice): RedirectResponse
    {
        if ($invoice->status === 'lunas') {
            return back()->withErrors(['status' => 'Tagihan ini sudah lunas.']);
        }

        DB::transaction(function () use ($request, $invoice) {
            $invoice->update([
                'status' => 'lunas',
                'verification_status' => 'approved',
                'rejection_reason' => null,
            ]);

            if (class_exists(Payment::class) && Schema::hasTable('payments')) {
                $paymentData = [
                    'invoice_id' => $invoice->id,
                    'amount' => $invoice->amount,
                ];

                if (Schema::hasColumn('payments', 'student_id')) {
                    $paymentData['student_id'] = $invoice->student_id;
                }
                if (Schema::hasColumn('payments', 'payment_number')) {
                    $paymentData['payment_number'] = 'PAY-'.now()->format('Ymd').'-'.str_pad((string) $invoice->id, 4, '0', STR_PAD_LEFT);
                }
                if (Schema::hasColumn('payments', 'payment_date')) {
                    $paymentData['payment_date'] = now()->toDateString();
                }
                if (Schema::hasColumn('payments', 'paid_at')) {
                    $paymentData['paid_at'] = now();
                }
                if (Schema::hasColumn('payments', 'method')) {
                    $paymentData['method'] = $invoice->payment_method ?? 'Transfer Bank';
                }
                if (Schema::hasColumn('payments', 'payment_method')) {
                    $paymentData['payment_method'] = $invoice->payment_method ?? 'Transfer Bank';
                }
                if (Schema::hasColumn('payments', 'proof_path')) {
                    $paymentData['proof_path'] = $invoice->payment_proof;
                }
                if (Schema::hasColumn('payments', 'notes')) {
                    $paymentData['notes'] = 'Verifikasi transfer siswa'.($invoice->payment_sender ? " (Pengirim: {$invoice->payment_sender})" : '');
                }
                if (Schema::hasColumn('payments', 'verified_by')) {
                    $paymentData['verified_by'] = $request->user()->id;
                }
                if (Schema::hasColumn('payments', 'recorded_by')) {
                    $paymentData['recorded_by'] = $request->user()->id;
                }

                Payment::create($paymentData);
            }
        });

        $invoice->loadMissing('student');
        $waSent = false;

        if ($invoice->student) {
            $nominal = number_format((float) $invoice->amount, 0, ',', '.');
            $waSent = WhatsAppService::send(
                $invoice->student->parent_phone,
                "Halo Bapak/Ibu *{$invoice->student->parent_name}*,\n"
                ."Terima kasih banyak! Pembayaran SPP ananda *{$invoice->student->name}* di *BimbelPro* telah kami terima dan berhasil diverifikasi ✅\n\n"
                ."Berikut rincian pembayarannya:\n\n"
                ."• Nama Siswa : *{$invoice->student->name}*\n"
                ."• No. Invoice : *{$invoice->invoice_number}*\n"
                ."• Periode : *{$invoice->billing_month}*\n"
                ."• Nominal Diterima : *Rp {$nominal}*\n"
                ."• Status : *LUNAS*\n\n"
                ."Kwitansi resmi berstempel lunas sudah tersedia dan dapat diunduh maupun dicetak kapan saja melalui menu *Status Tagihan* di Portal Siswa BimbelPro.\n\n"
                ."Terima kasih atas kepercayaan dan kerja samanya ya, Bapak/Ibu. 🙏\n\n"
                ."Salam hangat,\n"
                .'*Tim Admin BimbelPro*'
            );
        }

        $waStatusText = $waSent
            ? 'Konfirmasi WhatsApp terkirim ke orang tua.'
            : 'Namun konfirmasi WhatsApp belum terkirim.';

        return back()->with('status', "Pembayaran tagihan {$invoice->invoice_number} berhasil diverifikasi & ditandai Lunas! {$waStatusText}");
    }

    public function rejectPayment(Request $request, Invoice $invoice): RedirectResponse
    {
        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:500'],
        ]);

        $invoice->update([
            'status' => 'belum_lunas',
            'verification_status' => 'rejected',
            'rejection_reason' => $validated['rejection_reason'],
        ]);

        return back()->with('status', "Bukti pembayaran {$invoice->invoice_number} ditolak. Siswa dapat mengunggah ulang bukti yang valid.");
    }

    public function markWhatsappSent(Invoice $invoice): RedirectResponse
    {
        $invoice->loadMissing('student');
        $waSent = false;

        if ($invoice->student) {
            $nominal = number_format((float) $invoice->amount, 0, ',', '.');
            $waSent = WhatsAppService::send(
                $invoice->student->parent_phone,
                "Halo Bapak/Ibu *{$invoice->student->parent_name}*,\n"
                ."Semoga Bapak/Ibu dan ananda *{$invoice->student->name}* selalu dalam keadaan sehat ya. 😊\n\n"
                ."Izin menginformasikan rincian biaya SPP bulanan untuk kegiatan belajar ananda di *BimbelPro* pada periode ini:\n\n"
                ."• Nama Siswa : *{$invoice->student->name}*\n"
                ."• Keterangan : *{$invoice->title}*\n"
                ."• Periode : *{$invoice->billing_month}*\n"
                ."• No. Invoice : *{$invoice->invoice_number}*\n"
                ."• Total Biaya : *Rp {$nominal}*\n"
                ."• Jatuh Tempo : *{$invoice->due_date}*\n\n"
                ."Pembayaran dapat dikonfirmasi dengan mengunggah bukti transfer langsung di *Portal Siswa BimbelPro* (menu *Status Tagihan*).\n\n"
                ."Jika ada hal yang ingin ditanyakan terkait rincian di atas, silakan membalas pesan ini ya, Bapak/Ibu. Terima kasih banyak atas perhatian dan kerja samanya. 🙏\n\n"
                ."Salam hangat,\n"
                .'*Tim Admin BimbelPro*'
            );
        }

        if ($waSent && Schema::hasColumn('invoices', 'whatsapp_sent_at')) {
            $invoice->update(['whatsapp_sent_at' => now()]);
        }

        $statusMsg = $waSent
            ? "Pengingat WhatsApp untuk {$invoice->invoice_number} berhasil dikirim ke orang tua."
            : "Pengingat WhatsApp untuk {$invoice->invoice_number} belum terkirim (cek token Fonnte / nomor HP).";

        return back()->with('status', $statusMsg);
    }

    public function destroy(Invoice $invoice): RedirectResponse
    {
        if ($invoice->payment_proof && Storage::disk('public')->exists($invoice->payment_proof)) {
            Storage::disk('public')->delete($invoice->payment_proof);
        }

        $invoice->delete();

        return back()->with('status', 'Tagihan berhasil dihapus.');
    }

    public function receipt(Invoice $invoice): Response
    {
        if ($invoice->status !== 'lunas') {
            abort(403, 'Kwitansi hanya tersedia untuk tagihan yang sudah lunas.');
        }

        $invoice->load('student.classroom:id,name,subject');

        return Inertia::render('Student/Invoices/Receipt', [
            'invoice' => $invoice,
            'backUrl' => '/admin/tagihan',
        ]);
    }
}
