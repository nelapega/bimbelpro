<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class AcademicPeriodController extends Controller
{
    public function index(): Response
    {
        $periods = AcademicPeriod::withCount(['classrooms', 'students'])
            ->orderByDesc('is_active')
            ->orderByDesc('start_date')
            ->get();

        return Inertia::render('Admin/AcademicPeriods/Index', [
            'periods' => $periods,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'is_active' => ['boolean'],
        ]);

        DB::transaction(function () use ($validated) {
            if (! empty($validated['is_active'])) {
                AcademicPeriod::query()->update(['is_active' => false]);
            }

            AcademicPeriod::create([
                'name' => $validated['name'],
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'],
                'is_active' => $validated['is_active'] ?? false,
            ]);
        });

        return back()->with('status', 'Periode semester berhasil ditambahkan.');
    }

    public function update(Request $request, AcademicPeriod $academicPeriod): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'is_active' => ['boolean'],
        ]);

        DB::transaction(function () use ($validated, $academicPeriod) {
            if (! empty($validated['is_active'])) {
                AcademicPeriod::where('id', '!=', $academicPeriod->id)->update(['is_active' => false]);
            }

            $academicPeriod->update([
                'name' => $validated['name'],
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'],
                'is_active' => $validated['is_active'] ?? false,
            ]);
        });

        return back()->with('status', 'Periode semester berhasil diperbarui.');
    }

    public function activate(AcademicPeriod $academicPeriod): RedirectResponse
    {
        DB::transaction(function () use ($academicPeriod) {
            AcademicPeriod::query()->update(['is_active' => false]);
            $academicPeriod->update(['is_active' => true]);
        });

        return back()->with('status', "Periode {$academicPeriod->name} ditetapkan sebagai semester aktif.");
    }

    public function destroy(AcademicPeriod $academicPeriod): RedirectResponse
    {
        if ($academicPeriod->is_active) {
            return back()->withErrors(['delete' => 'Semester yang sedang aktif tidak dapat dihapus.']);
        }

        $academicPeriod->delete();

        return back()->with('status', 'Periode semester berhasil dihapus.');
    }
}
