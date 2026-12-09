<script setup lang="ts">
import TutorLayout from '@/layouts/TutorLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';

interface StudentItem {
    id: number;
    nis: string;
    name: string;
}

interface ClassroomItem {
    id: number;
    name: string;
    subject: string;
    grade_level: string;
    students: StudentItem[];
}

interface AssessmentItem {
    id: number;
    title: string;
    category: 'tryout' | 'kuis' | 'tugas' | 'evaluasi';
    exam_date: string;
    score: number | string;
    notes: string | null;
    student?: {
        nis: string;
        name: string;
    } | null;
    classroom?: {
        name: string;
    } | null;
}

const props = defineProps<{
    classrooms: ClassroomItem[];
    selectedClassroomId: number;
    assessments: AssessmentItem[];
}>();

const activeClassroom = computed(() =>
    props.classrooms.find((c) => c.id === props.selectedClassroomId) ?? props.classrooms[0] ?? null
);

const form = useForm({
    classroom_id: activeClassroom.value?.id ?? '',
    title: '',
    category: 'tryout' as 'tryout' | 'kuis' | 'tugas' | 'evaluasi',
    exam_date: new Date().toISOString().slice(0, 10),
    scores: (activeClassroom.value?.students ?? []).map((s) => ({
        student_id: s.id,
        name: s.name,
        nis: s.nis,
        score: '' as string | number,
        notes: '',
    })),
});

watch(
    () => activeClassroom.value,
    (cls) => {
        form.classroom_id = cls?.id ?? '';
        form.scores = (cls?.students ?? []).map((s) => ({
            student_id: s.id,
            name: s.name,
            nis: s.nis,
            score: '',
            notes: '',
        }));
    }
);

function switchClassroom(classroomId: number) {
    router.get('/tutor/nilai', { classroom_id: classroomId }, { preserveState: true, replace: true });
}

function submitScores() {
    form.post('/tutor/nilai', {
        preserveScroll: true,
        onSuccess: () => {
            form.title = '';
            form.scores = form.scores.map((row) => ({ ...row, score: '', notes: '' }));
        },
    });
}

function deleteAssessment(id: number) {
    if (confirm('Hapus catatan nilai ini?')) {
        router.delete(`/tutor/nilai/${id}`, { preserveScroll: true });
    }
}

function getGradeBadge(score: number | string) {
    const num = Number(score);
    if (num >= 85) return { label: 'A (Sangat Baik)', cls: 'bg-emerald-100 text-emerald-800' };
    if (num >= 75) return { label: 'B (Baik)', cls: 'bg-purple-100 text-purple-800' };
    if (num >= 60) return { label: 'C (Cukup)', cls: 'bg-amber-100 text-amber-800' };
    return { label: 'D (Perlu Pendampingan)', cls: 'bg-rose-100 text-rose-700' };
}
</script>

