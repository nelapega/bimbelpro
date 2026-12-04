<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class PaymentController extends Controller
{
    public function index(): Response
    {
        $payments = Payment::with([
            'student:id,nis,name',
            'invoice:id,invoice_number,title,amount,status',
        ])
            ->latest('payment_date')
            ->latest()
            ->get();

        $unpaidInvoices = Invoice::with('student:id,nis,name')
            ->where('status', '!=', 'lunas')
            ->orderBy('due_date')
            ->get();

        return Inertia::render('Admin/Payments/Index', [
            'payments' => $payments,
            'unpaidInvoices' => $unpaidInvoices,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'invoice_id' => ['required', 'exists:invoices,id'],
            'student_id' => ['required', 'exists:students,id'],
            'amount' => ['required', 'numeric', 'min:1000'],
            'payment_date' => ['required', 'date'],
            'payment_method' => ['required', 'string', 'max:50'],
            'notes' => ['nullable', 'string'],
        ]);

        DB::transaction(function () use ($request, $validated) {
            $invoice = Invoice::findOrFail($request->integer('invoice_id'));
            $payNumber = 'PAY-'.now()->format('Ym').'-'.str_pad((string) (Payment::count() + 1), 3, '0', STR_PAD_LEFT).'-'.rand(10, 99);

            Payment::create([
                'payment_number' => $payNumber,
                'invoice_id' => $invoice->id,
                'student_id' => $invoice->student_id,
                'amount' => $validated['amount'],
                'payment_date' => $validated['payment_date'],
                'payment_method' => $validated['payment_method'],
                'status' => 'berhasil',
                'notes' => $validated['notes'] ?? null,
            ]);

            $totalPaid = (float) $invoice->payments()->sum('amount');
            if ($totalPaid >= (float) $invoice->amount) {
                $invoice->update(['status' => 'lunas']);
            }
        });

        return back()->with('status', 'Pembayaran berhasil dicatat dan status tagihan diperbarui.');
    }
}
