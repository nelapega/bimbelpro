<?php

namespace App\Http\Controllers\Tutor;

use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\LearningMaterial;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TutorMaterialController extends Controller
{
    public function index(Request $request): Response
    {
        $tutorId = $request->user()->id;
        $selectedClassroom = $request->integer('classroom_id');

        $classrooms = Classroom::where('tutor_id', $tutorId)
            ->orderBy('name')
            ->get(['id', 'name', 'subject', 'level']);

        $materials = LearningMaterial::with('classroom:id,name,level')
            ->where('tutor_id', $tutorId)
            ->when($selectedClassroom, fn ($q) => $q->where('classroom_id', $selectedClassroom))
            ->orderBy('meeting_number')
            ->latest()
            ->get();

        return Inertia::render('tutor/Materials/Index', [
            'materials' => $materials,
            'classrooms' => $classrooms,
            'selectedClassroom' => $selectedClassroom ?: null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $tutorId = $request->user()->id;

        $validated = $request->validate([
            'classroom_id' => ['required', 'exists:classrooms,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'meeting_number' => ['nullable', 'integer', 'min:1', 'max:100'],
            'type' => ['required', Rule::in(['document', 'video'])],
            'file' => [
                Rule::requiredIf($request->input('type') === 'document'),
                'nullable',
                'file',
                'mimes:pdf,doc,docx,ppt,pptx,jpg,jpeg,png',
                'max:15360', // Maksimal 15 MB
            ],
            'video_url' => [
                Rule::requiredIf($request->input('type') === 'video'),
                'nullable',
                'url',
                'max:500',
            ],
        ]);

        // Pastikan kelas memang diampu oleh Tutor yang sedang login
        $classroom = Classroom::where('id', $validated['classroom_id'])
            ->where('tutor_id', $tutorId)
            ->firstOrFail();

        $filePath = null;
        if ($validated['type'] === 'document' && $request->hasFile('file')) {
            $filePath = $request->file('file')->store('materials', 'public');
        }

        LearningMaterial::create([
            'classroom_id' => $classroom->id,
            'tutor_id' => $tutorId,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'meeting_number' => $validated['meeting_number'] ?? null,
            'type' => $validated['type'],
            'file_path' => $filePath,
            'video_url' => $validated['type'] === 'video' ? $validated['video_url'] : null,
        ]);

        return back()->with('status', 'Bahan ajar berhasil ditambahkan dan dibagikan ke siswa.');
    }

    public function destroy(Request $request, LearningMaterial $material): RedirectResponse
    {
        abort_if($material->tutor_id !== $request->user()->id, 403);

        if ($material->file_path && Storage::disk('public')->exists($material->file_path)) {
            Storage::disk('public')->delete($material->file_path);
        }

        $material->delete();

        return back()->with('status', 'Bahan ajar berhasil dihapus.');
    }
}