<script setup lang="ts">
import TutorLayout from '@/layouts/TutorLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

interface StudentRecord {
    id: number;
    nis: string;
    name: string;
    status: 'hadir' | 'izin' | 'sakit' | 'alpa';
    notes: string;
}

const props = defineProps<{
    classrooms: { id: number; name: string; subject: string; level: string | null }[];
    selectedClassroomId: number;
    selectedDate: string;
    students: StudentRecord[];
    lessonSummary: string;
    historyDates: {
        classroom_id: number;
        date: string;
        lesson_summary: string | null;
        classroom: { id: number; name: string };
    }[];
}>();

const classroomId = ref(props.selectedClassroomId);
const date = ref(props.selectedDate);

const form = useForm({
    classroom_id: props.selectedClassroomId,
    date: props.selectedDate,
    lesson_summary: props.lessonSummary ?? '',
    records: props.students.map((s) => ({
        student_id: s.id,
        nis: s.nis,
        name: s.name,
        status: s.status,
        notes: s.notes ?? '',
    })),
});

watch(
    () => [props.selectedClassroomId, props.selectedDate, props.students, props.lessonSummary],
    () => {
        form.classroom_id = props.selectedClassroomId;
        form.date = props.selectedDate;
        form.lesson_summary = props.lessonSummary ?? '';
        form.records = props.students.map((s) => ({
            student_id: s.id,
            nis: s.nis,
            name: s.name,
            status: s.status,
            notes: s.notes ?? '',
        }));
    }
);

function reloadSheet() {
    router.get(
        '/tutor/absensi',
        { classroom_id: classroomId.value, date: date.value },
        { preserveState: true, replace: true }
    );
}

function submit() {
    form.post('/tutor/absensi', { preserveScroll: true });
}
</script>

<template>
    <TutorLayout>
        <Head title="Absensi Siswa" />

        <div class="mb-6">
            <h1 class="text-2xl font-extrabold text-slate-900">Input Absensi & Jurnal Materi</h1>
            <p class="mt-1 text-sm text-slate-500">
                Catat kehadiran siswa per sesi pertemuan beserta ringkasan topik yang dipelajari hari ini.
            </p>
        </div>

        <!-- FILTER KELAS & TANGGAL -->
        <div class="mb-6 grid grid-cols-1 gap-4 rounded-2xl border border-purple-100 bg-white p-5 shadow-sm sm:grid-cols-3">
            <div>
                <label class="mb-1 block text-xs font-bold text-slate-700">Pilih Kelas</label>
                <select v-model="classroomId" @change="reloadSheet" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm font-semibold">
                    <option v-for="c in classrooms" :key="c.id" :value="c.id">
                        {{ c.name }} {{ c.level ? `(${c.level})` : '' }}
                    </option>
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-bold text-slate-700">Tanggal Pertemuan</label>
                <input v-model="date" @change="reloadSheet" type="date" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm font-semibold" />
            </div>
            <div class="flex items-end">
                <div class="w-full rounded-xl bg-purple-50 px-4 py-2.5 text-xs font-bold text-purple-900">
                    Total Siswa di Kelas: {{ form.records.length }} orang
                </div>
            </div>
        </div>

        <form @submit.prevent="submit" class="space-y-6">
            <!-- RINGKASAN MATERI HARI INI -->
            <div class="rounded-2xl border border-purple-100 bg-white p-6 shadow-sm">
                <label class="mb-1.5 block text-xs font-extrabold text-purple-950 uppercase">
                    Ringkasan Materi / Catatan Belajar Hari Ini
                </label>
                <textarea
                    v-model="form.lesson_summary"
                    rows="2"
                    placeholder="Contoh: Pembahasan Trigonometri Dasar & Latihan 15 Soal UTBK (akan tampil di portal siswa dan rekap admin)"
                    class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm focus:border-purple-500 focus:outline-none"
                ></textarea>
            </div>

            <!-- TABEL KEHADIRAN SISWA -->
            <div class="overflow-hidden rounded-2xl border border-purple-100 bg-white shadow-sm">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-purple-100 bg-purple-50/60 text-xs font-bold text-purple-950 uppercase">
                        <tr>
                            <th class="px-5 py-3.5">NIS & Nama Siswa</th>
                            <th class="px-5 py-3.5">Status Kehadiran</th>
                            <th class="px-5 py-3.5">Catatan Khusus (Opsional)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="rec in form.records" :key="rec.student_id" class="hover:bg-purple-50/20">
                            <td class="px-5 py-4">
                                <span class="text-[11px] font-bold text-purple-700">{{ rec.nis }}</span>
                                <p class="font-bold text-slate-900">{{ rec.name }}</p>
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex flex-wrap gap-2">
                                    <label
                                        v-for="opt in [
                                            { val: 'hadir', label: 'Hadir', active: 'bg-emerald-600 text-white border-emerald-600' },
                                            { val: 'izin', label: 'Izin', active: 'bg-amber-500 text-white border-amber-500' },
                                            { val: 'sakit', label: 'Sakit', active: 'bg-sky-600 text-white border-sky-600' },
                                            { val: 'alpa', label: 'Alpa', active: 'bg-rose-600 text-white border-rose-600' },
                                        ]"
                                        :key="opt.val"
                                        class="cursor-pointer rounded-xl border px-3 py-1.5 text-xs font-bold transition"
                                        :class="rec.status === opt.val ? opt.active : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'"
                                    >
                                        <input v-model="rec.status" type="radio" :value="opt.val" class="hidden" />
                                        {{ opt.label }}
                                    </label>
                                </div>
                            </td>
                            <td class="px-5 py-4">
                                <input
                                    v-model="rec.notes"
                                    type="text"
                                    placeholder="Keterangan singkat..."
                                    class="w-full rounded-xl border border-slate-200 px-3 py-1.5 text-xs"
                                />
                            </td>
                        </tr>
                        <tr v-if="form.records.length === 0">
                            <td colspan="3" class="px-5 py-8 text-center text-sm text-slate-400">
                                Belum ada siswa aktif pada kelas ini.
                            </td>
                        </tr>
                    </tbody>
                </table>

                <div v-if="form.records.length > 0" class="flex justify-end border-t border-purple-100 bg-purple-50/40 px-6 py-4">
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="rounded-xl bg-purple-600 px-6 py-2.5 text-xs font-bold text-white shadow-sm hover:bg-purple-700 disabled:opacity-50"
                    >
                        {{ form.processing ? 'Menyimpan...' : '✓ Simpan Presensi & Materi' }}
                    </button>
                </div>
            </div>
        </form>
    </TutorLayout>
</template>