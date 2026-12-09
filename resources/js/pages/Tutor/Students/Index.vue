<script setup lang="ts">
import TutorLayout from '@/layouts/TutorLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps<{
    students: {
        id: number;
        nis: string;
        name: string;
        grade_level: string;
        school_origin: string | null;
        classroom?: { id: number; name: string; level: string | null } | null;
    }[];
    classrooms: { id: number; name: string; level: string | null }[];
    selectedClassroom: number | null;
}>();

const filterClassroom = ref<number | string>(props.selectedClassroom ?? '');

function applyFilter() {
    router.get(
        '/tutor/siswa',
        filterClassroom.value ? { classroom_id: filterClassroom.value } : {},
        { preserveState: true, replace: true }
    );
}
</script>

<template>
    <TutorLayout>
        <Head title="Daftar Siswa" />

        <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900">Daftar Siswa Binaan</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Data akademik siswa aktif pada kelas yang Anda ampu.
                </p>
            </div>

            <select
                v-model="filterClassroom"
                @change="applyFilter"
                class="rounded-xl border border-purple-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-700"
            >
                <option value="">Semua Kelas Saya</option>
                <option v-for="c in classrooms" :key="c.id" :value="c.id">{{ c.name }}</option>
            </select>
        </div>

        <div class="overflow-hidden rounded-2xl border border-purple-100 bg-white shadow-sm">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-purple-100 bg-purple-50/60 text-xs font-bold text-purple-950 uppercase">
                    <tr>
                        <th class="px-5 py-3.5">NIS</th>
                        <th class="px-5 py-3.5">Nama Siswa</th>
                        <th class="px-5 py-3.5">Kelas & Level</th>
                        <th class="px-5 py-3.5">Jenjang & Asal Sekolah</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <tr v-for="st in students" :key="st.id" class="hover:bg-purple-50/30">
                        <td class="px-5 py-4 text-xs font-bold text-purple-700">{{ st.nis }}</td>
                        <td class="px-5 py-4 font-bold text-slate-900">{{ st.name }}</td>
                        <td class="px-5 py-4 text-xs font-semibold text-slate-700">
                            {{ st.classroom?.name ?? '-' }}
                            <span v-if="st.classroom?.level" class="ml-1 rounded bg-purple-100 px-2 py-0.5 text-[10px] font-bold text-purple-800">
                                {{ st.classroom.level }}
                            </span>
                        </td>
                        <td class="px-5 py-4 text-xs text-slate-600">
                            {{ st.grade_level }} · {{ st.school_origin ?? '-' }}
                        </td>
                    </tr>
                    <tr v-if="students.length === 0">
                        <td colspan="4" class="px-5 py-8 text-center text-sm text-slate-400">
                            Belum ada siswa terdaftar di kelas Anda.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </TutorLayout>
</template>