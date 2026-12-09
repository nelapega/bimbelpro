<script setup lang="ts">
import TutorLayout from '@/layouts/TutorLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps<{
    stats: {
        totalClassrooms: number;
        totalStudents: number;
        totalMaterials: number;
        todaySessions: number;
    };
    classrooms: {
        id: number;
        name: string;
        subject: string;
        level: string | null;
        students_count: number;
        academic_period?: { name: string } | null;
    }[];
    todaySchedules: {
        id: number;
        day: string;
        start_time: string;
        end_time: string;
        room: string | null;
        topic: string | null;
        classroom: { id: number; name: string; subject: string; level: string | null };
    }[];
    announcements: {
        id: number;
        title: string;
        content: string;
        is_pinned: boolean;
        created_at: string;
    }[];
}>();
</script>

<template>
    <TutorLayout>
        <Head title="Dashboard Tutor" />

        <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900">
                    Selamat Mengajar, {{ $page.props.auth?.user?.name }}
                </h1>
                <p class="mt-1 text-sm text-slate-500">
                    Kelola jadwal kelas, unggah bahan ajar, dan catat kehadiran siswa dari satu tempat.
                </p>
            </div>

            <div class="flex gap-2.5">
                <Link
                    href="/tutor/bahan-ajar"
                    class="rounded-xl border border-purple-200 bg-white px-4 py-2.5 text-xs font-bold text-purple-800 hover:bg-purple-50"
                >
                    + Upload Bahan Ajar
                </Link>
                <Link
                    href="/tutor/absensi"
                    class="rounded-xl bg-purple-600 px-4 py-2.5 text-xs font-bold text-white shadow-sm hover:bg-purple-700"
                >
                    ✓ Isi Absensi Hari Ini
                </Link>
            </div>
        </div>

        <!-- KARTU STATISTIK -->
        <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-2xl border border-purple-100 bg-white p-5 shadow-sm">
                <p class="text-xs font-bold text-slate-500">Kelas Diampu</p>
                <p class="mt-1.5 text-3xl font-extrabold text-purple-700">{{ stats.totalClassrooms }}</p>
                <p class="mt-1 text-[11px] text-slate-400">Kelas aktif semester ini</p>
            </div>
            <div class="rounded-2xl border border-purple-100 bg-white p-5 shadow-sm">
                <p class="text-xs font-bold text-slate-500">Total Siswa Binaan</p>
                <p class="mt-1.5 text-3xl font-extrabold text-slate-900">{{ stats.totalStudents }}</p>
                <p class="mt-1 text-[11px] text-slate-400">Siswa aktif di kelas Anda</p>
            </div>
            <div class="rounded-2xl border border-purple-100 bg-white p-5 shadow-sm">
                <p class="text-xs font-bold text-slate-500">Jadwal Hari Ini</p>
                <p class="mt-1.5 text-3xl font-extrabold text-indigo-600">{{ stats.todaySessions }}</p>
                <p class="mt-1 text-[11px] text-slate-400">Sesi mengajar terjadwal</p>
            </div>
            <div class="rounded-2xl border border-purple-100 bg-white p-5 shadow-sm">
                <p class="text-xs font-bold text-slate-500">Bahan Ajar Dibagikan</p>
                <p class="mt-1.5 text-3xl font-extrabold text-emerald-600">{{ stats.totalMaterials }}</p>
                <p class="mt-1 text-[11px] text-slate-400">Modul dokumen & video</p>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <!-- JADWAL HARI INI & KELAS -->
            <div class="space-y-6 lg:col-span-2">
                <div class="rounded-2xl border border-purple-100 bg-white p-6 shadow-sm">
                    <div class="mb-4 flex items-center justify-between">
                        <h2 class="text-base font-extrabold text-slate-900">Jadwal Mengajar Hari Ini</h2>
                        <Link href="/tutor/jadwal" class="text-xs font-bold text-purple-700 hover:underline">
                            Semua Jadwal →
                        </Link>
                    </div>

                    <div v-if="todaySchedules.length > 0" class="space-y-3">
                        <div
                            v-for="sch in todaySchedules"
                            :key="sch.id"
                            class="flex flex-col justify-between gap-3 rounded-xl border border-purple-100 bg-purple-50/40 p-4 sm:flex-row sm:items-center"
                        >
                            <div>
                                <span class="rounded-md bg-purple-600 px-2 py-0.5 text-[11px] font-bold text-white">
                                    {{ sch.start_time }} - {{ sch.end_time }}
                                </span>
                                <p class="mt-1.5 font-bold text-slate-900">{{ sch.classroom.name }}</p>
                                <p class="text-xs text-slate-500">
                                    Topik: {{ sch.topic ?? 'Sesuai silabus pertemuan' }} · {{ sch.room ?? '-' }}
                                </p>
                            </div>
                            <Link
                                :href="`/tutor/absensi?classroom_id=${sch.classroom.id}`"
                                class="rounded-xl bg-white px-3.5 py-2 text-xs font-bold text-purple-800 shadow-xs ring-1 ring-purple-200 hover:bg-purple-100"
                            >
                                Input Absensi
                            </Link>
                        </div>
                    </div>
                    <p v-else class="rounded-xl bg-slate-50 p-6 text-center text-xs text-slate-400">
                        Tidak ada jadwal mengajar pada hari ini.
                    </p>
                </div>

                <!-- DAFTAR KELAS DIAMPU -->
                <div class="rounded-2xl border border-purple-100 bg-white p-6 shadow-sm">
                    <div class="mb-4 flex items-center justify-between">
                        <h2 class="text-base font-extrabold text-slate-900">Kelas yang Anda Ampu</h2>
                        <Link href="/tutor/kelas-saya" class="text-xs font-bold text-purple-700 hover:underline">
                            Detail Kelas →
                        </Link>
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div
                            v-for="cls in classrooms"
                            :key="cls.id"
                            class="rounded-xl border border-slate-100 p-4 transition hover:border-purple-200"
                        >
                            <div class="flex items-center justify-between">
                                <span class="text-[11px] font-bold text-purple-700">{{ cls.subject }}</span>
                                <span v-if="cls.level" class="rounded-md bg-purple-100 px-2 py-0.5 text-[10px] font-bold text-purple-800">
                                    {{ cls.level }}
                                </span>
                            </div>
                            <p class="mt-1 font-bold text-slate-900">{{ cls.name }}</p>
                            <p class="mt-2 text-xs text-slate-500">{{ cls.students_count }} Siswa Terdaftar</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- PENGUMUMAN -->
            <div class="rounded-2xl border border-purple-100 bg-white p-6 shadow-sm">
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="text-base font-extrabold text-slate-900">Pengumuman Lembaga</h2>
                    <Link href="/tutor/pengumuman" class="text-xs font-bold text-purple-700 hover:underline">
                        Semua
                    </Link>
                </div>

                <div class="space-y-3">
                    <div
                        v-for="ann in announcements"
                        :key="ann.id"
                        class="rounded-xl border border-purple-100 bg-purple-50/40 p-4"
                    >
                        <span v-if="ann.is_pinned" class="mb-1 inline-block rounded bg-amber-100 px-2 py-0.5 text-[10px] font-bold text-amber-800">
                            📌 Disematkan
                        </span>
                        <p class="text-xs font-bold text-slate-900">{{ ann.title }}</p>
                        <p class="mt-1 line-clamp-3 text-xs text-slate-600">{{ ann.content }}</p>
                    </div>
                    <p v-if="announcements.length === 0" class="text-center text-xs text-slate-400">
                        Belum ada pengumuman terbaru.
                    </p>
                </div>
            </div>
        </div>
    </TutorLayout>
</template>