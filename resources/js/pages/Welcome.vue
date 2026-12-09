<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';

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

const props = defineProps<{
    tutors: TutorItem[];
    classrooms: ClassroomItem[];
    stats: {
        activeStudents: number;
        activeTutors: number;
        activeClassrooms: number;
    };
}>();

const mobileNavOpen = ref(false);
const isScrolled = ref(false);
const selectedGradeFilter = ref('Semua');
let revealObserver: IntersectionObserver | null = null;

const gradeFilters = computed(() => {
    const levels = new Set<string>(['Semua']);
    props.classrooms.forEach((cls) => {
        if (cls.grade_level) {
            levels.add(cls.grade_level);
        }
    });
    if (levels.size === 1) {
        return ['Semua', 'SD', 'SMP', 'SMA', 'UTBK'];
    }
    return Array.from(levels);
});

const filteredClassrooms = computed(() => {
    if (selectedGradeFilter.value === 'Semua') {
        return props.classrooms;
    }
    return props.classrooms.filter(
        (cls) =>
            cls.grade_level?.toLowerCase() === selectedGradeFilter.value.toLowerCase() ||
            cls.name?.toLowerCase().includes(selectedGradeFilter.value.toLowerCase()),
    );
});

const heroSchedulePreview = computed(() => {
    const firstClass = props.classrooms[0];
    if (!firstClass) {
        return {
            time: '15:45',
            subtitle: 'Fisika Master • Kelas Intensif',
        };
    }
    const firstSchedule = firstClass.schedules[0];
    return {
        time: firstSchedule?.start_time ? firstSchedule.start_time.slice(0, 5) : '15:45',
        subtitle: `${firstClass.subject}${firstClass.tutor?.name ? ' • ' + firstClass.tutor.name : ''}`,
    };
});

function getClassroomCover(cls: ClassroomItem, index: number): string {
    const text = `${cls.name} ${cls.subject} ${cls.grade_level}`.toLowerCase();
    if (text.includes('kimia') || text.includes('biologi') || text.includes('ipa') || text.includes('sains')) {
        return '/images/welcome/class-science.jpg';
    }
    if (text.includes('fisika') || text.includes('matematika') || text.includes('kalkulus') || text.includes('coding')) {
        return '/images/welcome/class-physics.jpg';
    }
    if (text.includes('utbk') || text.includes('snbt') || text.includes('unggulan') || text.includes('intensif')) {
        return '/images/welcome/class-utbk.jpg';
    }
    const covers = [
        '/images/welcome/class-science.jpg',
        '/images/welcome/class-physics.jpg',
        '/images/welcome/class-utbk.jpg',
    ];
    return covers[index % covers.length];
}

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

function handleScroll() {
    isScrolled.value = window.scrollY > 24;
}

function observeRevealElements(forceVisible = false) {
    const revealElements = document.querySelectorAll<HTMLElement>('[data-reveal]:not(.is-visible)');
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (forceVisible || prefersReducedMotion || !('IntersectionObserver' in window)) {
        revealElements.forEach((el) => el.classList.add('is-visible'));
        return;
    }

    revealElements.forEach((el) => revealObserver?.observe(el));
}

watch(selectedGradeFilter, async () => {
    await nextTick();
    observeRevealElements(true);
});

onMounted(() => {
    window.addEventListener('scroll', handleScroll, { passive: true });
    handleScroll();

    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (!prefersReducedMotion && 'IntersectionObserver' in window) {
        revealObserver = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        revealObserver?.unobserve(entry.target);
                    }
                });
            },
            {
                threshold: 0.1,
                rootMargin: '0px 0px -30px 0px',
            },
        );
    }

    observeRevealElements();
});

onUnmounted(() => {
    window.removeEventListener('scroll', handleScroll);
    revealObserver?.disconnect();
});
</script>

