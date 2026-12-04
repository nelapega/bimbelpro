<script setup lang="ts">
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

interface AcademicPeriod {
    id: number;
    name: string;
    start_date: string;
    end_date: string;
    is_active: boolean;
    classrooms_count: number;
    students_count: number;
}

defineProps<{
    periods: AcademicPeriod[];
}>();

const editingId = ref<number | null>(null);

const form = useForm({
    name: '',
    start_date: '',
    end_date: '',
    is_active: false,
});

function submit() {
    if (editingId.value) {
        form.put(`/admin/semester/${editingId.value}`, {
            onSuccess: () => resetForm(),
        });
    } else {
        form.post('/admin/semester', {
            onSuccess: () => resetForm(),
        });
    }
}

function editPeriod(period: AcademicPeriod) {
    editingId.value = period.id;
    form.name = period.name;
    form.start_date = period.start_date.slice(0, 10);
    form.end_date = period.end_date.slice(0, 10);
    form.is_active = period.is_active;
}

function resetForm() {
    editingId.value = null;
    form.reset();
    form.clearErrors();
}

function setActive(id: number) {
    router.post(`/admin/semester/${id}/activate`);
}

function deletePeriod(id: number) {
    if (confirm('Hapus periode semester ini?')) {
        router.delete(`/admin/semester/${id}`);
    }
}

function formatDate(dateStr: string) {
    return new Date(dateStr).toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    });
}
</script>

<template>
    <AdminLayout>
        <Head title="Periode Semester" />

        <div class="mb-6">
            <h1 class="text-2xl font-extrabold text-slate-900">
                Periode Semester Akademik
            </h1>
            <p class="mt-1 text-sm text-slate-500">
                Kelola tahun ajaran dan semester aktif sebagai dasar kontrak
                belajar siswa.
            </p>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <!-- FORM TAMBAH / EDIT -->
            <div
                class="rounded-2xl border border-purple-100 bg-white p-6 shadow-sm"
            >
                <h2 class="mb-4 text-base font-bold text-slate-900">
                    {{
                        editingId
                            ? 'Edit Periode Semester'
                            : 'Tambah Semester Baru'
                    }}
                </h2>

                <form @submit.prevent="submit" class="space-y-4">
                    <div>
                        <label
                            class="mb-1.5 block text-xs font-bold text-slate-700"
                            >Nama Semester</label
                        >
                        <input
                            v-model="form.name"
                            type="text"
                            placeholder="Contoh: Semester Ganjil 2026/2027"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-purple-500 focus:outline-none"
                            required
                        />
                        <p
                            v-if="form.errors.name"
                            class="mt-1 text-xs text-rose-600"
                        >
                            {{ form.errors.name }}
                        </p>
                    </div>

                    <div>
                        <label
                            class="mb-1.5 block text-xs font-bold text-slate-700"
                            >Tanggal Mulai</label
                        >
                        <input
                            v-model="form.start_date"
                            type="date"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-purple-500 focus:outline-none"
                            required
                        />
                    </div>

                    <div>
                        <label
                            class="mb-1.5 block text-xs font-bold text-slate-700"
                            >Tanggal Selesai</label
                        >
                        <input
                            v-model="form.end_date"
                            type="date"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-purple-500 focus:outline-none"
                            required
                        />
                        <p
                            v-if="form.errors.end_date"
                            class="mt-1 text-xs text-rose-600"
                        >
                            {{ form.errors.end_date }}
                        </p>
                    </div>

                    <label
                        class="flex items-center gap-2.5 rounded-xl border border-purple-100 bg-purple-50/60 p-3 text-xs font-semibold text-purple-900"
                    >
                        <input
                            v-model="form.is_active"
                            type="checkbox"
                            class="rounded text-purple-600 focus:ring-purple-500"
                        />
                        Jadikan Semester Aktif Sekarang
                    </label>

                    <div class="flex gap-2 pt-2">
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="flex-1 rounded-xl bg-purple-600 px-4 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-purple-700 disabled:opacity-50"
                        >
                            {{
                                editingId
                                    ? 'Simpan Perubahan'
                                    : 'Simpan Semester'
                            }}
                        </button>
                        <button
                            v-if="editingId"
                            type="button"
                            @click="resetForm"
                            class="rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-bold text-slate-600 hover:bg-slate-50"
                        >
                            Batal
                        </button>
                    </div>
                </form>
            </div>

            <!-- DAFTAR SEMESTER -->
            <div class="lg:col-span-2">
                <div
                    class="overflow-hidden rounded-2xl border border-purple-100 bg-white shadow-sm"
                >
                    <table class="w-full text-left text-sm">
                        <thead
                            class="border-b border-purple-100 bg-purple-50/60 text-xs font-bold text-purple-950 uppercase"
                        >
                            <tr>
                                <th class="px-5 py-3.5">Periode</th>
                                <th class="px-5 py-3.5">Rentang Tanggal</th>
                                <th class="px-5 py-3.5">Kelas & Siswa</th>
                                <th class="px-5 py-3.5">Status</th>
                                <th class="px-5 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr
                                v-for="period in periods"
                                :key="period.id"
                                class="hover:bg-purple-50/30"
                            >
                                <td class="px-5 py-4 font-bold text-slate-900">
                                    {{ period.name }}
                                </td>
                                <td class="px-5 py-4 text-xs text-slate-600">
                                    {{ formatDate(period.start_date) }} –
                                    {{ formatDate(period.end_date) }}
                                </td>
                                <td class="px-5 py-4 text-xs text-slate-600">
                                    <span class="font-bold text-slate-800">{{
                                        period.classrooms_count
                                    }}</span>
                                    Kelas ·
                                    <span class="font-bold text-slate-800">{{
                                        period.students_count
                                    }}</span>
                                    Siswa
                                </td>
                                <td class="px-5 py-4">
                                    <span
                                        v-if="period.is_active"
                                        class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-bold text-emerald-800"
                                    >
                                        ● Aktif
                                    </span>
                                    <span
                                        v-else
                                        class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600"
                                    >
                                        Arsip
                                    </span>
                                </td>
                                <td
                                    class="px-5 py-4 text-right text-xs font-bold"
                                >
                                    <div
                                        class="flex items-center justify-end gap-2"
                                    >
                                        <button
                                            v-if="!period.is_active"
                                            @click="setActive(period.id)"
                                            class="rounded-lg bg-purple-100 px-2.5 py-1.5 text-purple-800 hover:bg-purple-200"
                                        >
                                            Aktifkan
                                        </button>
                                        <button
                                            @click="editPeriod(period)"
                                            class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-slate-700 hover:bg-slate-50"
                                        >
                                            Edit
                                        </button>
                                        <button
                                            v-if="!period.is_active"
                                            @click="deletePeriod(period.id)"
                                            class="rounded-lg border border-rose-200 px-2.5 py-1.5 text-rose-600 hover:bg-rose-50"
                                        >
                                            Hapus
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="periods.length === 0">
                                <td
                                    colspan="5"
                                    class="px-5 py-8 text-center text-sm text-slate-400"
                                >
                                    Belum ada data periode semester.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
