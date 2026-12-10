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
const showAllClassrooms = ref(false);
const showAllTutors = ref(false);
let revealObserver: IntersectionObserver | null = null;

const gradeFilters = computed(() => {
    const base = ['Semua', 'SD', 'SMP', 'SMA', 'UTBK SNBT'];
    const dynamicLevels = props.classrooms
        .map((cls) => cls.grade_level)
        .filter((lvl): lvl is string => Boolean(lvl));
    const merged = new Set<string>(base);
    dynamicLevels.forEach((lvl) => {
        if (!base.some((b) => b.toLowerCase() === lvl.toLowerCase())) {
            merged.add(lvl);
        }
    });
    return Array.from(merged);
});

const filteredClassrooms = computed(() => {
    if (selectedGradeFilter.value === 'Semua') {
        return props.classrooms;
    }
    const query = selectedGradeFilter.value.toLowerCase();
    return props.classrooms.filter((cls) => {
        const grade = (cls.grade_level || '').toLowerCase();
        const level = (cls.level || '').toLowerCase();
        const name = (cls.name || '').toLowerCase();
        if (query === 'utbk snbt') {
            return grade.includes('utbk') || level.includes('utbk') || name.includes('utbk') || name.includes('snbt');
        }
        return grade === query || name.includes(query);
    });
});

const displayedClassrooms = computed(() => {
    if (showAllClassrooms.value) {
        return filteredClassrooms.value;
    }
    return filteredClassrooms.value.slice(0, 4);
});

const displayedTutors = computed(() => {
    if (showAllTutors.value) {
        return props.tutors;
    }
    return props.tutors.slice(0, 4);
});

const heroSchedulePreview = computed(() => {
    const firstClass = props.classrooms[0];
    if (!firstClass) {
        return {
            time: '15:45',
            title: 'Fisika Master',
            tutor: 'Dimas Pratama, S.Si.',
        };
    }
    const firstSchedule = firstClass.schedules[0];
    return {
        time: firstSchedule?.start_time ? firstSchedule.start_time.slice(0, 5) : '15:45',
        title: firstClass.name,
        tutor: firstClass.tutor?.name ?? 'Tim BimbelPro',
    };
});