<template>
    <TutorLayout>
        <Head title="Input Nilai & Evaluasi Siswa" />

        <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900">Nilai Tryout & Evaluasi Belajar</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Input skor tryout, kuis, atau latihan soal beserta catatan perkembangan belajar masing-masing siswa.
                </p>
            </div>

            <div v-if="classrooms.length > 0" class="flex flex-wrap gap-2">
                <button
                    v-for="cls in classrooms"
                    :key="cls.id"
                    type="button"
                    @click="switchClassroom(cls.id)"
                    class="rounded-xl px-4 py-2 text-xs font-bold transition"
                    :class="
                        activeClassroom?.id === cls.id
                            ? 'bg-[#260645] text-white shadow-xs'
                            : 'border border-purple-200 bg-white text-slate-700 hover:bg-purple-50'
                    "
                >
                    {{ cls.name }}
                </button>
            </div>
        </div>

        <!-- FORM INPUT NILAI MASSAL PER KELAS -->
        <div v-if="activeClassroom" class="mb-8 overflow-hidden rounded-2xl border border-purple-100 bg-white shadow-sm">
            <div class="border-b border-purple-100 bg-purple-50/60 px-6 py-4">
                <h2 class="text-base font-extrabold text-slate-900">
                    Input Nilai Baru — {{ activeClassroom.name }}
                </h2>
                <p class="text-xs text-slate-500">
                    Kosongkan kolom nilai apabila siswa berhalangan mengikuti ujian tersebut.
                </p>
            </div>

            <form @submit.prevent="submitScores" class="p-6">
                <div class="mb-5 grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <label class="mb-1 block text-xs font-bold text-slate-700">Judul Tryout / Evaluasi *</label>
                        <input
                            v-model="form.title"
                            type="text"
                            placeholder="Contoh: Tryout Akbar SNBT #1"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900"
                            required
                        />
                        <p v-if="form.errors.title" class="mt-1 text-xs text-rose-600">{{ form.errors.title }}</p>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-bold text-slate-700">Kategori *</label>
                        <select
                            v-model="form.category"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900"
                        >
                            <option value="tryout">Simulasi Tryout</option>
                            <option value="kuis">Kuis Harian</option>
                            <option value="tugas">Latihan / Tugas</option>
                            <option value="evaluasi">Evaluasi Bulanan</option>
                        </select>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-bold text-slate-700">Tanggal Pelaksanaan *</label>
                        <input
                            v-model="form.exam_date"
                            type="date"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900"
                            required
                        />
                    </div>
                </div>

                <div v-if="form.scores.length > 0" class="overflow-x-auto rounded-xl border border-slate-200">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-slate-200 bg-slate-50 text-xs font-bold text-slate-700 uppercase">
                            <tr>
                                <th class="px-4 py-3">NIS & Nama Siswa</th>
                                <th class="w-36 px-4 py-3">Nilai (0–100)</th>
                                <th class="px-4 py-3">Catatan Evaluasi Tutor</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="(row, idx) in form.scores" :key="row.student_id">
                                <td class="px-4 py-3">
                                    <span class="text-[11px] font-bold text-purple-700">{{ row.nis }}</span>
                                    <p class="font-bold text-slate-900">{{ row.name }}</p>
                                </td>
                                <td class="px-4 py-3">
                                    <input
                                        v-model="form.scores[idx].score"
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        max="100"
                                        placeholder="0 - 100"
                                        class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm font-bold text-slate-900"
                                    />
                                </td>
                                <td class="px-4 py-3">
                                    <input
                                        v-model="form.scores[idx].notes"
                                        type="text"
                                        placeholder="Contoh: Sangat teliti di aljabar, tingkatkan kecepatan baca grafik"
                                        class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs text-slate-800"
                                    />
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <p v-else class="rounded-xl bg-slate-50 p-4 text-center text-xs text-slate-500">
                    Belum ada siswa aktif di kelas ini.
                </p>

                <div v-if="form.scores.length > 0" class="mt-4 flex justify-end">
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="rounded-xl bg-purple-600 px-6 py-2.5 text-xs font-bold text-white shadow-sm hover:bg-purple-700 disabled:opacity-50"
                    >
                        {{ form.processing ? 'Menyimpan Nilai...' : 'Simpan Nilai Kelas' }}
                    </button>
                </div>
            </form>
        </div>

        <!-- RIWAYAT NILAI TERINPUT -->
        <div class="overflow-hidden rounded-2xl border border-purple-100 bg-white shadow-sm">
            <div class="border-b border-purple-100 px-6 py-4">
                <h2 class="text-base font-extrabold text-slate-900">Riwayat Nilai Terinput</h2>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-purple-100 bg-purple-50/60 text-xs font-bold text-purple-950 uppercase">
                        <tr>
                            <th class="px-5 py-3.5">Tanggal & Ujian</th>
                            <th class="px-5 py-3.5">Siswa</th>
                            <th class="px-5 py-3.5">Skor & Predikat</th>
                            <th class="px-5 py-3.5">Catatan Evaluasi</th>
                            <th class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="item in assessments" :key="item.id" class="hover:bg-purple-50/30">
                            <td class="px-5 py-4 text-xs">
                                <span class="rounded bg-purple-100 px-2 py-0.5 text-[10px] font-bold text-purple-800 uppercase">
                                    {{ item.category }}
                                </span>
                                <p class="mt-1 font-bold text-slate-900">{{ item.title }}</p>
                                <p class="text-slate-500">{{ item.exam_date }}</p>
                            </td>
                            <td class="px-5 py-4 text-xs">
                                <p class="font-bold text-slate-900">{{ item.student?.name ?? '-' }}</p>
                                <p class="text-slate-500">{{ item.student?.nis }}</p>
                            </td>
                            <td class="px-5 py-4">
                                <span class="text-base font-extrabold text-slate-900">{{ item.score }}</span>
                                <span
                                    class="ml-2 rounded-full px-2.5 py-0.5 text-[11px] font-bold"
                                    :class="getGradeBadge(item.score).cls"
                                >
                                    {{ getGradeBadge(item.score).label }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-xs text-slate-600">
                                {{ item.notes || '-' }}
                            </td>
                            <td class="px-5 py-4 text-right text-xs font-bold">
                                <button
                                    @click="deleteAssessment(item.id)"
                                    class="rounded-xl border border-rose-200 px-3 py-1.5 text-rose-600 hover:bg-rose-50"
                                >
                                    Hapus
                                </button>
                            </td>
                        </tr>
                        <tr v-if="assessments.length === 0">
                            <td colspan="5" class="px-5 py-8 text-center text-sm text-slate-400">
                                Belum ada riwayat nilai untuk kelas ini.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </TutorLayout>
</template>