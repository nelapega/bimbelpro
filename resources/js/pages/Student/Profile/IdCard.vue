<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{
    user: {
        id: number;
        name: string;
        email: string;
        avatar: string | null;
    };
    student: {
        nis: string;
        name: string;
        grade_level: string;
        school_origin: string | null;
        parent_name: string | null;
        parent_phone: string | null;
        joined_at: string | null;
        classroom?: {
            name: string;
            subject: string;
            level: string | null;
        } | null;
        academic_period?: {
            name: string;
        } | null;
    };
}>();

const initials = computed(() => {
    const parts = (props.student.name || props.user.name || 'S').trim().split(' ');
    return parts.slice(0, 2).map((p) => p[0]?.toUpperCase()).join('');
});

function printCard() {
    window.print();
}
</script>

<template>
    <Head :title="`Kartu Pelajar - ${student.nis}`" />

    <div class="min-h-screen bg-[#FAF8FF] py-10 font-['Plus_Jakarta_Sans'] text-slate-800 print:bg-white print:py-4">
        <div class="mx-auto max-w-4xl px-4 sm:px-6">
            <!-- BAR NAVIGASI ATAS (TERSEMBUNYI SAAT PRINT) -->
            <div class="mb-8 flex flex-wrap items-center justify-between gap-3 print:hidden">
                <Link
                    href="/siswa/profil"
                    class="rounded-xl border border-purple-200 bg-white px-4 py-2.5 text-xs font-bold text-purple-900 shadow-xs hover:bg-purple-50"
                >
                    ← Kembali ke Profil
                </Link>

                <button
                    type="button"
                    @click="printCard"
                    class="rounded-xl bg-purple-600 px-5 py-2.5 text-xs font-bold text-white shadow-sm hover:bg-purple-700"
                >
                    🖨️ Cetak Kartu / Simpan PDF
                </button>
            </div>

            <div class="mb-6 text-center print:hidden">
                <h1 class="text-xl font-extrabold text-slate-900">Kartu Identitas Siswa Digital</h1>
                <p class="mt-1 text-xs text-slate-500">
                    Gunakan kartu ini sebagai tanda pengenal resmi saat mengikuti kelas maupun ujian Tryout BimbelPro.
                </p>
            </div>

            <!-- KARTU PELAJAR (TAMPAK DEPAN & BELAKANG) -->
            <div class="grid grid-cols-1 gap-6 md:grid-cols-2 print:grid-cols-2 print:gap-4">
                <!-- SISI DEPAN KARTU -->
                <div class="overflow-hidden rounded-3xl border border-purple-200 bg-white shadow-lg print:shadow-none">
                    <!-- HEADER KARTU -->
                    <div class="bg-[#260645] px-6 py-4 text-white">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2.5">
                                <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-purple-600 text-white">
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="m2 10 10-6 10 6-10 6-10-6Z" />
                                        <path d="M6 12.5v4.5c3.5 3 8.5 3 12 0v-4.5" />
                                    </svg>
                                </div>
                                <div>
                                    <p class="text-base leading-none font-extrabold tracking-tight">
                                        Bimbel<span class="text-purple-300">Pro</span>
                                    </p>
                                    <p class="mt-0.5 text-[9px] font-bold tracking-[2px] text-purple-200 uppercase">
                                        Kartu Pelajar Resmi
                                    </p>
                                </div>
                            </div>

                            <span class="rounded-full bg-emerald-500/20 px-2.5 py-1 text-[10px] font-extrabold text-emerald-300 ring-1 ring-emerald-400/30">
                                SISWA AKTIF
                            </span>
                        </div>
                    </div>

                    <!-- ISI UTAMA KARTU -->
                    <div class="p-6">
                        <div class="flex items-center gap-4">
                            <div class="flex h-24 w-20 shrink-0 items-center justify-center overflow-hidden rounded-2xl border-2 border-purple-200 bg-purple-100 text-xl font-extrabold text-purple-900">
                                <img
                                    v-if="user.avatar"
                                    :src="`/storage/${user.avatar}`"
                                    :alt="student.name"
                                    class="h-full w-full object-cover"
                                />
                                <span v-else>{{ initials }}</span>
                            </div>

                            <div class="min-w-0 flex-1">
                                <span class="inline-block rounded-md bg-purple-100 px-2.5 py-0.5 text-xs font-extrabold text-purple-900">
                                    NIS: {{ student.nis }}
                                </span>
                                <h2 class="mt-1.5 text-lg leading-snug font-extrabold text-slate-900">
                                    {{ student.name }}
                                </h2>
                                <p class="mt-0.5 text-xs font-semibold text-slate-600">
                                    {{ student.grade_level }} · {{ student.school_origin ?? 'Siswa BimbelPro' }}
                                </p>
                            </div>
                        </div>

                        <div class="mt-5 grid grid-cols-2 gap-2.5 rounded-2xl border border-purple-100 bg-purple-50/50 p-3.5 text-xs">
                            <div>
                                <span class="block text-[10px] font-bold text-purple-800 uppercase">Program Kelas</span>
                                <p class="mt-0.5 font-extrabold text-slate-900">
                                    {{ student.classroom?.name ?? '-' }}
                                </p>
                            </div>
                            <div>
                                <span class="block text-[10px] font-bold text-purple-800 uppercase">Periode Aktif</span>
                                <p class="mt-0.5 font-bold text-slate-800">
                                    {{ student.academic_period?.name ?? '2026/2027' }}
                                </p>
                            </div>
                        </div>

                        <!-- STRIP VALIDASI -->
                        <div class="mt-4 flex items-center justify-between border-t border-slate-100 pt-3 text-[10px] text-slate-500">
                            <span>ID Verifikasi: <strong>{{ student.nis }}-BP</strong></span>
                            <span class="font-bold text-purple-800">bimbelpro.id</span>
                        </div>
                    </div>
                </div>

                <!-- SISI BELAKANG KARTU (KETENTUAN & PENGESAHAN) -->
                <div class="flex flex-col justify-between overflow-hidden rounded-3xl border border-purple-200 bg-white p-6 shadow-lg print:shadow-none">
                    <div>
                        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                            <span class="text-xs font-extrabold tracking-wider text-purple-900 uppercase">
                                Ketentuan Penggunaan Kartu
                            </span>
                            <span class="text-xs font-bold text-slate-400">BimbelPro</span>
                        </div>

                        <ol class="mt-3.5 list-decimal space-y-2 pl-4 text-xs leading-relaxed text-slate-600">
                            <li>Kartu ini adalah identitas resmi peserta didik aktif di lembaga bimbingan belajar <strong>BimbelPro</strong>.</li>
                            <li>Wajib dibawa saat mengikuti kegiatan belajar tatap muka, konsultasi tutor, dan pelaksanaan Simulasi Tryout.</li>
                            <li>Kartu bersifat pribadi dan tidak dapat dipindahtangankan kepada pihak lain.</li>
                            <li>Apabila kartu ini ditemukan, mohon dikembalikan ke sekretariat BimbelPro terdekat.</li>
                        </ol>
                    </div>

                    <div class="mt-6 flex items-end justify-between border-t border-slate-100 pt-4 text-xs">
                        <div>
                            <p class="text-[10px] text-slate-400">Kontak Wali Terdaftar</p>
                            <p class="font-bold text-slate-800">{{ student.parent_name ?? '-' }}</p>
                            <p class="text-[11px] text-slate-500">{{ student.parent_phone ?? '-' }}</p>
                        </div>

                        <div class="text-right">
                            <p class="text-[10px] text-slate-400">Disahkan oleh,</p>
                            <p class="mt-5 font-extrabold text-slate-900 underline">Koordinator Akademik</p>
                            <p class="text-[10px] font-bold text-purple-700">BimbelPro Indonesia</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
@media print {
    body {
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
}
</style>