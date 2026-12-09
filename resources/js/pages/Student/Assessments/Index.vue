<script setup lang="ts">
import StudentLayout from '@/layouts/StudentLayout.vue';
import { Head } from '@inertiajs/vue3';

defineProps<{
    student?: {
        nis: string;
        name: string;
        classroom?: { name: string; subject: string } | null;
    } | null;
    assessments: {
        id: number;
        title: string;
        category: string;
        exam_date: string;
        score: number | string;
        notes: string | null;
        classroom?: { name: string; subject: string } | null;
        tutor?: { name: string } | null;
    }[];
    summary: {
        totalExams: number;
        averageScore: number;
        highestScore: number;
    };
}>();

function getGradeBadge(score: number | string) {
    const num = Number(score);
    if (num >= 85) return { label: 'A · Sangat Baik', cls: 'bg-emerald-100 text-emerald-800', bar: 'bg-emerald-500' };
    if (num >= 75) return { label: 'B · Baik', cls: 'bg-purple-100 text-purple-800', bar: 'bg-purple-600' };
    if (num >= 60) return { label: 'C · Cukup', cls: 'bg-amber-100 text-amber-800', bar: 'bg-amber-500' };
    return { label: 'D · Perlu Latihan', cls: 'bg-rose-100 text-rose-700', bar: 'bg-rose-500' };
}
</script>

<template>
    <StudentLayout>
        <Head title="Nilai Tryout & Rapor Belajar" />

        <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900">Nilai Tryout & Evaluasi Belajar</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Pantau perkembangan skor tryout, kuis, dan catatan pembimbingan langsung dari Tutor Anda.
                </p>
            </div>

            <a
                v-if="student && assessments.length > 0"
                href="/siswa/rapor"
                class="inline-flex items-center gap-2 rounded-xl bg-[#260645] px-4 py-2.5 text-xs font-bold text-white shadow-sm hover:bg-purple-900"
            >
                <span>📄</span>
                Cetak Rapor Perkembangan
            </a>
        </div>

        <!-- RINGKASAN PERFORMA -->
        <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="rounded-2xl border border-purple-100 bg-white p-5 shadow-sm">
                <span class="text-xs font-bold text-slate-500">Rata-Rata Skor</span>
                <p class="mt-1.5 text-3xl font-extrabold text-purple-700">{{ summary.averageScore }}</p>
                <p class="mt-0.5 text-xs text-slate-400">Skala maksimal 100</p>
            </div>

            <div class="rounded-2xl border border-purple-100 bg-white p-5 shadow-sm">
                <span class="text-xs font-bold text-slate-500">Skor Tertinggi</span>
                <p class="mt-1.5 text-3xl font-extrabold text-emerald-600">{{ summary.highestScore }}</p>
                <p class="mt-0.5 text-xs text-slate-400">Pencapaian terbaik semester ini</p>
            </div>

            <div class="rounded-2xl border border-purple-100 bg-white p-5 shadow-sm">
                <span class="text-xs font-bold text-slate-500">Total Evaluasi Diikuti</span>
                <p class="mt-1.5 text-3xl font-extrabold text-slate-900">{{ summary.totalExams }}x</p>
                <p class="mt-0.5 text-xs text-slate-400">Tryout, kuis & latihan</p>
            </div>
        </div>

        <!-- DAFTAR HASIL UJIAN -->
        <div class="space-y-4">
            <div
                v-for="item in assessments"
                :key="item.id"
                class="rounded-2xl border border-purple-100 bg-white p-5 shadow-sm"
            >
                <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-md bg-purple-100 px-2.5 py-0.5 text-[10px] font-extrabold text-purple-900 uppercase">
                                {{ item.category }}
                            </span>
                            <span class="text-xs font-semibold text-slate-500">{{ item.exam_date }}</span>
                            <span class="text-xs text-slate-400">· Tutor: {{ item.tutor?.name ?? '-' }}</span>
                        </div>

                        <h2 class="mt-1.5 text-base font-extrabold text-slate-900">{{ item.title }}</h2>
                        <p class="text-xs text-slate-500">{{ item.classroom?.name }} ({{ item.classroom?.subject }})</p>
                    </div>

                    <div class="flex items-center gap-3">
                        <span
                            class="rounded-full px-3 py-1 text-xs font-bold"
                            :class="getGradeBadge(item.score).cls"
                        >
                            {{ getGradeBadge(item.score).label }}
                        </span>
                        <div class="rounded-2xl bg-[#260645] px-4 py-2 text-center text-white">
                            <span class="block text-[9px] font-bold tracking-wider text-purple-200 uppercase">Skor</span>
                            <span class="text-xl font-extrabold">{{ item.score }}</span>
                        </div>
                    </div>
                </div>

                <!-- PROGRESS BAR SKOR -->
                <div class="mt-4 h-2 w-full overflow-hidden rounded-full bg-slate-100">
                    <div
                        class="h-full rounded-full transition-all"
                        :class="getGradeBadge(item.score).bar"
                        :style="{ width: `${Math.min(Number(item.score), 100)}%` }"
                    ></div>
                </div>

                <div v-if="item.notes" class="mt-3.5 rounded-xl border border-purple-100 bg-purple-50/50 p-3 text-xs text-purple-950">
                    <strong>Catatan Tutor:</strong> {{ item.notes }}
                </div>
            </div>

            <div
                v-if="assessments.length === 0"
                class="rounded-2xl border border-purple-100 bg-white p-10 text-center text-sm text-slate-400"
            >
                Belum ada hasil tryout atau evaluasi belajar yang dipublikasikan oleh Tutor.
            </div>
        </div>
    </StudentLayout>
</template>