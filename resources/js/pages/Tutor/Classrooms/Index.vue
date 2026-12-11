<script setup lang="ts">
import TutorLayout from '@/layouts/TutorLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps<{
    classrooms: {
        id: number;
        name: string;
        subject: string;
        grade_level: string;
        level: string | null;
        room: string | null;
        status: string;
        students_count: number;
        learning_materials_count: number;
        academic_period?: { name: string } | null;
        schedules: { id: number; day: string; start_time: string; end_time: string }[];
    }[];
}>();
</script>

<template>
    <TutorLayout>
        <Head title="Kelas Saya" />

        <div class="mb-6">
            <h1 class="text-2xl font-extrabold text-slate-900">Kelas yang Ditugaskan</h1>
            <p class="mt-1 text-sm text-slate-500">
                Daftar kelas aktif yang menjadi tanggung jawab mengajar Anda.
            </p>
        </div>

        <div v-if="classrooms.length > 0" class="grid grid-cols-1 gap-5 md:grid-cols-2">
            <div
                v-for="cls in classrooms"
                :key="cls.id"
                class="flex flex-col justify-between rounded-2xl border border-blue-100 bg-white p-6 shadow-sm"
            >
                <div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="rounded-lg bg-blue-100 px-2.5 py-1 text-xs font-bold text-blue-800">
                            {{ cls.grade_level }} {{ cls.level ? `· ${cls.level}` : '' }}
                        </span>
                        <span class="text-xs font-semibold text-slate-400">
                            {{ cls.academic_period?.name ?? 'Semester Aktif' }}
                        </span>
                    </div>

                    <h2 class="mt-3 text-lg font-extrabold text-slate-900">{{ cls.name }}</h2>
                    <p class="text-xs font-semibold text-blue-700">Mata Pelajaran: {{ cls.subject }}</p>
                    <p class="mt-1 text-xs text-slate-500">Ruang: {{ cls.room ?? '-' }}</p>

                    <div class="mt-4 flex flex-wrap gap-1.5">
                        <span
                            v-for="sch in cls.schedules"
                            :key="sch.id"
                            class="rounded-md bg-slate-100 px-2.5 py-1 text-[11px] font-semibold text-slate-700"
                        >
                            {{ sch.day }}, {{ sch.start_time }}–{{ sch.end_time }}
                        </span>
                    </div>
                </div>

                <div class="mt-5 flex items-center justify-between border-t border-slate-100 pt-4">
                    <span class="text-xs text-slate-600">
                        <strong class="text-slate-900">{{ cls.students_count }}</strong> Siswa ·
                        <strong class="text-slate-900">{{ cls.learning_materials_count }}</strong> Bahan Ajar
                    </span>
                    <div class="flex gap-2">
                        <Link
                            :href="`/tutor/bahan-ajar?classroom_id=${cls.id}`"
                            class="rounded-xl bg-blue-50 px-3 py-1.5 text-xs font-bold text-blue-800 hover:bg-blue-100"
                        >
                            Bahan Ajar
                        </Link>
                        <Link
                            :href="`/tutor/absensi?classroom_id=${cls.id}`"
                            class="rounded-xl bg-blue-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-blue-700"
                        >
                            Absensi
                        </Link>
                    </div>
                </div>
            </div>
        </div>

        <div v-else class="overflow-hidden rounded-2xl border border-blue-100 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-blue-100 bg-blue-50/60 text-xs font-bold text-blue-950 uppercase">
                        <tr>
                            <th class="px-5 py-3.5">Nama Kelas & Mapel</th>
                            <th class="px-5 py-3.5">Jenjang & Level</th>
                            <th class="px-5 py-3.5">Jadwal & Ruang</th>
                            <th class="px-5 py-3.5">Siswa & Bahan Ajar</th>
                            <th class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center">
                                <p class="text-sm font-bold text-slate-700">
                                    Belum ada kelas yang ditugaskan untuk Anda.
                                </p>
                                <p class="mx-auto mt-1.5 max-w-md text-xs leading-relaxed text-slate-400">
                                    Penugasan kelas diatur oleh Admin melalui menu <strong>Data Kelas</strong>. Setelah Anda ditugaskan ke sebuah kelas, detail mata pelajaran, jadwal, jumlah siswa, bahan ajar, dan tombol absensi akan otomatis tampil di sini.
                                </p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </TutorLayout>
</template>