<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class StudentInvoiceController extends Controller
{
    public function index(Request $request): Response
    {
        $student = $request->user()->student()->with('classroom:id,name,subject')->first();

        $invoices = $student
            ? $student->invoices()->orderByDesc('billing_month')->orderByDesc('id')->get()
            : collect();

        $summary = [
            'unpaidAmount' => $invoices->where('status', 'belum_lunas')->sum('amount'),
            'unpaidCount' => $invoices->where('status', 'belum_lunas')->count(),
            'pendingVerificationCount' => $invoices->where('verification_status', 'pending')->count(),
            'paidAmount' => $invoices->where('status', 'lunas')->sum('amount'),
        ];

        return Inertia::render('Student/Invoices/Index', [
            'student' => $student,
            'invoices' => $invoices,
            'summary' => $summary,
        ]);
    }

    public function uploadProof(Request $request, Invoice $invoice): RedirectResponse
    {
        $student = $request->user()->student;

        if (! $student || $invoice->student_id !== $student->id) {
            abort(403, 'Tagihan ini bukan milik akun Anda.');
        }

        if ($invoice->status === 'lunas') {
            return back()->withErrors(['payment_proof' => 'Tagihan ini sudah berstatus lunas.']);
        }

        $validated = $request->validate([
            'payment_method' => ['required', 'string', 'max:100'],
            'payment_sender' => ['required', 'string', 'max:255'],
            'payment_proof' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ], [
            'payment_proof.required' => 'Silakan pilih foto atau tangkapan layar bukti transfer.',
            'payment_proof.image' => 'File bukti pembayaran harus berupa gambar (JPG, PNG, atau WEBP).',
            'payment_proof.max' => 'Ukuran file bukti pembayaran maksimal 3 MB.',
        ]);

        if ($invoice->payment_proof && Storage::disk('public')->exists($invoice->payment_proof)) {
            Storage::disk('public')->delete($invoice->payment_proof);
        }

        $path = $request->file('payment_proof')->store('payment-proofs', 'public');

        $invoice->update([
            'payment_proof' => $path,
            'payment_method' => $validated['payment_method'],
            'payment_sender' => $validated['payment_sender'],
            'payment_submitted_at' => now(),
            'verification_status' => 'pending',
            'rejection_reason' => null,
        ]);

        return back()->with('status', 'Bukti transfer berhasil dikirim! Admin akan segera memverifikasi pembayaran Anda.');
    }

    public function receipt(Request $request, Invoice $invoice): Response
    {
        $student = $request->user()->student;

        if (! $student || $invoice->student_id !== $student->id) {
            abort(403, 'Tagihan ini bukan milik akun Anda.');
        }

        if ($invoice->status !== 'lunas') {
            abort(403, 'Kwitansi hanya tersedia untuk tagihan yang sudah lunas.');
        }

        $invoice->load('student.classroom:id,name,subject');

        return Inertia::render('Student/Invoices/Receipt', [
            'invoice' => $invoice,
            'backUrl' => '/siswa/tagihan',
        ]);
    }
}