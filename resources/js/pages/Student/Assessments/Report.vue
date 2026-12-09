<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';

defineProps<{
    student: {
        nis: string;
        name: string;
        grade_level: string;
        school_origin: string | null;
        parent_name: string | null;
        classroom?: {
            name: string;
            subject: string;
            level: string | null;
        } | null;
        academic_period?: {
            name: string;
        } | null;
    };
    assessments: {
        id: number;
        title: string;
        category: string;
        exam_date: string;
        score: number | string;
        notes: string | null;
        tutor?: { name: string } | null;
    }[];
    averageScore: number;
}>();

function getPredikat(score: number | string) {
    const num = Number(score);
    if (num >= 85) return 'A (Sangat Baik)';
    if (num >= 75) return 'B (Baik)';
    if (num >= 60) return 'C (Cukup)';
    return 'D (Perlu Pendampingan)';
}

function printReport() {
    window.print();
}
</script>

<template>
    <Head :title="`Rapor Perkembangan - ${student.nis}`" />

    <div class="min-h-screen bg-[#FAF8FF] py-10 font-['Plus_Jakarta_Sans'] text-slate-800 print:bg-white print:py-0">
        <div class="mx-auto max-w-4xl px-4 sm:px-6 print:max-w-full print:px-0">
            <div class="mb-6 flex items-center justify-between print:hidden">
                <Link
                    href="/siswa/nilai"
                    class="rounded-xl border border-purple-200 bg-white px-4 py-2.5 text-xs font-bold text-purple-900 shadow-xs hover:bg-purple-50"
                >
                    ← Kembali ke Nilai & Rapor
                </Link>

                <button
                    type="button"
                    @click="printReport"
                    class="rounded-xl bg-purple-600 px-5 py-2.5 text-xs font-bold text-white shadow-sm hover:bg-purple-700"
                >
                    🖨️ Cetak Rapor / Simpan PDF
                </button>
            </div>

            <div class="overflow-hidden rounded-3xl border border-purple-200 bg-white shadow-lg print:rounded-none print:border-slate-300 print:shadow-none">
                <div class="bg-[#260645] p-7 text-white">
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <span class="rounded-full bg-white/15 px-3 py-1 text-[10px] font-bold tracking-wider text-purple-200 uppercase">
                                Laporan Hasil Evaluasi Belajar
                            </span>
                            <h1 class="mt-2 text-2xl font-extrabold">
                                Rapor Perkembangan Siswa BimbelPro
                            </h1>
                            <p class="text-xs text-purple-200">
                                {{ student.academic_period?.name ?? 'Semester Aktif 2026/2027' }}
                            </p>
                        </div>

                        <div class="rounded-2xl bg-white/10 px-5 py-3 text-right">
                            <span class="block text-[10px] font-bold text-purple-200 uppercase">Rata-Rata Keseluruhan</span>
                            <span class="text-3xl font-extrabold text-white">{{ averageScore }}</span>
                        </div>
                    </div>
                </div>

                <div class="p-7">
                    <div class="mb-6 grid grid-cols-1 gap-4 rounded-2xl border border-purple-100 bg-purple-50/40 p-4 text-xs sm:grid-cols-2">
                        <div class="space-y-1">
                            <p><span class="text-slate-500">Nama Siswa:</span> <strong class="text-slate-900">{{ student.name }}</strong></p>
                            <p><span class="text-slate-500">Nomor Induk (NIS):</span> <strong>{{ student.nis }}</strong></p>
                            <p><span class="text-slate-500">Jenjang / Sekolah:</span> <strong>{{ student.grade_level }} · {{ student.school_origin ?? '-' }}</strong></p>
                        </div>
                        <div class="space-y-1">
                            <p><span class="text-slate-500">Program Kelas:</span> <strong class="text-slate-900">{{ student.classroom?.name ?? '-' }}</strong></p>
                            <p><span class="text-slate-500">Fokus Mata Pelajaran:</span> <strong>{{ student.classroom?.subject ?? '-' }}</strong></p>
                            <p><span class="text-slate-500">Orang Tua / Wali:</span> <strong>{{ student.parent_name ?? '-' }}</strong></p>
                        </div>
                    </div>

                    <div class="overflow-hidden rounded-2xl border border-slate-200">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-purple-50 font-bold text-purple-950 uppercase">
                                <tr>
                                    <th class="px-4 py-3">No</th>
                                    <th class="px-4 py-3">Tanggal</th>
                                    <th class="px-4 py-3">Nama Tryout / Evaluasi</th>
                                    <th class="px-4 py-3">Skor</th>
                                    <th class="px-4 py-3">Predikat</th>
                                    <th class="px-4 py-3">Catatan Pembimbing</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-for="(item, idx) in assessments" :key="item.id">
                                    <td class="px-4 py-3 font-bold">{{ idx + 1 }}</td>
                                    <td class="px-4 py-3 text-slate-600">{{ item.exam_date }}</td>
                                    <td class="px-4 py-3 font-bold text-slate-900">{{ item.title }}</td>
                                    <td class="px-4 py-3 text-sm font-extrabold text-purple-800">{{ item.score }}</td>
                                    <td class="px-4 py-3 font-semibold">{{ getPredikat(item.score) }}</td>
                                    <td class="px-4 py-3 text-slate-600">{{ item.notes || '-' }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-8 flex items-end justify-between text-xs">
                        <div>
                            <p class="text-slate-500">Mengetahui,</p>
                            <p class="mt-10 font-bold text-slate-800 underline">Orang Tua / Wali Murid</p>
                        </div>
                        <div class="text-right">
                            <p class="text-slate-500">Bandar Lampung, {{ new Date().toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' }) }}</p>
                            <p class="mt-10 font-extrabold text-slate-900 underline">Koordinator Akademik BimbelPro</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>