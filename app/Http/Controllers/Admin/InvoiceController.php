<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class InvoiceController extends Controller
{
    public function index(Request $request): Response
    {
        $status = $request->string('status')->toString();
        $month = $request->string('month')->toString();

        $invoices = Invoice::with([
            'student:id,nis,name,parent_name,parent_phone,classroom_id',
            'student.classroom:id,name,level',
        ])
            ->withSum('payments', 'amount')
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($month, fn ($q) => $q->where('billing_month', $month))
            ->latest()
            ->get();

        $students = Student::with('classroom:id,name,monthly_fee')
            ->where('status', 'aktif')
            ->orderBy('name')
            ->get(['id', 'nis', 'name', 'classroom_id']);

        $summary = [
            'totalUnpaid' => (float) Invoice::whereIn('status', ['belum_lunas', 'terlambat'])->sum('amount'),
            'totalPaid' => (float) Invoice::where('status', 'lunas')->sum('amount'),
            'unpaidCount' => Invoice::whereIn('status', ['belum_lunas', 'terlambat'])->count(),
        ];

        return Inertia::render('Admin/Invoices/Index', [
            'invoices' => $invoices,
            'students' => $students,
            'summary' => $summary,
            'filters' => [
                'status' => $status,
                'month' => $month,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'student_id' => ['required', 'exists:students,id'],
            'title' => ['required', 'string', 'max:255'],
            'billing_month' => ['nullable', 'string', 'max:20'],
            'amount' => ['required', 'numeric', 'min:1000'],
            'due_date' => ['required', 'date'],
            'notes' => ['nullable', 'string'],
        ]);

        $prefix = $validated['billing_month']
            ? str_replace('-', '', $validated['billing_month'])
            : now()->format('Ym');

        $sequence = str_pad((string) (Invoice::count() + 1), 3, '0', STR_PAD_LEFT);

        Invoice::create([
            'student_id' => $validated['student_id'],
            'invoice_number' => "INV-{$prefix}-{$sequence}-".rand(10, 99),
            'title' => $validated['title'],
            'billing_month' => $validated['billing_month'] ?: now()->format('Y-m'),
            'amount' => $validated['amount'],
            'due_date' => $validated['due_date'],
            'status' => 'belum_lunas',
            'notes' => $validated['notes'] ?? null,
        ]);

        return back()->with('status', 'Tagihan manual berhasil dibuat.');
    }

    public function generateMonthly(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'billing_month' => ['required', 'date_format:Y-m'],
            'due_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $monthCarbon = Carbon::createFromFormat('!Y-m', $validated['billing_month']);
        if (! $monthCarbon instanceof Carbon) {
            abort(422, 'Format bulan tagihan tidak valid.');
        }
        $monthCarbon->setLocale('id');
        $monthLabel = $monthCarbon->translatedFormat('F Y');
        $prefix = str_replace('-', '', $validated['billing_month']);

        $activeStudents = Student::with('classroom')
            ->where('status', 'aktif')
            ->whereNotNull('classroom_id')
            ->get();

        $createdCount = 0;
        $skippedCount = 0;

        DB::transaction(function () use ($activeStudents, $validated, $monthLabel, $prefix, &$createdCount, &$skippedCount) {
            foreach ($activeStudents as $student) {
                $classroom = $student->classroom;
                $fee = $classroom !== null ? (float) $classroom->monthly_fee : 0.0;

                if ($classroom === null || $fee <= 0) {
                    $skippedCount++;

                    continue;
                }

                $alreadyExists = Invoice::where('student_id', $student->id)
                    ->where('billing_month', $validated['billing_month'])
                    ->exists();

                if ($alreadyExists) {
                    $skippedCount++;

                    continue;
                }

                $invNumber = "INV-{$prefix}-".str_pad((string) $student->id, 3, '0', STR_PAD_LEFT);

                Invoice::create([
                    'student_id' => $student->id,
                    'invoice_number' => $invNumber,
                    'title' => "Biaya Bimbingan Belajar {$monthLabel}",
                    'billing_month' => $validated['billing_month'],
                    'amount' => $fee,
                    'due_date' => $validated['due_date'],
                    'status' => 'belum_lunas',
                    'notes' => $validated['notes'] ?: "Tagihan SPP Kelas {$classroom->name}",
                ]);

                $createdCount++;
            }
        });

        return back()->with(
            'status',
            "Generate selesai: {$createdCount} tagihan {$monthLabel} dibuat ({$skippedCount} siswa dilewati)."
        );
    }

    public function markWhatsappSent(Invoice $invoice): RedirectResponse
    {
        $invoice->update([
            'wa_sent_at' => now(),
        ]);

        return back()->with('status', "Status pengiriman WhatsApp untuk {$invoice->invoice_number} diperbarui.");
    }

    public function destroy(Invoice $invoice): RedirectResponse
    {
        if ($invoice->payments()->exists()) {
            return back()->withErrors(['delete' => 'Tagihan yang sudah memiliki riwayat pembayaran tidak dapat dihapus.']);
        }

        $invoice->delete();

        return back()->with('status', 'Tagihan berhasil dihapus.');
    }
}