function getClassroomCover(cls: ClassroomItem, index: number): string {
    const text = `${cls.name} ${cls.subject} ${cls.grade_level}`.toLowerCase();
    if (text.includes('kimia') || text.includes('biologi') || text.includes('sains')) {
        return '/images/welcome/class-science.jpg';
    }
    if (text.includes('fisika') || text.includes('coding') || text.includes('komputer')) {
        return '/images/welcome/class-physics.jpg';
    }
    if (text.includes('utbk') || text.includes('snbt') || text.includes('unggulan') || text.includes('intensif')) {
        return '/images/welcome/class-utbk.jpg';
    }
    const covers = [
        '/images/welcome/class-science.jpg',
        '/images/welcome/class-physics.jpg',
        '/images/welcome/class-utbk.jpg',
        '/images/welcome/about-mentoring.jpg',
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

watch([selectedGradeFilter, showAllClassrooms, showAllTutors], async () => {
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

    <div class="min-h-screen overflow-x-clip bg-white font-['Plus_Jakarta_Sans'] text-[#0F172A] selection:bg-[#2563EB] selection:text-white">
        <!-- FLOATING LIQUID GLASS NAVBAR -->
        <div class="pointer-events-none fixed inset-x-0 top-3 z-50 mx-auto max-w-7xl px-3 sm:top-4 sm:px-6 lg:px-8">
            <header class="pointer-events-auto">
                <div
                    class="relative rounded-2xl border px-4 py-2.5 backdrop-blur-2xl backdrop-saturate-150 transition-all duration-300 sm:px-6 sm:py-3"
                    :class="
                        isScrolled
                            ? 'border-white/95 bg-white/80 shadow-[0_14px_40px_-8px_rgba(30,64,175,0.16),inset_0_1px_1px_rgba(255,255,255,1)]'
                            : 'border-white/85 bg-white/65 shadow-[0_10px_32px_-5px_rgba(30,64,175,0.10),inset_0_1px_1px_rgba(255,255,255,0.95)]'
                    "
                >
                    <div class="pointer-events-none absolute inset-x-8 top-0 h-px bg-gradient-to-r from-transparent via-white to-transparent opacity-90"></div>

                    <div class="flex items-center justify-between gap-4">
                        <!-- BRAND -->
                        <Link href="/" class="group flex items-center gap-2.5 sm:gap-3">
                            <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-gradient-to-br from-[#1E40AF] to-[#2563EB] text-white shadow-md shadow-blue-600/20 transition-transform duration-300 group-hover:scale-105 sm:h-10 sm:w-10">
                                <svg class="h-5 w-5 sm:h-6 sm:w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="m2 10 10-6 10 6-10 6-10-6Z" />
                                    <path d="M6 12.5v4.5c3.5 3 8.5 3 12 0v-4.5" />
                                    <path d="M22 10v6" />
                                </svg>
                            </div>
                            <div>
                                <span class="block text-lg leading-none font-extrabold tracking-tight text-[#0F172A] sm:text-xl">
                                    Bimbel<span class="text-[#2563EB]">Pro</span>
                                </span>
                                <span class="mt-0.5 hidden text-[9px] font-bold tracking-[1.8px] text-slate-500 uppercase sm:block">
                                    Learning Ecosystem
                                </span>
                            </div>
                        </Link>

                        <!-- MENU DESKTOP -->
                        <nav class="hidden items-center gap-6 text-xs font-bold text-slate-700 lg:flex">
                            <a href="#beranda" class="transition hover:text-[#1E40AF]">Beranda</a>
                            <a href="#program-kelas" class="transition hover:text-[#1E40AF]">Program & Biaya</a>
                            <a href="#daftar-tutor" class="transition hover:text-[#1E40AF]">Tenaga Pengajar</a>
                            <Link href="/cek-pendaftaran-siswa" class="transition hover:text-[#1E40AF]">
                                Cek Status Siswa
                            </Link>
                            <Link href="/informasi-pendaftaran/cek" class="transition hover:text-[#1E40AF]">
                                Cek Status Tutor
                            </Link>
                        </nav>

                        <!-- AKSI KANAN -->
                        <div class="flex items-center gap-2.5">
                            <Link
                                v-if="$page.props.auth?.user"
                                href="/dashboard"
                                class="px-3 py-2 text-xs font-bold text-[#1E40AF] transition hover:text-[#2563EB] sm:px-3.5"
                            >
                                Dashboard →
                            </Link>
                            <Link
                                v-else
                                href="/login"
                                class="px-3 py-2 text-xs font-bold text-slate-700 transition hover:text-[#1E40AF] sm:px-3.5"
                            >
                                Masuk →
                            </Link>
                            <Link
                                href="/daftar-siswa"
                                class="hidden rounded-xl bg-gradient-to-r from-[#1E40AF] to-[#2563EB] px-4 py-2.5 text-xs font-bold text-white shadow-md shadow-blue-600/20 transition hover:-translate-y-0.5 hover:shadow-lg hover:shadow-blue-600/25 sm:inline-block"
                            >
                                Daftar Bimbel
                            </Link>

                            <!-- TOMBOL MENU HP -->
                            <button
                                type="button"
                                @click="mobileNavOpen = !mobileNavOpen"
                                aria-label="Menu navigasi"
                                class="flex h-9 w-9 items-center justify-center rounded-xl border border-blue-200/80 bg-white/80 text-[#1E40AF] shadow-2xs backdrop-blur-md transition hover:bg-blue-50 lg:hidden"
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
                    class="mt-2 rounded-2xl border border-white/85 bg-white/90 px-4 py-4 shadow-xl shadow-blue-900/10 backdrop-blur-2xl backdrop-saturate-150 lg:hidden"
                >
                    <div class="flex flex-col space-y-1.5 text-xs font-bold text-slate-700">
                        <a href="#beranda" @click="mobileNavOpen = false" class="rounded-xl px-3.5 py-2.5 transition hover:bg-blue-50 hover:text-[#1E40AF]">
                            Beranda
                        </a>
                        <a href="#program-kelas" @click="mobileNavOpen = false" class="rounded-xl px-3.5 py-2.5 transition hover:bg-blue-50 hover:text-[#1E40AF]">
                            Program & Biaya
                        </a>
                        <a href="#daftar-tutor" @click="mobileNavOpen = false" class="rounded-xl px-3.5 py-2.5 transition hover:bg-blue-50 hover:text-[#1E40AF]">
                            Tenaga Pengajar
                        </a>
                        <Link href="/cek-pendaftaran-siswa" @click="mobileNavOpen = false" class="rounded-xl px-3.5 py-2.5 transition hover:bg-blue-50 hover:text-[#1E40AF]">
                            Cek Status Siswa
                        </Link>
                        <Link href="/informasi-pendaftaran/cek" @click="mobileNavOpen = false" class="rounded-xl px-3.5 py-2.5 transition hover:bg-blue-50 hover:text-[#1E40AF]">
                            Cek Status Tutor
                        </Link>
                        <Link
                            href="/daftar-siswa"
                            @click="mobileNavOpen = false"
                            class="mt-2 rounded-xl bg-gradient-to-r from-[#1E40AF] to-[#2563EB] py-3 text-center text-white shadow-md shadow-blue-600/20"
                        >
                            Daftar Bimbel Sekarang →
                        </Link>
                    </div>
                </div>
            </header>
        </div>

        <!-- 2. HERO SECTION -->
        <section id="beranda" class="border-b border-slate-100 bg-gradient-to-b from-[#EFF6FF] via-[#F8FAFC] to-white pt-28 pb-14 sm:pt-32 sm:pb-20">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 items-center gap-10 lg:grid-cols-12 lg:gap-12">
                    <!-- HERO LEFT -->
                    <div class="lg:col-span-6" data-reveal>
                        <span class="inline-flex items-center gap-2 rounded-full border border-blue-200 bg-[#DBEAFE]/70 px-3.5 py-1.5 text-[11px] font-bold text-[#1E40AF] sm:text-xs">
                            <span>📌</span>
                            Penerimaan Siswa Baru Semester Aktif Dibuka
                        </span>

                        <h1 class="mt-5 text-3xl leading-[1.14] font-extrabold tracking-tight text-[#0F172A] sm:text-5xl">
                            Belajar Lebih Terarah Bersama
                            <span class="text-[#1E40AF]">Tutor Berpengalaman.</span>
                        </h1>

                        <p class="mt-4 max-w-xl text-sm leading-relaxed text-slate-600 sm:mt-5 sm:text-base">
                            BimbelPro menghadirkan pendampingan belajar terstruktur untuk jenjang SD, SMP, SMA, hingga persiapan UTBK SNBT — dilengkapi portal materi digital, pemantauan absensi, dan laporan tagihan transparan untuk orang tua.
                        </p>

                        <div class="mt-7 flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center">
                            <Link
                                href="/daftar-siswa"
                                class="w-full rounded-xl bg-[#2563EB] px-6 py-3.5 text-center text-sm font-bold text-white shadow-sm transition hover:bg-[#1E40AF] sm:w-auto"
                            >
                                Daftar Les Sekarang →
                            </Link>
                            <a
                                href="#daftar-tutor"
                                class="w-full rounded-xl border border-slate-200 bg-white px-6 py-3.5 text-center text-sm font-bold text-[#0F172A] shadow-2xs transition hover:border-blue-300 hover:bg-blue-50/40 sm:w-auto"
                            >
                                Kenali Tutor Kami
                            </a>
                        </div>

                        <!-- STATS ROW -->
                        <div class="mt-8 grid max-w-md grid-cols-3 gap-4 border-t border-slate-200/80 pt-6 sm:mt-10">
                            <div class="flex items-center gap-2.5">
                                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#DBEAFE] text-[#1E40AF]">
                                    <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                                        <circle cx="9" cy="7" r="4" />
                                    </svg>
                                </div>
                                <div>
                                    <p class="text-base font-extrabold text-[#0F172A] sm:text-lg">
                                        {{ stats.activeStudents > 0 ? stats.activeStudents + '+' : '1.200+' }}
                                    </p>
                                    <p class="text-[11px] font-medium text-slate-500">Siswa Aktif</p>
                                </div>
                            </div>

                            <div class="flex items-center gap-2.5">
                                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#DBEAFE] text-[#1E40AF]">
                                    <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M22 10v6M2 10l10-5 10 5-10 5z" />
                                        <path d="M6 12v5c3 3 9 3 12 0v-5" />
                                    </svg>
                                </div>
                                <div>
                                    <p class="text-base font-extrabold text-[#0F172A] sm:text-lg">
                                        {{ stats.activeTutors > 0 ? stats.activeTutors + '+' : '50+' }}
                                    </p>
                                    <p class="text-[11px] font-medium text-slate-500">Tutor Aktif</p>
                                </div>
                            </div>

                            <div class="flex items-center gap-2.5">
                                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#DBEAFE] text-[#1E40AF]">
                                    <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2" />
                                        <line x1="16" y1="2" x2="16" y2="6" />
                                        <line x1="8" y1="2" x2="8" y2="6" />
                                        <line x1="3" y1="10" x2="21" y2="10" />
                                    </svg>
                                </div>
                                <div>
                                    <p class="text-base font-extrabold text-[#0F172A] sm:text-lg">
                                        {{ stats.activeClassrooms > 0 ? stats.activeClassrooms + '+' : '12+' }}
                                    </p>
                                    <p class="text-[11px] font-medium text-slate-500">Kelas Unggulan</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- HERO RIGHT -->
                    <div class="lg:col-span-6" data-reveal style="transition-delay: 120ms">
                        <div class="relative mx-auto max-w-lg lg:max-w-none">
                            <div class="overflow-hidden rounded-2xl border border-slate-200/90 bg-white p-2 shadow-xl shadow-slate-900/8">
                                <img
                                    src="/images/welcome/hero-student.jpg"
                                    alt="Siswa BimbelPro belajar fokus bersama laptop dan modul"
                                    class="h-[300px] w-full rounded-xl object-cover object-center sm:h-[360px]"
                                />
                            </div>

                            <!-- TOP-RIGHT FLOATING PROGRESS CARD -->
                            <div class="absolute top-5 right-3 z-20 w-48 rounded-xl border border-slate-200/90 bg-white/95 p-3.5 shadow-lg shadow-slate-900/10 backdrop-blur-md sm:-right-4 sm:w-56">
                                <div class="flex items-center justify-between text-xs font-bold">
                                    <span class="text-slate-600">Your Progress:</span>
                                    <span class="font-extrabold text-[#2563EB]">78%</span>
                                </div>
                                <div class="mt-2 h-2 w-full overflow-hidden rounded-full bg-[#DBEAFE]">
                                    <div class="h-full w-[78%] rounded-full bg-[#2563EB]"></div>
                                </div>
                                <p class="mt-2 text-[11px] font-semibold text-slate-500">UTBK SNBT Prep</p>
                            </div>

                            <!-- BOTTOM-LEFT FLOATING SCHEDULE BOX -->
                            <div class="absolute bottom-5 left-3 z-20 w-56 rounded-xl border border-slate-200/90 bg-white/95 p-3.5 shadow-lg shadow-slate-900/10 backdrop-blur-md sm:-left-5 sm:w-64">
                                <p class="text-[11px] font-bold text-slate-500">Jadwal Hari Ini</p>
                                <div class="mt-1 flex items-center gap-2.5">
                                    <span class="rounded-lg bg-[#DBEAFE] px-2 py-1 text-xs font-extrabold text-[#1E40AF]">
                                        {{ heroSchedulePreview.time }}
                                    </span>
                                    <div class="min-w-0">
                                        <p class="truncate text-xs font-extrabold text-[#0F172A]">{{ heroSchedulePreview.title }}</p>
                                        <p class="truncate text-[11px] text-slate-500">{{ heroSchedulePreview.tutor }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- 3. 4 PILLAR FEATURES ROW -->
        <section class="border-b border-slate-100 bg-[#F8FAFC] py-10 sm:py-12">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div
                        data-reveal
                        class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs transition hover:-translate-y-0.5 hover:border-blue-300 hover:shadow-md"
                    >
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#DBEAFE] text-[#1E40AF]">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20" />
                            </svg>
                        </div>
                        <h3 class="mt-3.5 text-sm font-extrabold text-[#0F172A]">Pembelajaran Terstruktur</h3>
                        <p class="mt-1 text-xs leading-relaxed text-slate-500">
                            Materi komprehensif jenjang SD, SMP, SMA, UTBK
                        </p>
                    </div>

                    <div
                        data-reveal
                        style="transition-delay: 80ms"
                        class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs transition hover:-translate-y-0.5 hover:border-blue-300 hover:shadow-md"
                    >
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#DBEAFE] text-[#1E40AF]">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="12" cy="8" r="6" />
                                <path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11" />
                            </svg>
                        </div>
                        <h3 class="mt-3.5 text-sm font-extrabold text-[#0F172A]">Tutor Berpengalaman</h3>
                        <p class="mt-1 text-xs leading-relaxed text-slate-500">
                            Belajar langsung dari pengajar terbaik & terseleksi
                        </p>
                    </div>

                    <div
                        data-reveal
                        style="transition-delay: 160ms"
                        class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs transition hover:-translate-y-0.5 hover:border-blue-300 hover:shadow-md"
                    >
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#DBEAFE] text-[#1E40AF]">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="3" y="4" width="18" height="18" rx="2" ry="2" />
                                <line x1="16" y1="2" x2="16" y2="6" />
                                <line x1="8" y1="2" x2="8" y2="6" />
                                <line x1="3" y1="10" x2="21" y2="10" />
                            </svg>
                        </div>
                        <h3 class="mt-3.5 text-sm font-extrabold text-[#0F172A]">Presensi & Jurnal Real-Time</h3>
                        <p class="mt-1 text-xs leading-relaxed text-slate-500">
                            Kehadiran & topik pembelajaran tercatat transparan
                        </p>
                    </div>

                    <div
                        data-reveal
                        style="transition-delay: 240ms"
                        class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs transition hover:-translate-y-0.5 hover:border-blue-300 hover:shadow-md"
                    >
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#DBEAFE] text-[#1E40AF]">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" />
                            </svg>
                        </div>
                        <h3 class="mt-3.5 text-sm font-extrabold text-[#0F172A]">Notifikasi WhatsApp Wali</h3>
                        <p class="mt-1 text-xs leading-relaxed text-slate-500">
                            Laporan SPP & perkembangan berkala ke orang tua
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <!-- 4. ABOUT SECTION -->
        <section class="bg-white py-16 sm:py-20">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 items-center gap-8 lg:grid-cols-12 lg:gap-10">
                    <!-- Left Authentic Classroom Photo -->
                    <div class="lg:col-span-5" data-reveal>
                        <div class="overflow-hidden rounded-2xl border border-slate-200 shadow-md">
                            <img
                                src="/images/welcome/about-mentoring.jpg"
                                alt="Tutor membimbing siswa di kelas BimbelPro"
                                class="h-64 w-full object-cover sm:h-72"
                            />
                        </div>
                    </div>

                    <!-- Center Copy -->
                    <div class="lg:col-span-4" data-reveal style="transition-delay: 100ms">
                        <span class="text-[11px] font-extrabold tracking-widest text-[#2563EB] uppercase">
                            About BimbelPro
                        </span>
                        <h2 class="mt-2 text-2xl leading-tight font-extrabold tracking-tight text-[#0F172A] sm:text-3xl">
                            Satu Portal untuk Siswa, Tutor & Orang Tua
                        </h2>
                        <p class="mt-3 text-xs leading-relaxed text-slate-600 sm:text-sm">
                            Platform pembelajaran belajar terintegrasi dengan modul digital, rekaman video, pencatatan absensi pertemuan, nilai rapor perkembangan, serta administrasi SPP yang transparan untuk orang tua.
                        </p>
                        <div class="mt-6">
                            <a
                                href="#program-kelas"
                                class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-xs font-extrabold text-[#0F172A] shadow-2xs transition hover:border-blue-300 hover:bg-[#EFF6FF] hover:text-[#1E40AF]"
                            >
                                Pelajari Selengkapnya →
                            </a>
                        </div>
                    </div>

                    <!-- Right Stat Badges -->
                    <div class="grid grid-cols-2 gap-3 lg:col-span-3 lg:grid-cols-1" data-reveal style="transition-delay: 180ms">
                        <div class="flex items-center gap-3 rounded-xl border border-blue-100 bg-[#F8FAFC] px-4 py-3">
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#DBEAFE] text-[#1E40AF]">
                                <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                                    <circle cx="9" cy="7" r="4" />
                                </svg>
                            </div>
                            <div>
                                <p class="text-sm font-extrabold text-[#0F172A]">{{ stats.activeStudents > 0 ? stats.activeStudents + '+' : '10+' }}</p>
                                <p class="text-[11px] font-medium text-slate-500">Siswa Aktif</p>
                            </div>
                        </div>

                        <div class="flex items-center gap-3 rounded-xl border border-blue-100 bg-[#F8FAFC] px-4 py-3">
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#DBEAFE] text-[#1E40AF]">
                                <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <circle cx="12" cy="8" r="6" />
                                    <path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11" />
                                </svg>
                            </div>
                            <div>
                                <p class="text-sm font-extrabold text-[#0F172A]">{{ stats.activeTutors > 0 ? stats.activeTutors + '+' : '5+' }}</p>
                                <p class="text-[11px] font-medium text-slate-500">Tahun Pengalaman</p>
                            </div>
                        </div>

                        <div class="flex items-center gap-3 rounded-xl border border-blue-100 bg-[#F8FAFC] px-4 py-3">
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#DBEAFE] text-[#1E40AF]">
                                <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20" />
                                </svg>
                            </div>
                            <div>
                                <p class="text-sm font-extrabold text-[#0F172A]">{{ stats.activeClassrooms > 0 ? stats.activeClassrooms + '+' : '4+' }}</p>
                                <p class="text-[11px] font-medium text-slate-500">Program Kelas</p>
                            </div>
                        </div>

                        <div class="flex items-center gap-3 rounded-xl border border-blue-100 bg-[#F8FAFC] px-4 py-3">
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#DBEAFE] text-[#1E40AF]">
                                <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                                    <polyline points="22 4 12 14.01 9 11.01" />
                                </svg>
                            </div>
                            <div>
                                <p class="text-sm font-extrabold text-[#0F172A]">100%</p>
                                <p class="text-[11px] font-medium text-slate-500">Pendampingan Terarah</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- 5. KELAS AKTIF & BIAYA BULANAN (4 CARDS IN 1 ROW) -->
        <section id="program-kelas" class="border-y border-slate-100 bg-[#F8FAFC] py-16 sm:py-20">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="text-center" data-reveal>
                    <span class="text-[11px] font-extrabold tracking-widest text-[#2563EB] uppercase">
                        Pilihan Program Belajar
                    </span>
                    <h2 class="mt-1.5 text-2xl font-extrabold tracking-tight text-[#0F172A] sm:text-3xl">
                        Kelas Aktif & Biaya Bulanan
                    </h2>
                    <p class="mx-auto mt-2 max-w-2xl text-sm text-slate-600">
                        Pilih program belajar yang sesuai dengan jenjang pendidikan dan target akademik Anda.
                    </p>
                </div>

                <!-- INTERACTIVE FILTER TABS -->
                <div class="mt-6 mb-9 flex flex-wrap items-center justify-center gap-2" data-reveal style="transition-delay: 80ms">
                    <button
                        v-for="grade in gradeFilters"
                        :key="grade"
                        type="button"
                        @click="selectedGradeFilter = grade"
                        class="rounded-lg px-4 py-2 text-xs font-bold transition"
                        :class="
                            selectedGradeFilter === grade
                                ? 'bg-[#2563EB] text-white shadow-xs'
                                : 'border border-slate-200 bg-white text-slate-600 hover:border-blue-300 hover:text-[#1E40AF]'
                        "
                    >
                        {{ grade }}
                    </button>
                </div>

                <!-- 4 CARDS IN ONE BALANCED ROW -->
                <div v-if="displayedClassrooms.length > 0" class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    <div
                        v-for="(cls, index) in displayedClassrooms"
                        :key="cls.id"
                        data-reveal
                        :style="{ transitionDelay: `${Math.min(index * 70, 280)}ms` }"
                        class="group flex flex-col justify-between overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-2xs transition duration-300 hover:-translate-y-1 hover:border-blue-300 hover:shadow-lg"
                    >
                        <div>
                            <!-- Cover Photo -->
                            <div class="relative h-40 overflow-hidden bg-slate-100">
                                <img
                                    :src="getClassroomCover(cls, index)"
                                    :alt="cls.name"
                                    class="h-full w-full object-cover transition duration-500 group-hover:scale-105"
                                />
                                <span class="absolute top-2.5 left-2.5 rounded-md bg-white/95 px-2 py-0.5 text-[10px] font-extrabold text-[#1E40AF] shadow-xs">
                                    {{ cls.grade_level }}{{ cls.level ? ' • ' + cls.level : '' }}
                                </span>
                                <span class="absolute top-2.5 right-2.5 rounded-md bg-[#0F172A]/80 px-2 py-0.5 text-[10px] font-bold text-white">
                                    Sisa {{ Math.max(cls.capacity - cls.students_count, 0) }} kursi
                                </span>
                            </div>

                            <div class="p-4 sm:p-5">
                                <h3 class="line-clamp-1 text-sm font-extrabold text-[#0F172A] transition group-hover:text-[#2563EB] sm:text-base">
                                    {{ cls.name }}
                                </h3>

                                <div class="mt-2.5 space-y-1.5 text-[11px] text-slate-600">
                                    <p class="truncate">
                                        <span class="font-semibold text-slate-400">Mapel:</span>
                                        <span class="ml-1 font-semibold text-slate-700">{{ cls.subject }}</span>
                                    </p>
                                    <p class="truncate">
                                        <span class="font-semibold text-slate-400">Tutor:</span>
                                        <span class="ml-1 font-semibold text-slate-700">{{ cls.tutor?.name ?? 'Tim BimbelPro' }}</span>
                                    </p>
                                    <p v-if="cls.schedules.length > 0" class="truncate">
                                        <span class="font-semibold text-slate-400">Jadwal:</span>
                                        <span class="ml-1 font-semibold text-slate-700">
                                            {{ cls.schedules[0].day }}, {{ cls.schedules[0].start_time.slice(0, 5) }}–{{ cls.schedules[0].end_time.slice(0, 5) }}
                                        </span>
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="border-t border-slate-100 px-4 pt-3.5 pb-4 sm:px-5 sm:pb-5">
                            <div class="mb-3 flex items-baseline gap-1">
                                <span class="text-base font-extrabold text-[#0F172A]">
                                    {{ formatRupiah(cls.monthly_fee) }}
                                </span>
                                <span class="text-[11px] text-slate-500">/ bulan</span>
                            </div>

                            <Link
                                :href="`/daftar-siswa?classroom_id=${cls.id}`"
                                class="block w-full rounded-xl bg-[#2563EB] py-2.5 text-center text-xs font-bold text-white transition hover:bg-[#1E40AF]"
                            >
                                Daftar Kelas Ini →
                            </Link>
                        </div>
                    </div>
                </div>

                <div v-else class="rounded-2xl border border-slate-200 bg-white p-10 text-center text-sm text-slate-400">
                    <span v-if="classrooms.length > 0">Tidak ada kelas untuk filter jenjang "{{ selectedGradeFilter }}".</span>
                    <span v-else>Program kelas aktif sedang diperbarui oleh Admin.</span>
                </div>

                <!-- CENTER BUTTON UNDERNEATH ROW -->
                <div class="mt-9 text-center" data-reveal>
                    <button
                        v-if="filteredClassrooms.length > 4"
                        type="button"
                        @click="showAllClassrooms = !showAllClassrooms"
                        class="inline-flex items-center gap-2 rounded-xl bg-[#1E40AF] px-6 py-3 text-xs font-bold text-white shadow-sm transition hover:bg-[#2563EB]"
                    >
                        {{ showAllClassrooms ? 'Tampilkan Lebih Sedikit ↑' : 'Lihat Semua Program & Kelas →' }}
                    </button>
                    <Link
                        v-else
                        href="/daftar-siswa"
                        class="inline-flex items-center gap-2 rounded-xl bg-[#1E40AF] px-6 py-3 text-xs font-bold text-white shadow-sm transition hover:bg-[#2563EB]"
                    >
                        Lihat Semua Program & Kelas →
                    </Link>
                    <p class="mt-2 text-[11px] text-slate-500">
                        Temukan {{ stats.activeClassrooms > 4 ? stats.activeClassrooms + '+' : '12+' }} pilihan program belajar lainnya
                    </p>
                </div>
            </div>
        </section>

        <!-- 6. KENALI TUTOR BERPENGALAMAN KAMI (4 CARDS IN 1 ROW) -->
        <section id="daftar-tutor" class="bg-white py-16 sm:py-20">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="text-center" data-reveal>
                    <h2 class="text-2xl font-extrabold tracking-tight text-[#0F172A] sm:text-3xl">
                        Kenali Tutor Berpengalaman Kami
                    </h2>
                    <p class="mx-auto mt-2 max-w-2xl text-sm text-slate-600">
                        Setiap pengajar di BimbelPro telah melalui seleksi kompetensi akademik dan siap membimbing siswa memahami konsep secara mendalam.
                    </p>
                </div>

                <!-- 4 TUTOR CARDS IN ONE ROW -->
                <div v-if="displayedTutors.length > 0" class="mt-10 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    <div
                        v-for="(tutor, index) in displayedTutors"
                        :key="tutor.id"
                        data-reveal
                        :style="{ transitionDelay: `${Math.min(index * 70, 280)}ms` }"
                        class="group flex flex-col overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-2xs transition duration-300 hover:-translate-y-1 hover:border-blue-300 hover:shadow-lg"
                    >
                        <!-- FOTO PROFIL TUTOR -->
                        <div class="relative h-44 overflow-hidden bg-[#EFF6FF]">
                            <img
                                v-if="tutor.avatar"
                                :src="`/storage/${tutor.avatar}`"
                                :alt="tutor.name"
                                class="h-full w-full object-cover object-top transition duration-500 group-hover:scale-105"
                            />
                            <div
                                v-else
                                class="flex h-full w-full items-center justify-center bg-gradient-to-br from-[#1E40AF] to-[#2563EB] text-white"
                            >
                                <div class="flex h-16 w-16 items-center justify-center rounded-full border-2 border-white/30 bg-white/15 text-xl font-extrabold">
                                    {{ getInitials(tutor.name) }}
                                </div>
                            </div>
                        </div>

                        <!-- BIODATA TUTOR -->
                        <div class="flex flex-1 flex-col justify-between p-4 sm:p-5">
                            <div>
                                <h3 class="truncate text-sm font-extrabold text-[#0F172A] transition group-hover:text-[#1E40AF] sm:text-base">
                                    {{ tutor.name }}
                                </h3>
                                <p class="mt-1 line-clamp-2 text-[11px] leading-relaxed text-slate-500">
                                    {{ tutor.tutor_application?.education ?? 'Sarjana Pendidikan / Sains' }}
                                </p>
                            </div>

                            <div class="mt-3.5 space-y-1.5 border-t border-slate-100 pt-3 text-[11px] text-slate-600">
                                <p class="truncate">
                                    <span class="font-semibold text-slate-400">Pengalaman:</span>
                                    <span class="ml-1 font-semibold text-slate-700">
                                        {{ tutor.tutor_application?.experience_years ?? 'Berpengalaman membimbing' }}
                                    </span>
                                </p>
                                <p class="truncate">
                                    <span class="font-semibold text-slate-400">Kelas:</span>
                                    <span class="ml-1 font-semibold text-[#1E40AF]">
                                        {{
                                            tutor.classrooms.length > 0
                                                ? tutor.classrooms.map((c) => c.name).join(', ')
                                                : tutor.tutor_application?.subject_specialization ?? 'Pengajar Akademik'
                                        }}
                                    </span>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <div v-else class="mt-10 rounded-2xl border border-slate-200 bg-[#F8FAFC] p-10 text-center text-sm text-slate-400">
                    Daftar pengajar aktif akan segera ditampilkan di sini.
                </div>

                <!-- CENTER BUTTON UNDERNEATH ROW -->
                <div class="mt-9 text-center" data-reveal>
                    <button
                        v-if="tutors.length > 4"
                        type="button"
                        @click="showAllTutors = !showAllTutors"
                        class="inline-flex items-center gap-2 rounded-xl bg-[#1E40AF] px-6 py-3 text-xs font-bold text-white shadow-sm transition hover:bg-[#2563EB]"
                    >
                        {{ showAllTutors ? 'Tampilkan Lebih Sedikit ↑' : 'Lihat Semua Tenaga Pengajar →' }}
                    </button>
                    <Link
                        v-else
                        href="/daftar-tutor"
                        class="inline-flex items-center gap-2 rounded-xl bg-[#1E40AF] px-6 py-3 text-xs font-bold text-white shadow-sm transition hover:bg-[#2563EB]"
                    >
                        Lihat Semua Tenaga Pengajar →
                    </Link>
                    <p class="mt-2 text-[11px] text-slate-500">
                        Kenalan dengan {{ stats.activeTutors > 4 ? stats.activeTutors + '+' : '15+' }} tutor profesional kami
                    </p>
                </div>
            </div>
        </section>

        <!-- 7. DUAL CALL-TO-ACTION CARDS -->
        <section class="border-t border-slate-100 bg-white py-12 sm:py-16">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                    <!-- LEFT CARD (ROYAL BLUE FILLED) -->
                    <div
                        data-reveal
                        class="rounded-2xl bg-[#2563EB] p-6 text-white shadow-md sm:p-8"
                    >
                        <span class="inline-block rounded-md bg-white/15 px-2.5 py-1 text-[11px] font-bold text-blue-100">
                            Untuk Siswa & Orang Tua
                        </span>
                        <h3 class="mt-3.5 text-xl font-extrabold sm:text-2xl">
                            Siap Meningkatkan Prestasi Akademik?
                        </h3>
                        <p class="mt-2 text-xs leading-relaxed text-blue-100 sm:text-sm">
                            Daftarkan diri secara online dalam 2 menit. Setelah diverifikasi Admin, akun Portal Belajar Anda langsung aktif.
                        </p>
                        <div class="mt-6 flex flex-col gap-3 sm:flex-row sm:flex-wrap">
                            <Link
                                href="/daftar-siswa"
                                class="rounded-xl bg-white px-5 py-3 text-center text-xs font-extrabold text-[#1E40AF] shadow-xs transition hover:bg-blue-50"
                            >
                                Isi Formulir Pendaftaran Siswa →
                            </Link>
                            <Link
                                href="/cek-pendaftaran-siswa"
                                class="rounded-xl border border-white/30 bg-white/10 px-5 py-3 text-center text-xs font-bold text-white transition hover:bg-white/20"
                            >
                                Cek Status Pendaftaran
                            </Link>
                        </div>
                    </div>

                    <!-- RIGHT CARD (LIGHT BLUE BORDER) -->
                    <div
                        data-reveal
                        style="transition-delay: 100ms"
                        class="rounded-2xl border border-blue-200 bg-[#EFF6FF] p-6 sm:p-8"
                    >
                        <span class="inline-block rounded-md bg-[#DBEAFE] px-2.5 py-1 text-[11px] font-bold text-[#1E40AF]">
                            Karier Tenaga Pengajar
                        </span>
                        <h3 class="mt-3.5 text-xl font-extrabold text-[#0F172A] sm:text-2xl">
                            Punya Passion Mengajar & Membimbing?
                        </h3>
                        <p class="mt-2 text-xs leading-relaxed text-slate-600 sm:text-sm">
                            Bergabunglah menjadi bagian dari tim Tutor BimbelPro. Ajukan lamaran lengkap dengan CV dan pantau proses seleksinya secara online.
                        </p>
                        <div class="mt-6 flex flex-col gap-3 sm:flex-row sm:flex-wrap">
                            <Link
                                href="/daftar-tutor"
                                class="rounded-xl bg-[#1E40AF] px-5 py-3 text-center text-xs font-bold text-white shadow-xs transition hover:bg-[#2563EB]"
                            >
                                Daftar Jadi Calon Tutor →
                            </Link>
                            <Link
                                href="/informasi-pendaftaran/cek"
                                class="rounded-xl border border-slate-300 bg-white px-5 py-3 text-center text-xs font-bold text-slate-700 transition hover:border-blue-300 hover:text-[#1E40AF]"
                            >
                                Cek Status Lamaran Tutor
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- 8. FOOTER (DEEP NAVY #0F172A) -->
        <footer class="bg-[#0F172A] pt-14 pb-8 text-slate-300">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 gap-8 border-b border-slate-800 pb-10 sm:grid-cols-2 lg:grid-cols-5">
                    <!-- Brand -->
                    <div class="lg:col-span-2">
                        <div class="flex items-center gap-2.5">
                            <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#2563EB] text-white">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="m2 10 10-6 10 6-10 6-10-6Z" />
                                    <path d="M6 12.5v4.5c3.5 3 8.5 3 12 0v-4.5" />
                                    <path d="M22 10v6" />
                                </svg>
                            </div>
                            <span class="text-lg font-extrabold tracking-tight text-white">BimbelPro</span>
                        </div>
                        <p class="mt-3 max-w-sm text-xs leading-relaxed text-slate-400">
                            Sistem informasi dan manajemen bimbingan belajar terpadu untuk pendampingan akademik SD, SMP, SMA, hingga persiapan UTBK.
                        </p>
                    </div>

                    <!-- Program Belajar -->
                    <div>
                        <h4 class="text-xs font-extrabold tracking-wider text-white uppercase">Program Belajar</h4>
                        <ul class="mt-3.5 space-y-2 text-xs text-slate-400">
                            <li v-for="cls in classrooms.slice(0, 4)" :key="cls.id">
                                <a href="#program-kelas" class="transition hover:text-white">{{ cls.name }}</a>
                            </li>
                            <li v-if="classrooms.length === 0">
                                <a href="#program-kelas" class="transition hover:text-white">Lihat Semua Kelas</a>
                            </li>
                        </ul>
                    </div>

                    <!-- Tautan Cepat -->
                    <div>
                        <h4 class="text-xs font-extrabold tracking-wider text-white uppercase">Tautan Cepat</h4>
                        <ul class="mt-3.5 space-y-2 text-xs text-slate-400">
                            <li><a href="#program-kelas" class="transition hover:text-white">Program & Biaya</a></li>
                            <li><a href="#daftar-tutor" class="transition hover:text-white">Tenaga Pengajar</a></li>
                            <li><Link href="/cek-pendaftaran-siswa" class="transition hover:text-white">Cek Status Siswa</Link></li>
                            <li><Link href="/informasi-pendaftaran/cek" class="transition hover:text-white">Cek Status Tutor</Link></li>
                        </ul>
                    </div>

                    <!-- Hubungi Kami & Alamat -->
                    <div>
                        <h4 class="text-xs font-extrabold tracking-wider text-white uppercase">Hubungi Kami</h4>
                        <ul class="mt-3.5 space-y-2 text-xs text-slate-400">
                            <li>📞 +62 812-3456-7890</li>
                            <li>✉️ kontak@bimbelpro.com</li>
                            <li class="pt-1 text-slate-400">📍 Bandar Lampung, Lampung, Indonesia</li>
                        </ul>
                    </div>
                </div>

                <div class="pt-6 text-center text-xs text-slate-500">
                    © 2026 BimbelPro Management System • Sistem Informasi Bimbingan Belajar Terpadu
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
    transform: translateY(20px);
    transition:
        opacity 0.6s cubic-bezier(0.22, 1, 0.36, 1),
        transform 0.6s cubic-bezier(0.22, 1, 0.36, 1);
    will-change: opacity, transform;
}

[data-reveal].is-visible {
    opacity: 1;
    transform: translateY(0);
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
}
</style>
