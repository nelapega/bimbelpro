<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StudentInvoiceController extends Controller
{
    public function index(Request $request): Response
    {
        $student = $request->user()->student()->with('classroom:id,name,monthly_fee')->first();

        $invoices = $student
            ? Invoice::with('payments')
                ->withSum('payments', 'amount')
                ->where('student_id', $student->id)
                ->latest()
                ->get()
            : [];

        return Inertia::render('Student/Invoices/Index', [
            'student' => $student,
            'invoices' => $invoices,
        ]);
    }
}