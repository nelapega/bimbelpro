<script setup lang="ts">
import StudentLayout from '@/layouts/StudentLayout.vue';
import { Head } from '@inertiajs/vue3';

defineProps<{
    classroom: { name: string; subject: string; level: string | null } | null;
    schedules: {
        id: number;
        day: string;
        start_time: string;
        end_time: string;
        room: string | null;
        topic: string | null;
        status: string;
        reschedule_date: string | null;
        reschedule_notes: string | null;
        tutor?: { name: string } | null;
    }[];
}>();
</script>

<template>
    <StudentLayout>
        <Head title="Jadwal Belajar" />

        <div class="mb-6">
            <h1 class="text-2xl font-extrabold text-slate-900">Jadwal Bimbingan Belajar</h1>
            <p class="mt-1 text-sm text-slate-500">
                Jadwal pertemuan mingguan untuk kelas <strong>{{ classroom?.name ?? '-' }}</strong>.
            </p>
        </div>

        <div class="overflow-hidden rounded-2xl border border-purple-100 bg-white shadow-sm">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-purple-100 bg-purple-50/60 text-xs font-bold text-purple-950 uppercase">
                    <tr>
                        <th class="px-5 py-3.5">Hari & Jam</th>
                        <th class="px-5 py-3.5">Topik & Ruang</th>
                        <th class="px-5 py-3.5">Tutor</th>
                        <th class="px-5 py-3.5">Status Jadwal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <tr v-for="sch in schedules" :key="sch.id" class="hover:bg-purple-50/30">
                        <td class="px-5 py-4">
                            <p class="font-bold text-purple-900">{{ sch.day }}</p>
                            <p class="text-xs text-slate-600">{{ sch.start_time }} - {{ sch.end_time }}</p>
                        </td>
                        <td class="px-5 py-4">
                            <p class="font-bold text-slate-900">{{ sch.topic ?? 'Sesuai silabus pertemuan' }}</p>
                            <p class="text-xs text-slate-500">Ruang: {{ sch.room ?? '-' }}</p>
                        </td>
                        <td class="px-5 py-4 text-xs font-semibold text-slate-700">
                            {{ sch.tutor?.name ?? '-' }}
                        </td>
                        <td class="px-5 py-4 text-xs">
                            <span
                                class="rounded-full px-2.5 py-1 font-bold capitalize"
                                :class="
                                    sch.status === 'dijadwalkan_ulang'
                                        ? 'bg-amber-100 text-amber-800'
                                        : 'bg-emerald-100 text-emerald-800'
                                "
                            >
                                {{ sch.status.replace('_', ' ') }}
                            </span>
                            <p v-if="sch.reschedule_date" class="mt-1 text-[11px] text-amber-700">
                                Diganti ke: {{ sch.reschedule_date.slice(0, 10) }}
                            </p>
                        </td>
                    </tr>
                    <tr v-if="schedules.length === 0">
                        <td colspan="4" class="px-5 py-8 text-center text-sm text-slate-400">
                            Belum ada jadwal belajar yang dipublikasikan.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </StudentLayout>
</template>