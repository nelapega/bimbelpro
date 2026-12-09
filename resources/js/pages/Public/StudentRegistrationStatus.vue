<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps<{
    query: string;
    registrations: {
        id: number;
        registration_number: string;
        name: string;
        email: string;
        grade_level: string;
        parent_name: string;
        parent_phone: string;
        status: 'pending' | 'diterima' | 'ditolak';
        admin_notes: string | null;
        classroom?: {
            name: string;
            subject: string;
            monthly_fee: number | string;
        } | null;
        student?: {
            nis: string;
            email: string;
        } | null;
    }[];
}>();

const searchInput = ref(props.query ?? '');

function search() {
    router.get('/cek-pendaftaran-siswa', { q: searchInput.value }, { preserveState: true });
}
</script>

<template>
    <Head title="Cek Status Pendaftaran Siswa | BimbelPro" />

    <div class="min-h-screen bg-[#FAF8FF] py-12 font-['Plus_Jakarta_Sans'] text-slate-800">
        <div class="mx-auto max-w-2xl px-4 sm:px-6">
            <div class="mb-6 flex items-center justify-between">
                <Link href="/" class="text-xs font-bold text-purple-700 hover:underline">
                    ← Kembali ke Beranda
                </Link>
                <Link href="/daftar-siswa" class="text-xs font-bold text-purple-700 hover:underline">
                    + Daftar Siswa Baru
                </Link>
            </div>

            <div
                v-if="$page.props.flash?.status"
                class="mb-5 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-xs font-bold text-emerald-800"
            >
                ✓ {{ $page.props.flash.status }}
            </div>

            <div class="rounded-3xl border border-purple-100 bg-white p-7 shadow-sm">
                <h1 class="text-2xl font-extrabold text-slate-900">Cek Status Pendaftaran Siswa</h1>
                <p class="mt-1 text-xs text-slate-500">
                    Masukkan Nomor Registrasi (contoh: <strong>REG-2026-001</strong>), Email Siswa, atau Nomor WhatsApp Orang Tua.
                </p>

                <form @submit.prevent="search" class="mt-5 flex gap-2">
                    <input
                        v-model="searchInput"
                        type="text"
                        placeholder="REG-2026-001 atau 62812..."
                        class="flex-1 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-900"
                        required
                    />
                    <button
                        type="submit"
                        class="rounded-xl bg-purple-600 px-5 py-2.5 text-xs font-bold text-white hover:bg-purple-700"
                    >
                        Cari Data
                    </button>
                </form>

                <div v-if="registrations.length > 0" class="mt-6 space-y-4">
                    <div
                        v-for="reg in registrations"
                        :key="reg.id"
                        class="rounded-2xl border border-purple-100 bg-purple-50/40 p-5"
                    >
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="rounded-lg bg-purple-100 px-2.5 py-1 text-xs font-extrabold text-purple-900">
                                {{ reg.registration_number }}
                            </span>
                            <span
                                class="rounded-full px-3 py-1 text-xs font-bold uppercase"
                                :class="{
                                    'bg-amber-100 text-amber-800': reg.status === 'pending',
                                    'bg-emerald-100 text-emerald-800': reg.status === 'diterima',
                                    'bg-rose-100 text-rose-700': reg.status === 'ditolak',
                                }"
                            >
                                {{
                                    reg.status === 'pending'
                                        ? '⏳ Menunggu Verifikasi Admin'
                                        : reg.status === 'diterima'
                                          ? '✓ Diterima & Aktif'
                                          : '✕ Ditolak'
                                }}
                            </span>
                        </div>

                        <h2 class="mt-3 text-lg font-extrabold text-slate-900">{{ reg.name }}</h2>
                        <p class="text-xs text-slate-600">
                            Program Pilihan: <strong>{{ reg.classroom?.name ?? '-' }}</strong>
                        </p>

                        <div
                            v-if="reg.status === 'diterima' && reg.student"
                            class="mt-4 rounded-xl border border-emerald-200 bg-white p-4 text-xs"
                        >
                            <p class="font-extrabold text-emerald-800">Akun Portal Belajar Sudah Aktif!</p>
                            <p class="mt-1 text-slate-700">NIS Siswa: <strong>{{ reg.student.nis }}</strong></p>
                            <p class="text-slate-700">Email Login: <strong>{{ reg.email }}</strong></p>
                            <p class="text-slate-700">Password Default: <strong>siswa123</strong></p>
                            <Link
                                href="/login"
                                class="mt-3 inline-block rounded-xl bg-purple-600 px-4 py-2 text-xs font-bold text-white hover:bg-purple-700"
                            >
                                Masuk ke Portal Siswa Sekarang →
                            </Link>
                        </div>

                        <p v-if="reg.admin_notes" class="mt-3 text-xs text-slate-600">
                            Catatan Admin: {{ reg.admin_notes }}
                        </p>
                    </div>
                </div>

                <p
                    v-else-if="query"
                    class="mt-6 rounded-xl bg-slate-50 p-5 text-center text-xs text-slate-500"
                >
                    Data pendaftaran dengan kata kunci "{{ query }}" tidak ditemukan.
                </p>
            </div>
        </div>
    </div>
</template>