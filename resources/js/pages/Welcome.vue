<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ref } from 'vue';

interface TutorItem {
    id: number;
    name: string;
    email: string;
    avatar: string | null;
    tutor_application?: {
        education: string;
        subject_specialization: string;
        experience_years: string;
    } | null;
    classrooms: {
        id: number;
        name: string;
        subject: string;
        level: string | null;
    }[];
}

interface ClassroomItem {
    id: number;
    name: string;
    subject: string;
    grade_level: string;
    level: string | null;
    capacity: number;
    monthly_fee: number | string;
    room: string | null;
    students_count: number;
    tutor?: {
        id: number;
        name: string;
        avatar: string | null;
    } | null;
    schedules: {
        id: number;
        day: string;
        start_time: string;
        end_time: string;
    }[];
}

defineProps<{
    tutors: TutorItem[];
    classrooms: ClassroomItem[];
    stats: {
        activeStudents: number;
        activeTutors: number;
        activeClassrooms: number;
    };
}>();

const mobileNavOpen = ref(false);

function getInitials(name: string) {
    return name
        .trim()
        .split(' ')
        .slice(0, 2)
        .map((p) => p[0]?.toUpperCase())
        .join('');
}

function formatRupiah(val: number | string) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(Number(val));
}
</script>

<template>
    <Head title="BimbelPro - Bimbingan Belajar Terpadu & Terarah" />

    <div class="min-h-screen bg-[#FAF8FF] font-['Plus_Jakarta_Sans'] text-slate-800 selection:bg-purple-600 selection:text-white">
        <!-- NAVBAR -->
        <header class="sticky top-0 z-40 border-b border-purple-100 bg-white/95 backdrop-blur-md">
            <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:h-20 sm:px-6 lg:px-8">
                <Link href="/" class="flex items-center gap-2.5 sm:gap-3">
                    <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#260645] text-white shadow-md sm:h-10 sm:w-10">
                        <svg class="h-5 w-5 sm:h-6 sm:w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="m2 10 10-6 10 6-10 6-10-6Z" />
                            <path d="M6 12.5v4.5c3.5 3 8.5 3 12 0v-4.5" />
                        </svg>
                    </div>
                    <div>
                        <span class="text-lg font-extrabold tracking-tight text-slate-900 sm:text-xl">
                            Bimbel<span class="text-purple-600">Pro</span>
                        </span>
                        <span class="hidden text-[9px] font-bold tracking-[2px] text-purple-700 uppercase sm:block">
                            Learning Ecosystem
                        </span>
                    </div>
                </Link>

                <!-- MENU DESKTOP -->
                <nav class="hidden items-center gap-7 text-xs font-bold text-slate-600 lg:flex">
                    <a href="#beranda" class="transition hover:text-purple-700">Beranda</a>
                    <a href="#program-kelas" class="transition hover:text-purple-700">Program & Biaya</a>
                    <a href="#daftar-tutor" class="transition hover:text-purple-700">Tenaga Pengajar</a>
                    <Link href="/cek-pendaftaran-siswa" class="transition hover:text-purple-700">
                        Cek Status Siswa
                    </Link>
                    <Link href="/informasi-pendaftaran/cek" class="transition hover:text-purple-700">
                        Cek Status Tutor
                    </Link>
                </nav>

                <!-- AKSI KANAN & TOMBOL HAMBURGER HP -->
                <div class="flex items-center gap-2">
                    <Link
                        href="/daftar-siswa"
                        class="hidden rounded-xl bg-purple-600 px-4 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-purple-700 sm:inline-block"
                    >
                        Daftar Bimbel
                    </Link>
                    <Link
                        v-if="$page.props.auth?.user"
                        href="/dashboard"
                        class="rounded-xl border border-purple-200 bg-purple-50 px-3.5 py-2 text-xs font-bold text-purple-900 transition hover:bg-purple-100 sm:px-4 sm:py-2.5"
                    >
                        Dashboard →
                    </Link>
                    <Link
                        v-else
                        href="/login"
                        class="rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-bold text-slate-800 transition hover:bg-slate-50 sm:px-4 sm:py-2.5"
                    >
                        Masuk →
                    </Link>

                    <!-- TOMBOL MENU HP -->
                    <button
                        type="button"
                        @click="mobileNavOpen = !mobileNavOpen"
                        aria-label="Menu navigasi"
                        class="flex h-9 w-9 items-center justify-center rounded-xl border border-purple-200 bg-purple-50 text-purple-900 lg:hidden"
                    >
                        <svg v-if="!mobileNavOpen" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                        <svg v-else class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>

            <!-- DROPDOWN MENU HP -->
            <div v-if="mobileNavOpen" class="border-t border-purple-100 bg-white px-4 py-4 shadow-lg lg:hidden">
                <div class="flex flex-col space-y-2.5 text-xs font-bold text-slate-700">
                    <a href="#beranda" @click="mobileNavOpen = false" class="rounded-lg px-3 py-2 hover:bg-purple-50">
                        Beranda
                    </a>
                    <a href="#program-kelas" @click="mobileNavOpen = false" class="rounded-lg px-3 py-2 hover:bg-purple-50">
                        Program & Biaya
                    </a>
                    <a href="#daftar-tutor" @click="mobileNavOpen = false" class="rounded-lg px-3 py-2 hover:bg-purple-50">
                        Tenaga Pengajar
                    </a>
                    <Link href="/cek-pendaftaran-siswa" @click="mobileNavOpen = false" class="rounded-lg px-3 py-2 hover:bg-purple-50">
                        Cek Status Pendaftaran Siswa
                    </Link>
                    <Link href="/informasi-pendaftaran/cek" @click="mobileNavOpen = false" class="rounded-lg px-3 py-2 hover:bg-purple-50">
                        Cek Status Lamaran Tutor
                    </Link>
                    <Link
                        href="/daftar-siswa"
                        @click="mobileNavOpen = false"
                        class="mt-1 rounded-xl bg-purple-600 py-2.5 text-center text-white"
                    >
                        Daftar Bimbel Sekarang →
                    </Link>
                </div>
            </div>
        </header>

        <!-- HERO SECTION -->
        <section id="beranda" class="relative overflow-hidden border-b border-purple-100 bg-white py-12 sm:py-20">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 items-center gap-10 lg:grid-cols-12 lg:gap-12">
                    <div class="lg:col-span-7">
                        <span class="inline-flex items-center gap-2 rounded-full border border-purple-200 bg-purple-50 px-3 py-1 text-[11px] font-bold text-purple-800 sm:px-3.5 sm:py-1.5 sm:text-xs">
                            <span class="h-2 w-2 rounded-full bg-purple-600"></span>
                            Penerimaan Siswa Baru Semester Aktif Dibuka
                        </span>

                        <h1 class="mt-4 text-3xl leading-tight font-extrabold tracking-tight text-slate-900 sm:mt-5 sm:text-5xl">
                            Belajar Lebih Terarah Bersama
                            <span class="text-purple-600">Tutor Berpengalaman.</span>
                        </h1>

                        <p class="mt-4 max-w-2xl text-sm leading-relaxed text-slate-600 sm:text-base">
                            BimbelPro menghadirkan pendampingan belajar terstruktur untuk jenjang SD, SMP, SMA, hingga persiapan UTBK SNBT—dilengkapi portal materi digital, pemantauan absensi, dan laporan tagihan transparan untuk orang tua.
                        </p>

                        <div class="mt-7 flex flex-col gap-3 sm:mt-8 sm:flex-row sm:flex-wrap sm:items-center sm:gap-3.5">
                            <Link
                                href="/daftar-siswa"
                                class="w-full rounded-xl bg-purple-600 px-6 py-3.5 text-center text-sm font-bold text-white shadow-md transition hover:bg-purple-700 sm:w-auto"
                            >
                                Daftar Les Sekarang →
                            </Link>
                            <a
                                href="#daftar-tutor"
                                class="w-full rounded-xl border border-purple-200 bg-purple-50/70 px-6 py-3.5 text-center text-sm font-bold text-purple-900 transition hover:bg-purple-100 sm:w-auto"
                            >
                                Kenali Tutor Kami
                            </a>
                        </div>

                        <!-- STATISTIK -->
                        <div class="mt-8 grid grid-cols-3 gap-3 border-t border-slate-100 pt-6 sm:mt-10 sm:max-w-lg sm:gap-4 sm:pt-8">
                            <div>
                                <p class="text-xl font-extrabold text-slate-900 sm:text-3xl">
                                    {{ stats.activeStudents > 0 ? stats.activeStudents + '+' : '120+' }}
                                </p>
                                <p class="mt-0.5 text-[11px] font-semibold text-slate-500 sm:text-xs">Siswa Aktif</p>
                            </div>
                            <div>
                                <p class="text-xl font-extrabold text-purple-700 sm:text-3xl">
                                    {{ stats.activeTutors > 0 ? stats.activeTutors + '+' : '15+' }}
                                </p>
                                <p class="mt-0.5 text-[11px] font-semibold text-slate-500 sm:text-xs">Tutor Aktif</p>
                            </div>
                            <div>
                                <p class="text-xl font-extrabold text-indigo-600 sm:text-3xl">
                                    {{ stats.activeClassrooms }}
                                </p>
                                <p class="mt-0.5 text-[11px] font-semibold text-slate-500 sm:text-xs">Kelas Aktif</p>
                            </div>
                        </div>
                    </div>

                    <!-- KARTU KEUNGGULAN EKOSISTEM -->
                    <div class="lg:col-span-5">
                        <div class="rounded-3xl bg-[#260645] p-6 text-white shadow-xl sm:p-7">
                            <span class="rounded-full bg-white/15 px-3 py-1 text-[10px] font-bold tracking-wider text-purple-200 uppercase sm:text-[11px]">
                                Keunggulan BimbelPro
                            </span>
                            <h2 class="mt-3.5 text-lg font-extrabold sm:mt-4 sm:text-xl">
                                Satu Portal untuk Siswa, Tutor & Orang Tua
                            </h2>

                            <div class="mt-5 space-y-3.5 sm:mt-6 sm:space-y-4">
                                <div class="rounded-2xl bg-white/10 p-4">
                                    <p class="text-sm font-bold text-white">📚 Modul & Video Materi Terarsip</p>
                                    <p class="mt-1 text-xs leading-relaxed text-purple-200">
                                        Siswa dapat mengunduh rangkuman PDF dan menonton ulang rekaman pembahasan materi kapan saja.
                                    </p>
                                </div>
                                <div class="rounded-2xl bg-white/10 p-4">
                                    <p class="text-sm font-bold text-white">✓ Jurnal Kehadiran Real-Time</p>
                                    <p class="mt-1 text-xs leading-relaxed text-purple-200">
                                        Setiap pertemuan tercatat rapi lengkap dengan ringkasan topik yang dipelajari hari itu.
                                    </p>
                                </div>
                                <div class="rounded-2xl bg-white/10 p-4">
                                    <p class="text-sm font-bold text-white">💬 Notifikasi Tagihan ke WhatsApp Wali</p>
                                    <p class="mt-1 text-xs leading-relaxed text-purple-200">
                                        Rincian SPP bulanan dikirimkan langsung dan transparan kepada orang tua murid.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- PROGRAM KELAS & BIAYA -->
        <section id="program-kelas" class="py-12 sm:py-20">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="mb-8 flex flex-col justify-between gap-3 sm:mb-10 sm:flex-row sm:items-end">
                    <div>
                        <span class="text-xs font-extrabold tracking-wider text-purple-700 uppercase">
                            Pilihan Program Belajar
                        </span>
                        <h2 class="mt-1 text-2xl font-extrabold text-slate-900 sm:text-3xl">
                            Kelas Aktif & Biaya Bulanan
                        </h2>
                        <p class="mt-1.5 max-w-2xl text-sm text-slate-600">
                            Pilih program belajar yang sesuai dengan jenjang pendidikan dan target akademik Anda.
                        </p>
                    </div>
                    <Link
                        href="/cek-pendaftaran-siswa"
                        class="text-xs font-extrabold text-purple-700 hover:underline"
                    >
                        Sudah mendaftar? Cek status pendaftaran →
                    </Link>
                </div>

                <div v-if="classrooms.length > 0" class="grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-3 lg:gap-6">
                    <div
                        v-for="cls in classrooms"
                        :key="cls.id"
                        class="flex flex-col justify-between rounded-2xl border border-purple-100 bg-white p-5 shadow-sm transition hover:border-purple-300 sm:p-6"
                    >
                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-1.5">
                                    <span class="rounded-lg bg-purple-100 px-2.5 py-1 text-xs font-extrabold text-purple-800">
                                        {{ cls.grade_level }}
                                    </span>
                                    <span
                                        v-if="cls.level"
                                        class="rounded-lg bg-indigo-50 px-2.5 py-1 text-xs font-bold text-indigo-700"
                                    >
                                        {{ cls.level }}
                                    </span>
                                </div>
                                <span class="text-xs font-semibold text-slate-500">
                                    Sisa {{ Math.max(cls.capacity - cls.students_count, 0) }} kursi
                                </span>
                            </div>

                            <h3 class="mt-3 text-lg font-extrabold text-slate-900">{{ cls.name }}</h3>
                            <p class="text-xs font-semibold text-purple-700">Mapel: {{ cls.subject }}</p>

                            <!-- TUTOR PENGAMPU -->
                            <div v-if="cls.tutor" class="mt-4 flex items-center gap-2.5 rounded-xl bg-slate-50 p-2.5">
                                <div class="flex h-8 w-8 shrink-0 items-center justify-center overflow-hidden rounded-full bg-purple-600 text-xs font-bold text-white">
                                    <img
                                        v-if="cls.tutor.avatar"
                                        :src="`/storage/${cls.tutor.avatar}`"
                                        :alt="cls.tutor.name"
                                        class="h-full w-full object-cover"
                                    />
                                    <span v-else>{{ getInitials(cls.tutor.name) }}</span>
                                </div>
                                <div class="min-w-0">
                                    <p class="text-[10px] font-bold text-slate-400 uppercase">Tutor Pengampu</p>
                                    <p class="truncate text-xs font-bold text-slate-800">{{ cls.tutor.name }}</p>
                                </div>
                            </div>

                            <!-- JADWAL -->
                            <div v-if="cls.schedules.length > 0" class="mt-3 flex flex-wrap gap-1.5">
                                <span
                                    v-for="sch in cls.schedules"
                                    :key="sch.id"
                                    class="rounded-md bg-purple-50 px-2 py-1 text-[11px] font-semibold text-purple-900"
                                >
                                    {{ sch.day }}, {{ sch.start_time }}–{{ sch.end_time }}
                                </span>
                            </div>
                        </div>

                        <div class="mt-6 border-t border-slate-100 pt-4">
                            <div class="mb-3 flex items-baseline justify-between">
                                <span class="text-xs text-slate-500">Biaya SPP</span>
                                <div>
                                    <span class="text-lg font-extrabold text-slate-900">
                                        {{ formatRupiah(cls.monthly_fee) }}
                                    </span>
                                    <span class="text-xs text-slate-500"> / bulan</span>
                                </div>
                            </div>

                            <Link
                                :href="`/daftar-siswa?classroom_id=${cls.id}`"
                                class="block w-full rounded-xl bg-purple-600 py-2.5 text-center text-xs font-bold text-white transition hover:bg-purple-700"
                            >
                                Daftar Kelas Ini →
                            </Link>
                        </div>
                    </div>
                </div>

                <div v-else class="rounded-2xl border border-purple-100 bg-white p-10 text-center text-sm text-slate-400">
                    Program kelas aktif sedang diperbarui oleh Admin.
                </div>
            </div>
        </section>

        <!-- ETALASE TENAGA PENGAJAR (TUTOR AKTIF) -->
        <section id="daftar-tutor" class="border-t border-purple-100 bg-white py-12 sm:py-20">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="mb-8 flex flex-col justify-between gap-4 sm:mb-10 sm:flex-row sm:items-end">
                    <div>
                        <span class="text-xs font-extrabold tracking-wider text-purple-700 uppercase">
                            Profil Pengajar BimbelPro
                        </span>
                        <h2 class="mt-1 text-2xl font-extrabold text-slate-900 sm:text-3xl">
                            Kenali Tutor Berpengalaman Kami
                        </h2>
                        <p class="mt-1.5 max-w-2xl text-sm text-slate-600">
                            Setiap pengajar di BimbelPro telah melalui seleksi kompetensi akademik dan siap membimbing siswa memahami konsep secara mendalam.
                        </p>
                    </div>

                    <Link
                        href="/daftar-tutor"
                        class="w-fit rounded-xl border border-purple-200 bg-purple-50 px-4 py-2.5 text-xs font-bold text-purple-900 transition hover:bg-purple-100"
                    >
                        Bergabung Jadi Pengajar →
                    </Link>
                </div>

                <div v-if="tutors.length > 0" class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3 lg:gap-6">
                    <div
                        v-for="tutor in tutors"
                        :key="tutor.id"
                        class="overflow-hidden rounded-2xl border border-purple-100 bg-[#FAF8FF] shadow-sm transition hover:border-purple-300"
                    >
                        <!-- HEADER KARTU TUTOR -->
                        <div class="bg-[#260645] p-5 text-white">
                            <div class="flex items-center gap-3.5 sm:gap-4">
                                <div class="flex h-14 w-14 shrink-0 items-center justify-center overflow-hidden rounded-2xl bg-purple-600 text-base font-extrabold text-white ring-2 ring-white/25 sm:h-16 sm:w-16 sm:text-lg">
                                    <img
                                        v-if="tutor.avatar"
                                        :src="`/storage/${tutor.avatar}`"
                                        :alt="tutor.name"
                                        class="h-full w-full object-cover"
                                    />
                                    <span v-else>{{ getInitials(tutor.name) }}</span>
                                </div>

                                <div class="min-w-0">
                                    <span class="inline-block rounded-md bg-emerald-500/20 px-2 py-0.5 text-[10px] font-bold text-emerald-300">
                                        Tutor Aktif
                                    </span>
                                    <h3 class="mt-1 truncate text-base font-extrabold text-white">
                                        {{ tutor.name }}
                                    </h3>
                                    <p class="truncate text-xs text-purple-200">
                                        {{ tutor.tutor_application?.subject_specialization ?? 'Pengajar Akademik' }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- DETAIL KUALIFIKASI & KELAS DIAMPU -->
                        <div class="space-y-3 p-5">
                            <div class="rounded-xl border border-purple-100 bg-white p-3">
                                <span class="block text-[10px] font-bold tracking-wider text-slate-400 uppercase">
                                    Latar Belakang Pendidikan
                                </span>
                                <p class="mt-0.5 text-xs font-bold text-slate-800">
                                    {{ tutor.tutor_application?.education ?? 'Sarjana Pendidikan / Sains' }}
                                </p>
                            </div>

                            <div class="rounded-xl border border-purple-100 bg-white p-3">
                                <span class="block text-[10px] font-bold tracking-wider text-slate-400 uppercase">
                                    Pengalaman Mengajar
                                </span>
                                <p class="mt-0.5 text-xs font-bold text-slate-800">
                                    {{ tutor.tutor_application?.experience_years ?? 'Berpengalaman membimbing siswa' }}
                                </p>
                            </div>

                            <div>
                                <span class="mb-1.5 block text-[10px] font-bold tracking-wider text-slate-500 uppercase">
                                    Kelas yang Diampu
                                </span>
                                <div v-if="tutor.classrooms.length > 0" class="flex flex-wrap gap-1.5">
                                    <span
                                        v-for="cls in tutor.classrooms"
                                        :key="cls.id"
                                        class="rounded-lg bg-purple-100 px-2.5 py-1 text-[11px] font-bold text-purple-900"
                                    >
                                        {{ cls.name }}
                                    </span>
                                </div>
                                <p v-else class="text-xs text-slate-400">
                                    Menyiapkan kelas semester baru
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <div v-else class="rounded-2xl border border-purple-100 bg-[#FAF8FF] p-10 text-center text-sm text-slate-400">
                    Daftar pengajar aktif akan segera ditampilkan di sini.
                </div>
            </div>
        </section>

        <!-- BANNER AJAKAN PENDAFTARAN SISWA & TUTOR -->
        <section class="py-12 sm:py-16">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                    <!-- KARTU CALON SISWA -->
                    <div class="rounded-3xl bg-[#260645] p-6 text-white shadow-lg sm:p-8">
                        <span class="rounded-full bg-purple-500/30 px-3 py-1 text-xs font-bold text-purple-200">
                            Untuk Siswa & Orang Tua
                        </span>
                        <h3 class="mt-4 text-xl font-extrabold sm:text-2xl">
                            Siap Meningkatkan Prestasi Akademik?
                        </h3>
                        <p class="mt-2 text-sm leading-relaxed text-purple-200">
                            Daftarkan diri secara online dalam 2 menit. Setelah diverifikasi Admin, akun Portal Belajar Anda langsung aktif.
                        </p>
                        <div class="mt-6 flex flex-col gap-3 sm:flex-row sm:flex-wrap">
                            <Link
                                href="/daftar-siswa"
                                class="rounded-xl bg-purple-600 px-5 py-3 text-center text-xs font-bold text-white transition hover:bg-purple-500"
                            >
                                Isi Formulir Pendaftaran Siswa →
                            </Link>
                            <Link
                                href="/cek-pendaftaran-siswa"
                                class="rounded-xl border border-white/20 bg-white/10 px-5 py-3 text-center text-xs font-bold text-white transition hover:bg-white/20"
                            >
                                Cek Status Pendaftaran
                            </Link>
                        </div>
                    </div>

                    <!-- KARTU CALON TUTOR -->
                    <div class="rounded-3xl border border-purple-200 bg-white p-6 shadow-sm sm:p-8">
                        <span class="rounded-full bg-purple-100 px-3 py-1 text-xs font-bold text-purple-800">
                            Karier Tenaga Pengajar
                        </span>
                        <h3 class="mt-4 text-xl font-extrabold text-slate-900 sm:text-2xl">
                            Punya Passion Mengajar & Membimbing?
                        </h3>
                        <p class="mt-2 text-sm leading-relaxed text-slate-600">
                            Bergabunglah menjadi bagian dari tim Tutor BimbelPro. Ajukan lamaran lengkap dengan CV dan pantau proses seleksinya secara online.
                        </p>
                        <div class="mt-6 flex flex-col gap-3 sm:flex-row sm:flex-wrap">
                            <Link
                                href="/daftar-tutor"
                                class="rounded-xl bg-slate-900 px-5 py-3 text-center text-xs font-bold text-white transition hover:bg-slate-800"
                            >
                                Daftar Jadi Calon Tutor →
                            </Link>
                            <Link
                                href="/informasi-pendaftaran/cek"
                                class="rounded-xl border border-slate-200 px-5 py-3 text-center text-xs font-bold text-slate-700 transition hover:bg-slate-50"
                            >
                                Cek Status Lamaran Tutor
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- FOOTER -->
        <footer class="border-t border-purple-100 bg-white py-8 px-4 text-center text-xs text-slate-500">
            © 2026 BimbelPro Management System · Sistem Informasi Bimbingan Belajar Terpadu
        </footer>
    </div>
</template>