<template>
    <Head title="BimbelPro - Bimbingan Belajar Terpadu & Terarah" />

    <div class="relative min-h-screen overflow-x-clip bg-[#FAF8FF] font-['Plus_Jakarta_Sans'] text-slate-800 selection:bg-purple-600 selection:text-white">
        <!-- FLOATING LIQUID GLASS NAVBAR -->
        <div class="pointer-events-none fixed inset-x-0 top-3 z-50 mx-auto max-w-7xl px-3 sm:top-4 sm:px-6 lg:px-8">
            <header class="pointer-events-auto">
                <div
                    class="relative rounded-2xl border px-4 py-2.5 backdrop-blur-2xl backdrop-saturate-150 transition-all duration-300 sm:px-6 sm:py-3"
                    :class="
                        isScrolled
                            ? 'border-white/95 bg-white/82 shadow-[0_16px_45px_-8px_rgba(38,6,69,0.22),inset_0_1px_1px_rgba(255,255,255,1)]'
                            : 'border-white/75 bg-white/72 shadow-[0_10px_35px_-5px_rgba(20,5,45,0.25),inset_0_1px_1px_rgba(255,255,255,0.95)]'
                    "
                >
                    <div class="pointer-events-none absolute inset-x-8 top-0 h-px bg-gradient-to-r from-transparent via-white to-transparent opacity-90"></div>

                    <div class="flex items-center justify-between gap-4">
                        <!-- BRAND -->
                        <Link href="/" class="group flex items-center gap-2.5 sm:gap-3">
                            <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-gradient-to-br from-[#260645] via-purple-700 to-indigo-600 text-white shadow-md shadow-purple-600/25 transition-transform duration-300 group-hover:scale-105 sm:h-10 sm:w-10">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="m2 10 10-6 10 6-10 6-10-6Z" />
                                    <path d="M6 12.5v4.5c3.5 3 8.5 3 12 0v-4.5" />
                                </svg>
                            </div>
                            <div>
                                <span class="text-lg font-extrabold tracking-tight text-slate-900 sm:text-xl">
                                    Bimbel<span class="bg-gradient-to-r from-purple-600 to-indigo-600 bg-clip-text text-transparent">Pro</span>
                                </span>
                                <span class="hidden text-[9px] font-bold tracking-[2px] text-purple-700/80 uppercase sm:block">
                                    Learning Ecosystem
                                </span>
                            </div>
                        </Link>

                        <!-- MENU DESKTOP -->
                        <nav class="hidden items-center gap-6 text-xs font-bold text-slate-700 lg:flex">
                            <a href="#beranda" class="transition hover:text-purple-700">
                                Beranda
                            </a>
                            <a href="#program-kelas" class="transition hover:text-purple-700">
                                Program & Biaya
                            </a>
                            <a href="#daftar-tutor" class="transition hover:text-purple-700">
                                Tenaga Pengajar
                            </a>
                            <Link href="/cek-pendaftaran-siswa" class="transition hover:text-purple-700">
                                Cek Status Siswa
                            </Link>
                            <Link href="/informasi-pendaftaran/cek" class="transition hover:text-purple-700">
                                Cek Status Tutor
                            </Link>
                        </nav>

                        <!-- AKSI KANAN & TOMBOL HAMBURGER HP -->
                        <div class="flex items-center gap-2.5">
                            <Link
                                href="/daftar-siswa"
                                class="hidden rounded-xl bg-gradient-to-r from-purple-600 to-indigo-600 px-4 py-2.5 text-xs font-bold text-white shadow-md shadow-purple-500/25 transition hover:-translate-y-0.5 hover:shadow-lg hover:shadow-purple-500/30 sm:inline-block"
                            >
                                Daftar Bimbel
                            </Link>
                            <Link
                                v-if="$page.props.auth?.user"
                                href="/dashboard"
                                class="px-3 py-2 text-xs font-bold text-purple-900 transition hover:text-purple-600 sm:px-3.5"
                            >
                                Dashboard →
                            </Link>
                            <Link
                                v-else
                                href="/login"
                                class="px-3 py-2 text-xs font-bold text-slate-800 transition hover:text-purple-700 sm:px-3.5"
                            >
                                Masuk →
                            </Link>

                            <!-- TOMBOL MENU HP -->
                            <button
                                type="button"
                                @click="mobileNavOpen = !mobileNavOpen"
                                aria-label="Menu navigasi"
                                class="flex h-9 w-9 items-center justify-center rounded-xl border border-purple-200/80 bg-white/85 text-purple-900 shadow-xs backdrop-blur-md transition hover:bg-purple-50 lg:hidden"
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
                </div>

                <!-- DROPDOWN MENU HP (LIQUID GLASS) -->
                <div
                    v-if="mobileNavOpen"
                    class="mt-2 rounded-2xl border border-white/85 bg-white/90 px-4 py-4 shadow-xl shadow-purple-900/15 backdrop-blur-2xl backdrop-saturate-150 lg:hidden"
                >
                    <div class="flex flex-col space-y-1.5 text-xs font-bold text-slate-700">
                        <a href="#beranda" @click="mobileNavOpen = false" class="rounded-xl px-3.5 py-2.5 transition hover:bg-purple-50 hover:text-purple-700">
                            Beranda
                        </a>
                        <a href="#program-kelas" @click="mobileNavOpen = false" class="rounded-xl px-3.5 py-2.5 transition hover:bg-purple-50 hover:text-purple-700">
                            Program & Biaya
                        </a>
                        <a href="#daftar-tutor" @click="mobileNavOpen = false" class="rounded-xl px-3.5 py-2.5 transition hover:bg-purple-50 hover:text-purple-700">
                            Tenaga Pengajar
                        </a>
                        <Link href="/cek-pendaftaran-siswa" @click="mobileNavOpen = false" class="rounded-xl px-3.5 py-2.5 transition hover:bg-purple-50 hover:text-purple-700">
                            Cek Status Pendaftaran Siswa
                        </Link>
                        <Link href="/informasi-pendaftaran/cek" @click="mobileNavOpen = false" class="rounded-xl px-3.5 py-2.5 transition hover:bg-purple-50 hover:text-purple-700">
                            Cek Status Lamaran Tutor
                        </Link>
                        <Link
                            href="/daftar-siswa"
                            @click="mobileNavOpen = false"
                            class="mt-2 rounded-xl bg-gradient-to-r from-purple-600 to-indigo-600 py-3 text-center text-white shadow-md shadow-purple-500/20"
                        >
                            Daftar Bimbel Sekarang →
                        </Link>
                    </div>
                </div>
            </header>
        </div>

        <!-- HERO SECTION (DEEP VIOLET GRADIENT SESUAI REFERENSI) -->
        <section
            id="beranda"
            class="relative overflow-hidden bg-gradient-to-br from-[#1f053a] via-[#3d1177] to-[#2a0b58] pt-28 pb-24 text-white sm:pt-32 sm:pb-28"
        >
            <!-- Ambient Glowing Orbs -->
            <div class="pointer-events-none absolute inset-0 overflow-hidden">
                <div class="animate-float-slow absolute -top-24 -left-24 h-96 w-96 rounded-full bg-purple-500/25 blur-3xl"></div>
                <div class="animate-float-slower absolute top-20 right-0 h-[420px] w-[420px] rounded-full bg-indigo-500/25 blur-3xl"></div>
                <div class="animate-float-slow absolute bottom-0 left-1/3 h-72 w-72 rounded-full bg-fuchsia-500/15 blur-3xl"></div>
            </div>

            <div class="relative z-10 mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 items-center gap-12 lg:grid-cols-12 lg:gap-10">
                    <!-- HERO LEFT -->
                    <div class="lg:col-span-6" data-reveal>
                        <span class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3.5 py-1.5 text-[11px] font-bold text-purple-100 shadow-xs backdrop-blur-md sm:text-xs">
                            <span class="relative flex h-2 w-2">
                                <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-amber-300 opacity-75"></span>
                                <span class="relative inline-flex h-2 w-2 rounded-full bg-amber-300"></span>
                            </span>
                            Penerimaan Siswa Baru Semester Aktif Dibuka
                        </span>

                        <h1 class="mt-5 text-3xl leading-[1.12] font-extrabold tracking-tight text-white sm:mt-6 sm:text-5xl">
                            Belajar Lebih Terarah Bersama
                            <span class="block text-amber-300">Tutor Berpengalaman.</span>
                        </h1>

                        <p class="mt-4 max-w-xl text-sm leading-relaxed text-purple-100/85 sm:mt-5 sm:text-base">
                            BimbelPro menghadirkan pendampingan belajar terstruktur untuk jenjang SD, SMP, SMA, hingga persiapan UTBK SNBT—dilengkapi portal materi digital, pemantauan absensi, dan laporan tagihan transparan untuk orang tua.
                        </p>

                        <div class="mt-7 flex flex-col gap-3 sm:mt-8 sm:flex-row sm:flex-wrap sm:items-center sm:gap-3.5">
                            <Link
                                href="/daftar-siswa"
                                class="w-full rounded-xl bg-gradient-to-r from-purple-500 to-indigo-500 px-6 py-3.5 text-center text-sm font-bold text-white shadow-lg shadow-purple-950/40 ring-1 ring-white/20 transition hover:-translate-y-0.5 hover:brightness-110 sm:w-auto"
                            >
                                Daftar Les Sekarang →
                            </Link>
                            <a
                                href="#daftar-tutor"
                                class="w-full rounded-xl bg-white px-6 py-3.5 text-center text-sm font-bold text-[#260645] shadow-md transition hover:-translate-y-0.5 hover:bg-purple-50 sm:w-auto"
                            >
                                Kenali Tutor Kami
                            </a>
                        </div>

                        <!-- 3 GLASS STAT CARDS -->
                        <div class="mt-8 grid max-w-md grid-cols-3 gap-3 sm:mt-10 sm:gap-4">
                            <div class="rounded-2xl border border-white/15 bg-white/10 p-3.5 backdrop-blur-md transition hover:bg-white/15 sm:p-4">
                                <p class="text-xl font-extrabold text-white sm:text-2xl">
                                    {{ stats.activeStudents > 0 ? stats.activeStudents + '+' : '10+' }}
                                </p>
                                <p class="mt-0.5 text-[11px] font-medium text-purple-200">Siswa Aktif</p>
                            </div>
                            <div class="rounded-2xl border border-white/15 bg-white/10 p-3.5 backdrop-blur-md transition hover:bg-white/15 sm:p-4">
                                <p class="text-xl font-extrabold text-white sm:text-2xl">
                                    {{ stats.activeTutors > 0 ? stats.activeTutors + '+' : '5+' }}
                                </p>
                                <p class="mt-0.5 text-[11px] font-medium text-purple-200">Tutor Aktif</p>
                            </div>
                            <div class="rounded-2xl border border-white/15 bg-white/10 p-3.5 backdrop-blur-md transition hover:bg-white/15 sm:p-4">
                                <p class="text-xl font-extrabold text-white sm:text-2xl">
                                    {{ stats.activeClassrooms }}
                                </p>
                                <p class="mt-0.5 text-[11px] font-medium text-purple-200">Kelas Aktif</p>
                            </div>
                        </div>
                    </div>

                    <!-- HERO RIGHT (PHOTO + FLOATING INTERACTIVE GLASS WIDGETS) -->
                    <div class="lg:col-span-6" data-reveal style="transition-delay: 140ms">
                        <div class="relative mx-auto max-w-lg lg:max-w-none">
                            <!-- Main Photo Frame -->
                            <div class="group relative overflow-hidden rounded-3xl border border-white/25 bg-purple-950/40 p-2 shadow-2xl shadow-black/40 backdrop-blur-md">
                                <img
                                    src="/images/welcome/hero-student.jpg"
                                    alt="Siswa BimbelPro belajar interaktif bersama tutor"
                                    class="h-[300px] w-full rounded-2xl object-cover object-center transition duration-700 group-hover:scale-[1.03] sm:h-[370px]"
                                />
                                <div class="pointer-events-none absolute inset-2 rounded-2xl bg-gradient-to-t from-[#1f053a]/55 via-transparent to-transparent"></div>
                            </div>

                            <!-- FLOATING GLASS CARD: TOP LEFT (PROGRESS) -->
                            <div class="animate-float-slow absolute -top-4 left-2 z-20 w-52 rounded-2xl border border-white/80 bg-white/88 p-3.5 text-slate-800 shadow-xl shadow-purple-950/25 backdrop-blur-xl sm:-left-6 sm:w-60 sm:p-4">
                                <div class="flex items-center justify-between text-xs font-bold">
                                    <span class="text-slate-500">Your Progress:</span>
                                    <span class="font-extrabold text-amber-500">78%</span>
                                </div>
                                <div class="mt-2 h-2 w-full overflow-hidden rounded-full bg-purple-100">
                                    <div class="h-full w-[78%] rounded-full bg-gradient-to-r from-purple-600 via-violet-500 to-amber-400"></div>
                                </div>
                                <p class="mt-2 text-[11px] font-bold text-slate-700">UTBK SNBT Preparation</p>
                            </div>

                            <!-- FLOATING GLASS PILL: TOP RIGHT (VERIFIED) -->
                            <div class="animate-float-slower absolute top-6 right-2 z-20 inline-flex items-center gap-2 rounded-full border border-white/80 bg-white/90 px-3.5 py-2 text-[11px] font-extrabold text-slate-800 shadow-lg shadow-purple-950/20 backdrop-blur-xl sm:-right-4">
                                <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                                Tutor Pilihan • Verified
                            </div>

                            <!-- FLOATING GLASS CARD: BOTTOM RIGHT (JADWAL HARI INI) -->
                            <div class="animate-float-slow absolute -bottom-4 right-2 z-20 w-60 rounded-2xl border border-white/80 bg-white/92 p-3.5 text-slate-800 shadow-xl shadow-purple-950/25 backdrop-blur-xl sm:-right-5 sm:w-68 sm:p-4">
                                <div class="flex items-center justify-between gap-3">
                                    <span class="text-[11px] font-bold text-slate-500">Jadwal Hari Ini:</span>
                                    <span class="text-base font-extrabold text-purple-700 sm:text-lg">{{ heroSchedulePreview.time }}</span>
                                </div>
                                <p class="mt-1 truncate text-xs font-bold text-slate-900">
                                    {{ heroSchedulePreview.subtitle }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- 4 FEATURE CARDS STRIP (OVERLAPPING HERO) -->
        <section class="relative z-20 -mt-12 px-4 sm:px-6 lg:px-8">
            <div class="mx-auto max-w-7xl">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div
                        data-reveal
                        class="group flex items-start gap-3.5 rounded-2xl border border-purple-100 bg-white p-4 shadow-lg shadow-purple-900/5 transition duration-300 hover:-translate-y-1 hover:border-purple-300 hover:shadow-xl hover:shadow-purple-500/10"
                    >
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-purple-100 text-purple-700 transition group-hover:bg-purple-600 group-hover:text-white">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-xs font-extrabold text-slate-900 sm:text-sm">Pembelajaran Terstruktur</h3>
                            <p class="mt-0.5 text-[11px] leading-relaxed text-slate-500">
                                Materi & latihan lengkap jenjang SD, SMP, SMA, UTBK
                            </p>
                        </div>
                    </div>

                    <div
                        data-reveal
                        style="transition-delay: 80ms"
                        class="group flex items-start gap-3.5 rounded-2xl border border-purple-100 bg-white p-4 shadow-lg shadow-purple-900/5 transition duration-300 hover:-translate-y-1 hover:border-purple-300 hover:shadow-xl hover:shadow-purple-500/10"
                    >
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-purple-100 text-purple-700 transition group-hover:bg-purple-600 group-hover:text-white">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                                <circle cx="9" cy="7" r="4" />
                                <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
                                <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-xs font-extrabold text-slate-900 sm:text-sm">Tutor Berpengalaman</h3>
                            <p class="mt-0.5 text-[11px] leading-relaxed text-slate-500">
                                Belajar langsung dari pengajar terbaik & terseleksi
                            </p>
                        </div>
                    </div>

                    <div
                        data-reveal
                        style="transition-delay: 160ms"
                        class="group flex items-start gap-3.5 rounded-2xl border border-purple-100 bg-white p-4 shadow-lg shadow-purple-900/5 transition duration-300 hover:-translate-y-1 hover:border-purple-300 hover:shadow-xl hover:shadow-purple-500/10"
                    >
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-purple-100 text-purple-700 transition group-hover:bg-purple-600 group-hover:text-white">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                                <polyline points="22 4 12 14.01 9 11.01" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-xs font-extrabold text-slate-900 sm:text-sm">Presensi & Jurnal Real-Time</h3>
                            <p class="mt-0.5 text-[11px] leading-relaxed text-slate-500">
                                Kehadiran & topik pembahasan tercatat transparan
                            </p>
                        </div>
                    </div>

                    <div
                        data-reveal
                        style="transition-delay: 240ms"
                        class="group flex items-start gap-3.5 rounded-2xl border border-purple-100 bg-white p-4 shadow-lg shadow-purple-900/5 transition duration-300 hover:-translate-y-1 hover:border-purple-300 hover:shadow-xl hover:shadow-purple-500/10"
                    >
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-purple-100 text-purple-700 transition group-hover:bg-purple-600 group-hover:text-white">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-xs font-extrabold text-slate-900 sm:text-sm">Notifikasi WhatsApp Wali</h3>
                            <p class="mt-0.5 text-[11px] leading-relaxed text-slate-500">
                                Laporan SPP & perkembangan belajar secara berkala
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ABOUT BIMBELPRO SECTION -->
        <section class="py-16 sm:py-20">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 items-center gap-8 rounded-3xl border border-purple-100 bg-white p-6 shadow-sm sm:p-8 lg:grid-cols-12 lg:gap-10">
                    <!-- Foto Mentoring -->
                    <div class="lg:col-span-5" data-reveal>
                        <div class="group overflow-hidden rounded-2xl border border-purple-100 shadow-md">
                            <img
                                src="/images/welcome/about-mentoring.jpg"
                                alt="Suasana pendampingan belajar di BimbelPro"
                                class="h-64 w-full object-cover transition duration-700 group-hover:scale-105 sm:h-72"
                            />
                        </div>
                    </div>

                    <!-- Penjelasan About -->
                    <div class="lg:col-span-5" data-reveal style="transition-delay: 100ms">
                        <span class="text-[11px] font-extrabold tracking-widest text-purple-700 uppercase">
                            About BimbelPro
                        </span>
                        <h2 class="mt-2 text-2xl leading-tight font-extrabold tracking-tight text-slate-900 sm:text-3xl">
                            Satu Portal untuk Siswa, Tutor & Orang Tua
                        </h2>
                        <p class="mt-3 text-xs leading-relaxed text-slate-600 sm:text-sm">
                            BimbelPro menghadirkan ekosistem manajemen bimbingan belajar terpadu—mulai dari modul & video materi terarsip, pencatatan absensi pertemuan, pemantauan nilai rapor, hingga transparansi tagihan SPP bulanan dalam satu platform modern.
                        </p>
                        <div class="mt-6 flex flex-wrap items-center gap-3">
                            <a
                                href="#program-kelas"
                                class="inline-flex items-center gap-2 rounded-xl border border-purple-200 bg-purple-50 px-5 py-2.5 text-xs font-extrabold text-purple-900 transition hover:bg-purple-100"
                            >
                                Pelajari Selengkapnya →
                            </a>
                        </div>
                    </div>

                    <!-- 4 Stacked Stat Pills -->
                    <div class="grid grid-cols-2 gap-3 lg:col-span-2 lg:grid-cols-1" data-reveal style="transition-delay: 180ms">
                        <div class="rounded-2xl bg-gradient-to-br from-[#260645] to-[#3f117a] p-4 text-white shadow-md">
                            <p class="text-xl font-extrabold">{{ stats.activeStudents > 0 ? stats.activeStudents + '+' : '10+' }}</p>
                            <p class="text-[11px] font-medium text-purple-200">Siswa Aktif</p>
                        </div>
                        <div class="rounded-2xl bg-gradient-to-br from-[#260645] to-[#3f117a] p-4 text-white shadow-md">
                            <p class="text-xl font-extrabold">{{ stats.activeTutors > 0 ? stats.activeTutors + '+' : '5+' }}</p>
                            <p class="text-[11px] font-medium text-purple-200">Tutor Berpengalaman</p>
                        </div>
                        <div class="rounded-2xl bg-gradient-to-br from-[#260645] to-[#3f117a] p-4 text-white shadow-md">
                            <p class="text-xl font-extrabold">{{ stats.activeClassrooms > 0 ? stats.activeClassrooms + '+' : '4+' }}</p>
                            <p class="text-[11px] font-medium text-purple-200">Program Kelas</p>
                        </div>
                        <div class="rounded-2xl bg-gradient-to-br from-[#260645] to-[#3f117a] p-4 text-white shadow-md">
                            <p class="text-xl font-extrabold">100%</p>
                            <p class="text-[11px] font-medium text-purple-200">Pendampingan Terarah</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- PROGRAM KELAS & BIAYA -->
        <section id="program-kelas" class="py-10 sm:py-16">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="mb-6 flex flex-col justify-between gap-4 sm:mb-8 sm:flex-row sm:items-end" data-reveal>
                    <div>
                        <span class="text-[11px] font-extrabold tracking-widest text-purple-700 uppercase">
                            Pilihan Program Belajar
                        </span>
                        <h2 class="mt-1.5 text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">
                            Kelas Aktif & Biaya Bulanan
                        </h2>
                        <p class="mt-1.5 max-w-2xl text-sm text-slate-600">
                            Pilih program belajar yang sesuai dengan jenjang pendidikan dan target akademik Anda.
                        </p>
                    </div>
                    <Link
                        href="/cek-pendaftaran-siswa"
                        class="inline-flex w-fit items-center gap-1.5 rounded-xl border border-purple-200 bg-white px-4 py-2 text-xs font-extrabold text-purple-700 shadow-xs transition hover:bg-purple-50"
                    >
                        Sudah mendaftar? Cek status pendaftaran →
                    </Link>
                </div>

                <!-- INTERACTIVE FILTER TABS -->
                <div class="mb-8 flex flex-wrap items-center gap-2" data-reveal style="transition-delay: 80ms">
                    <button
                        v-for="grade in gradeFilters"
                        :key="grade"
                        type="button"
                        @click="selectedGradeFilter = grade"
                        class="rounded-full px-4 py-2 text-xs font-bold transition-all"
                        :class="
                            selectedGradeFilter === grade
                                ? 'bg-gradient-to-r from-purple-600 to-indigo-600 text-white shadow-md shadow-purple-500/25'
                                : 'border border-purple-100 bg-white text-slate-600 hover:border-purple-300 hover:bg-purple-50 hover:text-purple-800'
                        "
                    >
                        {{ grade }}
                    </button>
                </div>

                <div v-if="filteredClassrooms.length > 0" class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
                    <div
                        v-for="(cls, index) in filteredClassrooms"
                        :key="cls.id"
                        data-reveal
                        :style="{ transitionDelay: `${Math.min(index * 80, 320)}ms` }"
                        class="group flex flex-col justify-between overflow-hidden rounded-3xl border border-purple-100 bg-white shadow-sm transition duration-300 hover:-translate-y-1.5 hover:border-purple-300 hover:shadow-xl hover:shadow-purple-500/12"
                    >
                        <div>
                            <!-- COVER IMAGE + OVERLAY BADGES -->
                            <div class="relative h-44 overflow-hidden bg-purple-100">
                                <img
                                    :src="getClassroomCover(cls, index)"
                                    :alt="cls.name"
                                    class="h-full w-full object-cover transition duration-700 group-hover:scale-105"
                                />
                                <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-slate-900/40 via-transparent to-slate-900/15"></div>

                                <div class="absolute top-3 left-3 flex items-center gap-1.5">
                                    <span class="rounded-lg bg-white/90 px-2.5 py-1 text-[11px] font-extrabold text-purple-900 shadow-xs backdrop-blur-md">
                                        {{ cls.grade_level }}{{ cls.level ? ' • ' + cls.level : '' }}
                                    </span>
                                </div>
                                <span class="absolute top-3 right-3 rounded-full bg-white/90 px-2.5 py-1 text-[11px] font-bold text-slate-700 shadow-xs backdrop-blur-md">
                                    Sisa {{ Math.max(cls.capacity - cls.students_count, 0) }} kursi
                                </span>
                            </div>

                            <div class="p-5 sm:p-6">
                                <h3 class="text-lg font-extrabold text-slate-900 transition group-hover:text-purple-700">
                                    {{ cls.name }}
                                </h3>
                                <p class="mt-0.5 text-xs font-semibold text-purple-700">Mapel: {{ cls.subject }}</p>

                                <!-- TUTOR PENGAMPU -->
                                <div v-if="cls.tutor" class="mt-4 flex items-center gap-2.5 rounded-2xl border border-slate-100 bg-slate-50/80 p-2.5">
                                    <div class="flex h-8 w-8 shrink-0 items-center justify-center overflow-hidden rounded-full bg-gradient-to-br from-purple-600 to-indigo-600 text-xs font-bold text-white shadow-xs">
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
                                        class="rounded-lg border border-purple-100 bg-purple-50/80 px-2.5 py-1 text-[11px] font-semibold text-purple-900"
                                    >
                                        {{ sch.day }}, {{ sch.start_time }}–{{ sch.end_time }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="border-t border-slate-100 px-5 pt-4 pb-5 sm:px-6 sm:pb-6">
                            <div class="mb-3.5 flex items-baseline justify-between">
                                <span class="text-xs font-medium text-slate-500">Biaya SPP</span>
                                <div>
                                    <span class="text-lg font-extrabold text-slate-900">
                                        {{ formatRupiah(cls.monthly_fee) }}
                                    </span>
                                    <span class="text-xs text-slate-500"> / bulan</span>
                                </div>
                            </div>

                            <Link
                                :href="`/daftar-siswa?classroom_id=${cls.id}`"
                                class="block w-full rounded-xl bg-gradient-to-r from-purple-600 to-indigo-600 py-2.5 text-center text-xs font-bold text-white shadow-sm shadow-purple-500/20 transition hover:brightness-110"
                            >
                                Daftar Kelas Ini →
                            </Link>
                        </div>
                    </div>
                </div>

                <div v-else class="rounded-3xl border border-purple-100 bg-white p-10 text-center text-sm text-slate-400">
                    <span v-if="classrooms.length > 0">Tidak ada kelas untuk filter jenjang "{{ selectedGradeFilter }}".</span>
                    <span v-else>Program kelas aktif sedang diperbarui oleh Admin.</span>
                </div>
            </div>
        </section>

        <!-- ETALASE TENAGA PENGAJAR (TUTOR AKTIF) -->
        <section id="daftar-tutor" class="border-t border-purple-100 bg-white py-14 sm:py-20">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="mb-8 flex flex-col justify-between gap-4 sm:mb-10 sm:flex-row sm:items-end" data-reveal>
                    <div>
                        <span class="text-[11px] font-extrabold tracking-widest text-purple-700 uppercase">
                            Profil Pengajar Berpengalaman Kami
                        </span>
                        <h2 class="mt-1.5 text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">
                            Kenali Tutor Berpengalaman Kami
                        </h2>
                        <p class="mt-1.5 max-w-2xl text-sm text-slate-600">
                            Setiap pengajar di BimbelPro telah melalui seleksi kompetensi akademik dan siap membimbing siswa memahami konsep secara mendalam.
                        </p>
                    </div>

                    <Link
                        href="/daftar-tutor"
                        class="w-fit rounded-xl border border-purple-200 bg-purple-50 px-4 py-2.5 text-xs font-bold text-purple-900 shadow-xs transition hover:bg-purple-100"
                    >
                        Bergabung Jadi Pengajar →
                    </Link>
                </div>

                <div v-if="tutors.length > 0" class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
                    <div
                        v-for="(tutor, index) in tutors"
                        :key="tutor.id"
                        data-reveal
                        :style="{ transitionDelay: `${Math.min(index * 80, 320)}ms` }"
                        class="group flex flex-col overflow-hidden rounded-3xl border border-purple-100 bg-[#FAF8FF] shadow-sm transition duration-300 hover:-translate-y-1.5 hover:border-purple-300 hover:shadow-xl hover:shadow-purple-500/12"
                    >
                        <!-- FOTO PROFIL TUTOR (OTOMATIS AMBIL DARI AVATAR PROFIL) -->
                        <div class="relative h-44 overflow-hidden bg-gradient-to-br from-[#260645] via-[#360a63] to-indigo-950">
                            <img
                                v-if="tutor.avatar"
                                :src="`/storage/${tutor.avatar}`"
                                :alt="tutor.name"
                                class="h-full w-full object-cover object-top transition duration-700 group-hover:scale-105"
                            />
                            <div
                                v-else
                                class="flex h-full w-full flex-col items-center justify-center bg-gradient-to-br from-[#260645] via-[#3d1177] to-indigo-900 text-white"
                            >
                                <div class="flex h-18 w-18 items-center justify-center rounded-full border-2 border-white/30 bg-white/15 text-2xl font-extrabold shadow-lg backdrop-blur-md">
                                    {{ getInitials(tutor.name) }}
                                </div>
                            </div>

                            <!-- Gradient bottom fade -->
                            <div class="pointer-events-none absolute inset-x-0 bottom-0 h-16 bg-gradient-to-t from-black/55 to-transparent"></div>

                            <!-- Live Tutor Badge -->
                            <span class="absolute top-3 right-3 inline-flex items-center gap-1 rounded-full bg-white/90 px-2.5 py-0.5 text-[10px] font-extrabold text-emerald-700 shadow-xs backdrop-blur-md">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                Tutor Aktif
                            </span>

                            <!-- Specialization Pill -->
                            <div class="absolute inset-x-3 bottom-3">
                                <span class="inline-block max-w-full truncate rounded-lg bg-purple-600/90 px-2.5 py-1 text-[10px] font-bold text-white shadow-sm backdrop-blur-md">
                                    {{ tutor.tutor_application?.subject_specialization ?? 'Pengajar Akademik' }}
                                </span>
                            </div>
                        </div>

                        <!-- BIODATA RINGKAS TUTOR -->
                        <div class="flex flex-1 flex-col justify-between p-5">
                            <div>
                                <h3 class="truncate text-base font-extrabold text-slate-900 transition group-hover:text-purple-700">
                                    {{ tutor.name }}
                                </h3>
                                <p class="mt-1 line-clamp-2 text-[11px] font-medium text-slate-500">
                                    {{ tutor.tutor_application?.education ?? 'Sarjana Pendidikan / Sains' }}
                                </p>
                                <p class="mt-2 text-[11px] font-bold text-slate-700">
                                    Pengalaman: {{ tutor.tutor_application?.experience_years ?? 'Berpengalaman membimbing' }}
                                </p>
                            </div>

                            <div class="mt-4 border-t border-purple-100/80 pt-3">
                                <span class="mb-1.5 block text-[10px] font-bold tracking-wider text-slate-400 uppercase">
                                    Kelas yang Diampu
                                </span>
                                <div v-if="tutor.classrooms.length > 0" class="flex flex-wrap gap-1">
                                    <span
                                        v-for="cls in tutor.classrooms"
                                        :key="cls.id"
                                        class="rounded-md bg-purple-100 px-2 py-0.5 text-[10px] font-bold text-purple-900"
                                    >
                                        {{ cls.name }}
                                    </span>
                                </div>
                                <p v-else class="text-[11px] text-slate-400">
                                    Menyiapkan kelas semester baru
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <div v-else class="rounded-3xl border border-purple-100 bg-[#FAF8FF] p-10 text-center text-sm text-slate-400">
                    Daftar pengajar aktif akan segera ditampilkan di sini.
                </div>
            </div>
        </section>

        <!-- BANNER AJAKAN PENDAFTARAN SISWA & TUTOR -->
        <section class="py-14 sm:py-16">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                    <!-- KARTU CALON SISWA -->
                    <div
                        data-reveal
                        class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-[#260645] via-[#360a63] to-indigo-950 p-6 text-white shadow-xl shadow-purple-900/20 sm:p-8"
                    >
                        <div class="pointer-events-none absolute -top-12 -right-12 h-40 w-40 rounded-full bg-purple-500/25 blur-2xl"></div>
                        <div class="relative z-10">
                            <span class="rounded-full border border-white/15 bg-white/10 px-3 py-1 text-xs font-bold text-purple-200 backdrop-blur-md">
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
                                    class="rounded-xl bg-gradient-to-r from-purple-500 to-indigo-500 px-5 py-3 text-center text-xs font-bold text-white shadow-md shadow-purple-950/30 transition hover:brightness-110"
                                >
                                    Isi Formulir Pendaftaran Siswa →
                                </Link>
                                <Link
                                    href="/cek-pendaftaran-siswa"
                                    class="rounded-xl border border-white/20 bg-white/10 px-5 py-3 text-center text-xs font-bold text-white backdrop-blur-md transition hover:bg-white/20"
                                >
                                    Cek Status Pendaftaran
                                </Link>
                            </div>
                        </div>
                    </div>

                    <!-- KARTU CALON TUTOR -->
                    <div
                        data-reveal
                        style="transition-delay: 120ms"
                        class="relative overflow-hidden rounded-3xl border border-purple-200/80 bg-white p-6 shadow-sm sm:p-8"
                    >
                        <div class="pointer-events-none absolute -right-12 -bottom-12 h-40 w-40 rounded-full bg-purple-200/40 blur-2xl"></div>
                        <div class="relative z-10">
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
                                    class="rounded-xl bg-slate-900 px-5 py-3 text-center text-xs font-bold text-white shadow-sm transition hover:bg-slate-800"
                                >
                                    Daftar Jadi Calon Tutor →
                                </Link>
                                <Link
                                    href="/informasi-pendaftaran/cek"
                                    class="rounded-xl border border-purple-200 bg-purple-50/60 px-5 py-3 text-center text-xs font-bold text-purple-900 transition hover:bg-purple-100"
                                >
                                    Cek Status Lamaran Tutor
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- DARK PURPLE CORPORATE FOOTER -->
        <footer class="bg-[#1b0433] pt-14 pb-8 text-purple-100">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 gap-8 border-b border-white/10 pb-10 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <div class="flex items-center gap-3">
                            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-purple-500 to-indigo-500 text-white shadow-md">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="m2 10 10-6 10 6-10 6-10-6Z" />
                                    <path d="M6 12.5v4.5c3.5 3 8.5 3 12 0v-4.5" />
                                </svg>
                            </div>
                            <div>
                                <span class="text-lg font-extrabold tracking-tight text-white">BimbelPro</span>
                                <span class="block text-[9px] font-bold tracking-[2px] text-purple-300 uppercase">Learning Ecosystem</span>
                            </div>
                        </div>
                        <p class="mt-4 text-xs leading-relaxed text-purple-200/75">
                            Sistem informasi dan manajemen bimbingan belajar terpadu untuk pendampingan akademik SD, SMP, SMA, hingga persiapan UTBK.
                        </p>
                    </div>

                    <div>
                        <h4 class="text-xs font-extrabold tracking-wider text-white uppercase">Program Belajar</h4>
                        <ul class="mt-4 space-y-2.5 text-xs text-purple-200/80">
                            <li v-for="cls in classrooms.slice(0, 3)" :key="cls.id">
                                <a href="#program-kelas" class="transition hover:text-white">
                                    {{ cls.name }}
                                </a>
                            </li>
                            <li v-if="classrooms.length === 0">
                                <a href="#program-kelas" class="transition hover:text-white">Lihat Daftar Kelas Aktif</a>
                            </li>
                        </ul>
                    </div>

                    <div>
                        <h4 class="text-xs font-extrabold tracking-wider text-white uppercase">Tautan Cepat</h4>
                        <ul class="mt-4 space-y-2.5 text-xs text-purple-200/80">
                            <li><a href="#beranda" class="transition hover:text-white">Beranda</a></li>
                            <li><a href="#program-kelas" class="transition hover:text-white">Program & Biaya</a></li>
                            <li><a href="#daftar-tutor" class="transition hover:text-white">Tenaga Pengajar</a></li>
                            <li><Link href="/daftar-siswa" class="transition hover:text-white">Pendaftaran Siswa Baru</Link></li>
                            <li><Link href="/daftar-tutor" class="transition hover:text-white">Rekrutmen Calon Tutor</Link></li>
                        </ul>
                    </div>

                    <div>
                        <h4 class="text-xs font-extrabold tracking-wider text-white uppercase">Status & Portal</h4>
                        <ul class="mt-4 space-y-2.5 text-xs text-purple-200/80">
                            <li><Link href="/cek-pendaftaran-siswa" class="transition hover:text-white">Cek Status Siswa</Link></li>
                            <li><Link href="/informasi-pendaftaran/cek" class="transition hover:text-white">Cek Status Lamaran Tutor</Link></li>
                            <li><Link href="/login" class="transition hover:text-white">Masuk Portal Sistem</Link></li>
                        </ul>
                    </div>
                </div>

                <div class="pt-6 text-center text-xs text-purple-300/70">
                    © 2026 BimbelPro Management System · Sistem Informasi Bimbingan Belajar Terpadu
                </div>
            </div>
        </footer>
    </div>
</template>

<style scoped>
:global(html) {
    scroll-behavior: smooth;
}

[data-reveal] {
    opacity: 0;
    transform: translateY(24px) scale(0.985);
    transition:
        opacity 0.65s cubic-bezier(0.22, 1, 0.36, 1),
        transform 0.65s cubic-bezier(0.22, 1, 0.36, 1);
    will-change: opacity, transform;
}

[data-reveal].is-visible {
    opacity: 1;
    transform: translateY(0) scale(1);
}

@keyframes floatSlow {
    0%,
    100% {
        transform: translateY(0px) translateX(0px);
    }
    50% {
        transform: translateY(-10px) translateX(5px);
    }
}

.animate-float-slow {
    animation: floatSlow 8s ease-in-out infinite;
}

.animate-float-slower {
    animation: floatSlow 11s ease-in-out infinite reverse;
}

@media (prefers-reduced-motion: reduce) {
    :global(html) {
        scroll-behavior: auto;
    }

    [data-reveal] {
        opacity: 1;
        transform: none;
        transition: none;
    }

    .animate-float-slow,
    .animate-float-slower {
        animation: none;
    }
}
</style>
