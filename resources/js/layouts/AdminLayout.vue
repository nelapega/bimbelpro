<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const page = usePage();
const currentPath = computed(() => page.url);
const mobileMenuOpen = ref(false);

interface MenuItem {
    label: string;
    icon: string;
    href: string;
    badge?: string;
}

const menuGroups: { title: string; items: MenuItem[] }[] = [
    {
        title: 'MENU UTAMA',
        items: [
            { label: 'Dashboard', icon: '▦', href: '/admin/dashboard' },
            { label: 'Periode Semester', icon: '◈', href: '/admin/semester' },
        ],
    },
    {
        title: 'MANAJEMEN AKADEMIK',
        items: [
            { label: 'Pendaftaran Siswa', icon: '✦', href: '/admin/pendaftaran-siswa', badge: 'Baru' },
            { label: 'Data Siswa', icon: '♙', href: '/admin/siswa' },
            { label: 'Pendaftaran Tutor', icon: '❖', href: '/admin/pendaftaran-tutor' },
            { label: 'Data Tutor', icon: '🎓', href: '/admin/tutor' },
            { label: 'Data Kelas', icon: '▤', href: '/admin/kelas' },
            { label: 'Jadwal Belajar', icon: '◷', href: '/admin/jadwal' },
            { label: 'Rekap Absensi', icon: '✓', href: '/admin/absensi' },
        ],
    },
    {
        title: 'KEUANGAN & LAPORAN',
        items: [
            { label: 'Tagihan SPP', icon: '▭', href: '/admin/tagihan' },
            { label: 'Pembayaran', icon: '💳', href: '/admin/pembayaran' },
            { label: 'Laporan', icon: '📊', href: '/admin/laporan' },
        ],
    },
];

function isItemActive(href: string) {
    if (href === '/admin/dashboard') {
        return currentPath.value === '/admin/dashboard';
    }
    return currentPath.value.startsWith(href);
}

function logout() {
    mobileMenuOpen.value = false;
    router.post('/logout');
}
</script>

