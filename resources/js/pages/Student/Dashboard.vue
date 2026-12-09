<script setup lang="ts">
import StudentLayout from '@/layouts/StudentLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps<{
    student: {
        nis: string;
        name: string;
        grade_level: string;
        school_origin: string | null;
        classroom?: {
            name: string;
            subject: string;
            level: string | null;
            tutor?: { name: string } | null;
        } | null;
        academic_period?: { name: string } | null;
    } | null;
    stats: {
        attendanceRate: number;
        totalMaterials: number;
        unpaidInvoices: number;
        weeklySessions: number;
    };
    todaySchedules: {
        id: number;
        start_time: string;
        end_time: string;
        room: string | null;
        topic: string | null;
        tutor?: { name: string } | null;
    }[];
    recentMaterials: {
        id: number;
        title: string;
        meeting_number: number | null;
        type: 'document' | 'video';
    }[];
    announcements: {
        id: number;
        title: string;
        content: string;
        is_pinned: boolean;
    }[];
}>();
</script>

<template>
    <StudentLayout>
        <Head title="Dashboard Siswa" />

        <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900">
                    Halo, {{ student?.name ?? $page.props.auth?.user?.name }}!
                </h1>
                <p class="mt-1 text-sm text-slate-500">
                    <template v-if="student?.classroom">
                        NIS: <strong class="text-purple-700">{{ student.nis }}</strong> ·
                        {{ student.classroom.name }}
                        <span v-if="student.academic_period">({{ student.academic_period.name }})</span>
                    </template>
                    <template v-else>
                        Akun siswa Anda belum terhubung dengan kelas aktif. Hubungi Admin BimbelPro.
                    </template>
                </p>
            </div>

            <Link
                href="/siswa/kelas"
                class="rounded-xl bg-purple-600 px-5 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-purple-700"
            >
                Buka Bahan Ajar →
            </Link>
        </div>

        <!-- KARTU STATISTIK -->
        <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-2xl border border-purple-100 bg-white p-5 shadow-sm">
                <p class="text-xs font-bold text-slate-500">Persentase Kehadiran</p>
                <p class="mt-1.5 text-3xl font-extrabold text-emerald-600">{{ stats.attendanceRate }}%</p>
                <p class="mt-1 text-[11px] text-slate-400">Rekap presensi semester ini</p>
            </div>
            <div class="rounded-2xl border border-purple-100 bg-white p-5 shadow-sm">
                <p class="text-xs font-bold text-slate-500">Bahan Ajar Tersedia</p>
                <p class="mt-1.5 text-3xl font-extrabold text-purple-700">{{ stats.totalMaterials }}</p>
                <p class="mt-1 text-[11px] text-slate-400">Modul dokumen & video kelas</p>
            </div>
            <div class="rounded-2xl border border-purple-100 bg-white p-5 shadow-sm">
                <p class="text-xs font-bold text-slate-500">Sesi per Minggu</p>
                <p class="mt-1.5 text-3xl font-extrabold text-indigo-600">{{ stats.weeklySessions }}x</p>
                <p class="mt-1 text-[11px] text-slate-400">Pertemuan rutin terjadwal</p>
            </div>
            <div class="rounded-2xl border border-purple-100 bg-white p-5 shadow-sm">
                <p class="text-xs font-bold text-slate-500">Tagihan Belum Lunas</p>
                <p
                    class="mt-1.5 text-3xl font-extrabold"
                    :class="stats.unpaidInvoices > 0 ? 'text-rose-600' : 'text-emerald-600'"
                >
                    {{ stats.unpaidInvoices }}
                </p>
                <p class="mt-1 text-[11px] text-slate-400">
                    {{ stats.unpaidInvoices > 0 ? 'Segera konfirmasi ke orang tua' : 'Semua tagihan lunas' }}
                </p>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <!-- JADWAL HARI INI & MATERI TERBARU -->
            <div class="space-y-6 lg:col-span-2">
                <div class="rounded-2xl border border-purple-100 bg-white p-6 shadow-sm">
                    <div class="mb-4 flex items-center justify-between">
                        <h2 class="text-base font-extrabold text-slate-900">Jadwal Belajar Hari Ini</h2>
                        <Link href="/siswa/jadwal" class="text-xs font-bold text-purple-700 hover:underline">
                            Jadwal Lengkap →
                        </Link>
                    </div>

                    <div v-if="todaySchedules.length > 0" class="space-y-3">
                        <div
                            v-for="sch in todaySchedules"
                            :key="sch.id"
                            class="rounded-xl border border-purple-100 bg-purple-50/40 p-4"
                        >
                            <span class="rounded-md bg-purple-600 px-2.5 py-0.5 text-[11px] font-bold text-white">
                                {{ sch.start_time }} - {{ sch.end_time }}
                            </span>
                            <p class="mt-2 font-bold text-slate-900">{{ sch.topic ?? 'Sesi Bimbingan Belajar' }}</p>
                            <p class="text-xs text-slate-500">
                                Tutor: {{ sch.tutor?.name ?? '-' }} · Ruang: {{ sch.room ?? '-' }}
                            </p>
                        </div>
                    </div>
                    <p v-else class="rounded-xl bg-slate-50 p-6 text-center text-xs text-slate-400">
                        Tidak ada jadwal bimbel pada hari ini. Gunakan waktu untuk mengulang materi!
                    </p>
                </div>

                <!-- MATERI TERBARU -->
                <div class="rounded-2xl border border-purple-100 bg-white p-6 shadow-sm">
                    <div class="mb-4 flex items-center justify-between">
                        <h2 class="text-base font-extrabold text-slate-900">Bahan Ajar Terbaru</h2>
                        <Link href="/siswa/kelas" class="text-xs font-bold text-purple-700 hover:underline">
                            Lihat Semua Materi →
                        </Link>
                    </div>

                    <div v-if="recentMaterials.length > 0" class="space-y-2.5">
                        <div
                            v-for="mat in recentMaterials"
                            :key="mat.id"
                            class="flex items-center justify-between rounded-xl border border-slate-100 p-3.5"
                        >
                            <div>
                                <span class="text-[11px] font-bold text-purple-700">
                                    Pertemuan {{ mat.meeting_number ?? '-' }} ·
                                    {{ mat.type === 'video' ? 'Video Pembelajaran' : 'Modul Dokumen' }}
                                </span>
                                <p class="text-sm font-bold text-slate-900">{{ mat.title }}</p>
                            </div>
                            <Link
                                href="/siswa/kelas"
                                class="rounded-lg bg-purple-50 px-3 py-1.5 text-xs font-bold text-purple-800 hover:bg-purple-100"
                            >
                                Buka
                            </Link>
                        </div>
                    </div>
                    <p v-else class="text-center text-xs text-slate-400">
                        Tutor belum mengunggah bahan ajar.
                    </p>
                </div>
            </div>

            <!-- PENGUMUMAN -->
            <div class="rounded-2xl border border-purple-100 bg-white p-6 shadow-sm">
                <h2 class="mb-4 text-base font-extrabold text-slate-900">Pengumuman Bimbel</h2>
                <div class="space-y-3">
                    <div
                        v-for="ann in announcements"
                        :key="ann.id"
                        class="rounded-xl border border-purple-100 bg-purple-50/40 p-4"
                    >
                        <span v-if="ann.is_pinned" class="mb-1 inline-block rounded bg-amber-100 px-2 py-0.5 text-[10px] font-bold text-amber-800">
                            📌 Penting
                        </span>
                        <p class="text-xs font-bold text-slate-900">{{ ann.title }}</p>
                        <p class="mt-1 text-xs leading-relaxed text-slate-600">{{ ann.content }}</p>
                    </div>
                    <p v-if="announcements.length === 0" class="text-center text-xs text-slate-400">
                        Belum ada pengumuman.
                    </p>
                </div>
            </div>
        </div>
    </StudentLayout>
</template>