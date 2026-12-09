<?php

namespace App\Http\Controllers\Tutor;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TutorProfileController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user()->load('tutorApplication');

        return Inertia::render('tutor/Profile/Index', [
            'user' => $user,
            'application' => $user->tutorApplication,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
        ]);

        $user->update($validated);

        return back()->with('status', 'Profil Tutor berhasil diperbarui.');
    }
}