<template>
    <div class="min-h-screen bg-[#FAF8FF] font-['Plus_Jakarta_Sans'] text-slate-800 selection:bg-purple-500 selection:text-white">
        <!-- OVERLAY GELAP SAAT MENU MOBILE TERBUKA -->
        <div
            v-if="mobileMenuOpen"
            @click="mobileMenuOpen = false"
            class="fixed inset-0 z-40 bg-slate-900/60 backdrop-blur-xs lg:hidden"
        ></div>

        <!-- SIDEBAR (DESKTOP TETAP + DRAWER MOBILE) -->
        <aside
            class="fixed inset-y-0 left-0 z-50 flex w-[260px] flex-col border-r border-purple-900/40 bg-[#260645] text-white shadow-xl transition-transform duration-300 ease-in-out lg:z-40 lg:translate-x-0"
            :class="mobileMenuOpen ? 'translate-x-0' : '-translate-x-full'"
        >
            <div class="flex h-[80px] items-center justify-between border-b border-white/10 px-6">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-purple-500 to-indigo-500 shadow-md shadow-purple-900/30">
                        <svg class="h-6 w-6 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="m2 10 10-6 10 6-10 6-10-6Z" />
                            <path d="M6 12.5v4.5c3.5 3 8.5 3 12 0v-4.5" />
                        </svg>
                    </div>
                    <div>
                        <h1 class="text-xl font-extrabold tracking-tight">
                            Bimbel<span class="text-purple-300">Pro</span>
                        </h1>
                        <p class="text-[9px] font-bold tracking-[2px] text-purple-200">
                            ADMIN PANEL
                        </p>
                    </div>
                </div>

                <!-- TOMBOL TUTUP DI LAYAR HP -->
                <button
                    type="button"
                    @click="mobileMenuOpen = false"
                    aria-label="Tutup menu navigasi"
                    class="flex h-8 w-8 items-center justify-center rounded-lg bg-white/10 text-xs font-bold text-purple-200 transition hover:bg-white/20 hover:text-white lg:hidden"
                >
                    ✕
                </button>
            </div>

            <div class="scrollbar-thin flex-1 overflow-y-auto px-4 py-6">
                <div v-for="group in menuGroups" :key="group.title" class="mb-6">
                    <p class="mb-2.5 px-3 text-[10px] font-bold tracking-[1.8px] text-purple-300/70">
                        {{ group.title }}
                    </p>
                    <div class="space-y-1">
                        <Link
                            v-for="item in group.items"
                            :key="item.href"
                            :href="item.href"
                            @click="mobileMenuOpen = false"
                            class="flex items-center justify-between rounded-xl px-3.5 py-2.5 text-[13px] font-semibold transition"
                            :class="[
                                isItemActive(item.href)
                                    ? 'bg-gradient-to-r from-purple-600 to-indigo-600 text-white shadow-md shadow-purple-900/40'
                                    : 'text-purple-100/75 hover:bg-white/10 hover:text-white',
                            ]"
                        >
                            <span class="flex items-center gap-3">
                                <span class="flex h-6 w-6 items-center justify-center text-base">{{ item.icon }}</span>
                                {{ item.label }}
                            </span>
                            <span
                                v-if="item.badge"
                                class="rounded-full bg-purple-400/25 px-2 py-0.5 text-[10px] font-bold text-purple-200"
                            >
                                {{ item.badge }}
                            </span>
                        </Link>
                    </div>
                </div>
            </div>

            <div class="border-t border-white/10 bg-purple-950/40 p-4">
                <div class="mb-3 flex items-center gap-3 rounded-xl bg-white/10 p-3">
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center overflow-hidden rounded-full bg-gradient-to-tr from-purple-500 to-indigo-500 text-xs font-bold text-white shadow-sm">
                        <img
                            v-if="$page.props.auth?.user?.avatar"
                            :src="`/storage/${$page.props.auth.user.avatar}`"
                            alt="Foto Profil Admin"
                            class="h-full w-full object-cover"
                        />
                        <span v-else>A</span>
                    </div>
                    <div class="min-w-0">
                        <p class="truncate text-xs font-bold">{{ $page.props.auth?.user?.name ?? 'Admin BimbelPro' }}</p>
                        <p class="text-[10px] text-purple-200">Administrator</p>
                    </div>
                </div>

                <button
                    @click="logout"
                    class="flex w-full items-center justify-center gap-2 rounded-xl border border-white/10 bg-white/5 py-2.5 text-xs font-bold text-purple-100 transition hover:border-rose-400 hover:bg-rose-500/25 hover:text-white"
                >
                    <span>↪</span>
                    Keluar Sistem
                </button>
            </div>
        </aside>

        <!-- MAIN CONTENT -->
        <div class="min-h-screen lg:pl-[260px]">
            <header class="sticky top-0 z-30 flex h-[72px] items-center justify-between border-b border-purple-100/80 bg-white/80 px-4 backdrop-blur-xl sm:px-8">
                <div class="flex items-center gap-3">
                    <!-- TOMBOL HAMBURGER MOBILE -->
                    <button
                        type="button"
                        @click="mobileMenuOpen = true"
                        aria-label="Buka menu navigasi"
                        class="flex h-9 w-9 items-center justify-center rounded-xl border border-purple-200 bg-purple-50 text-purple-900 transition hover:bg-purple-100 lg:hidden"
                    >
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>

                    <div class="hidden h-2.5 w-2.5 animate-pulse rounded-full bg-purple-600 sm:block"></div>
                    <span class="text-xs font-extrabold tracking-wider text-purple-900 uppercase">
                        BimbelPro Admin Control
                    </span>
                </div>

                <div class="flex items-center gap-2.5 rounded-xl border border-purple-100 bg-purple-50/60 px-3 py-1.5">
                    <div class="flex h-7 w-7 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-purple-600 text-xs font-bold text-white">
                        <img
                            v-if="$page.props.auth?.user?.avatar"
                            :src="`/storage/${$page.props.auth.user.avatar}`"
                            alt="Foto Profil Admin"
                            class="h-full w-full object-cover"
                        />
                        <span v-else>A</span>
                    </div>
                    <span class="max-w-[120px] truncate text-xs font-bold text-slate-800 sm:max-w-none">
                        {{ $page.props.auth?.user?.name ?? 'Admin' }}
                    </span>
                </div>
            </header>

            <div v-if="$page.props.flash?.status" class="mx-4 mt-5 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-xs font-bold text-emerald-800 shadow-sm sm:mx-8">
                ✓ {{ $page.props.flash.status }}
            </div>

            <main class="p-4 sm:p-8">
                <slot />
            </main>
        </div>
    </div>
</template>