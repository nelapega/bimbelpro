<script setup lang="ts">
import StudentLayout from '@/layouts/StudentLayout.vue';
import { Head } from '@inertiajs/vue3';

defineProps<{
    attendances: {
        id: number;
        date: string;
        status: 'hadir' | 'izin' | 'sakit' | 'alpa';
        notes: string | null;
        lesson_summary: string | null;
        classroom?: { name: string } | null;
        tutor?: { name: string } | null;
    }[];
    summary: {
        hadir: number;
        izin: number;
        sakit: number;
        alpa: number;
    };
}>();

function formatDate(dateStr: string) {
    return new Date(dateStr).toLocaleDateString('id-ID', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });
}
</script>

<template>
    <StudentLayout>
        <Head title="Rekap Absensi" />

        <div class="mb-6">
            <h1 class="text-2xl font-extrabold text-slate-900">Riwayat Kehadiran & Jurnal Materi</h1>
            <p class="mt-1 text-sm text-slate-500">
                Pantau status kehadiran tiap pertemuan beserta ringkasan materi yang dibahas di kelas.
            </p>
        </div>

        <!-- RINGKASAN STATUS -->
        <div class="mb-6 grid grid-cols-2 gap-4 sm:grid-cols-4">
            <div class="rounded-2xl border border-emerald-100 bg-white p-4 shadow-sm">
                <p class="text-xs font-bold text-slate-500">Hadir</p>
                <p class="mt-1 text-2xl font-extrabold text-emerald-600">{{ summary.hadir }}</p>
            </div>
            <div class="rounded-2xl border border-amber-100 bg-white p-4 shadow-sm">
                <p class="text-xs font-bold text-slate-500">Izin</p>
                <p class="mt-1 text-2xl font-extrabold text-amber-600">{{ summary.izin }}</p>
            </div>
            <div class="rounded-2xl border border-sky-100 bg-white p-4 shadow-sm">
                <p class="text-xs font-bold text-slate-500">Sakit</p>
                <p class="mt-1 text-2xl font-extrabold text-sky-600">{{ summary.sakit }}</p>
            </div>
            <div class="rounded-2xl border border-rose-100 bg-white p-4 shadow-sm">
                <p class="text-xs font-bold text-slate-500">Alpa</p>
                <p class="mt-1 text-2xl font-extrabold text-rose-600">{{ summary.alpa }}</p>
            </div>
        </div>

        <!-- TABEL RIWAYAT ABSENSI -->
        <div class="overflow-hidden rounded-2xl border border-purple-100 bg-white shadow-sm">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-purple-100 bg-purple-50/60 text-xs font-bold text-purple-950 uppercase">
                    <tr>
                        <th class="px-5 py-3.5">Tanggal Pertemuan</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5">Ringkasan Materi Hari Itu</th>
                        <th class="px-5 py-3.5">Catatan Tutor</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <tr v-for="att in attendances" :key="att.id" class="hover:bg-purple-50/30">
                        <td class="px-5 py-4">
                            <p class="font-bold text-slate-900">{{ formatDate(att.date) }}</p>
                            <p class="text-xs text-slate-500">Tutor: {{ att.tutor?.name ?? '-' }}</p>
                        </td>
                        <td class="px-5 py-4">
                            <span
                                class="rounded-full px-3 py-1 text-xs font-bold uppercase"
                                :class="{
                                    'bg-emerald-100 text-emerald-800': att.status === 'hadir',
                                    'bg-amber-100 text-amber-800': att.status === 'izin',
                                    'bg-sky-100 text-sky-800': att.status === 'sakit',
                                    'bg-rose-100 text-rose-800': att.status === 'alpa',
                                }"
                            >
                                {{ att.status }}
                            </span>
                        </td>
                        <td class="px-5 py-4 text-xs text-slate-700">
                            {{ att.lesson_summary ?? 'Tidak ada ringkasan materi' }}
                        </td>
                        <td class="px-5 py-4 text-xs text-slate-500">
                            {{ att.notes ?? '-' }}
                        </td>
                    </tr>
                    <tr v-if="attendances.length === 0">
                        <td colspan="4" class="px-5 py-8 text-center text-sm text-slate-400">
                            Belum ada riwayat absensi yang tercatat.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </StudentLayout>
</template>