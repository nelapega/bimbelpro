<script setup lang="ts">
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

interface Classroom {
    id: number;
    name: string;
    subject: string;
    grade_level: string;
    level: string | null;
    tutor_id: number | null;
    academic_period_id: number | null;
    capacity: number;
    monthly_fee: number | string;
    room: string | null;
    status: string;
    students_count: number;
    tutor?: { id: number; name: string } | null;
    academic_period?: { id: number; name: string; is_active: boolean } | null;
}

const props = defineProps<{
    classrooms: Classroom[];
    tutors: { id: number; name: string }[];
    academicPeriods: { id: number; name: string; is_active: boolean }[];
}>();

const showModal = ref(false);
const editingId = ref<number | null>(null);

const activePeriod = props.academicPeriods.find((p) => p.is_active);

const form = useForm({
    name: '',
    subject: '',
    grade_level: 'SMA',
    level: 'Reguler',
    tutor_id: '' as number | string,
    academic_period_id: (activePeriod?.id ?? '') as number | string,
    capacity: 20,
    monthly_fee: 500000,
    room: '',
    status: 'aktif',
});

function openCreate() {
    editingId.value = null;
    form.reset();
    form.academic_period_id = activePeriod?.id ?? '';
    showModal.value = true;
}

function openEdit(item: Classroom) {
    editingId.value = item.id;
    form.name = item.name;
    form.subject = item.subject;
    form.grade_level = item.grade_level;
    form.level = item.level ?? '';
    form.tutor_id = item.tutor_id ?? '';
    form.academic_period_id = item.academic_period_id ?? '';
    form.capacity = item.capacity;
    form.monthly_fee = Number(item.monthly_fee);
    form.room = item.room ?? '';
    form.status = item.status;
    showModal.value = true;
}

function submit() {
    if (editingId.value) {
        form.put(`/admin/kelas/${editingId.value}`, {
            onSuccess: () => (showModal.value = false),
        });
    } else {
        form.post('/admin/kelas', {
            onSuccess: () => (showModal.value = false),
        });
    }
}

function deleteItem(id: number) {
    if (confirm('Hapus kelas ini?')) {
        router.delete(`/admin/kelas/${id}`);
    }
}

function formatRupiah(val: number | string) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(Number(val));
}
</script>

<template>
    <AdminLayout>
        <Head title="Data Kelas" />

        <div
            class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-center"
        >
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900">
                    Data Kelas & Program Belajar
                </h1>
                <p class="mt-1 text-sm text-slate-500">
                    Atur kelas, tingkatan level, semester aktif, tarif SPP
                    bulanan, dan penugasan Tutor.
                </p>
            </div>
            <button
                @click="openCreate"
                class="rounded-xl bg-purple-600 px-5 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-purple-700"
            >
                + Tambah Kelas Baru
            </button>
        </div>

        <div
            class="overflow-hidden rounded-2xl border border-purple-100 bg-white shadow-sm"
        >
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead
                        class="border-b border-purple-100 bg-purple-50/60 text-xs font-bold text-purple-950 uppercase"
                    >
                        <tr>
                            <th class="px-5 py-3.5">Nama Kelas & Mapel</th>
                            <th class="px-5 py-3.5">Jenjang & Level</th>
                            <th class="px-5 py-3.5">Tutor Pengampu</th>
                            <th class="px-5 py-3.5">Tarif / Bulan</th>
                            <th class="px-5 py-3.5">Kapasitas</th>
                            <th class="px-5 py-3.5">Status</th>
                            <th class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr
                            v-for="item in classrooms"
                            :key="item.id"
                            class="hover:bg-purple-50/30"
                        >
                            <td class="px-5 py-4">
                                <p class="font-bold text-slate-900">
                                    {{ item.name }}
                                </p>
                                <p class="text-xs text-slate-500">
                                    {{ item.subject }}
                                    <span
                                        v-if="item.academic_period"
                                        class="text-purple-700"
                                    >
                                        · {{ item.academic_period.name }}
                                    </span>
                                </p>
                            </td>
                            <td class="px-5 py-4">
                                <span
                                    class="rounded-lg bg-purple-100 px-2.5 py-1 text-xs font-bold text-purple-800"
                                >
                                    {{ item.grade_level }}
                                </span>
                                <span
                                    v-if="item.level"
                                    class="ml-1.5 rounded-lg bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-700"
                                >
                                    {{ item.level }}
                                </span>
                            </td>
                            <td
                                class="px-5 py-4 text-xs font-semibold text-slate-700"
                            >
                                {{ item.tutor?.name ?? 'Belum ditentukan' }}
                                <span
                                    v-if="item.room"
                                    class="block text-[11px] font-normal text-slate-400"
                                >
                                    {{ item.room }}
                                </span>
                            </td>
                            <td
                                class="px-5 py-4 text-xs font-bold text-slate-900"
                            >
                                {{ formatRupiah(item.monthly_fee) }}
                            </td>
                            <td class="px-5 py-4 text-xs text-slate-600">
                                <span class="font-bold text-slate-900">{{
                                    item.students_count
                                }}</span>
                                / {{ item.capacity }} siswa
                            </td>
                            <td class="px-5 py-4">
                                <span
                                    class="rounded-full px-2.5 py-1 text-xs font-bold capitalize"
                                    :class="
                                        item.status === 'aktif'
                                            ? 'bg-emerald-100 text-emerald-800'
                                            : 'bg-slate-100 text-slate-600'
                                    "
                                >
                                    {{ item.status }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-right text-xs font-bold">
                                <div class="flex justify-end gap-2">
                                    <button
                                        @click="openEdit(item)"
                                        class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-slate-700 hover:bg-slate-50"
                                    >
                                        Edit
                                    </button>
                                    <button
                                        @click="deleteItem(item.id)"
                                        class="rounded-lg border border-rose-200 px-2.5 py-1.5 text-rose-600 hover:bg-rose-50"
                                    >
                                        Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="classrooms.length === 0">
                            <td
                                colspan="7"
                                class="px-5 py-8 text-center text-sm text-slate-400"
                            >
                                Belum ada data kelas.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- MODAL FORM KELAS -->
        <div
            v-if="showModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs"
        >
            <div class="w-full max-w-xl rounded-2xl bg-white p-6 shadow-2xl">
                <h2 class="mb-4 text-lg font-extrabold text-slate-900">
                    {{ editingId ? 'Edit Data Kelas' : 'Tambah Kelas Baru' }}
                </h2>

                <form
                    @submit.prevent="submit"
                    class="grid grid-cols-1 gap-4 sm:grid-cols-2"
                >
                    <div class="sm:col-span-2">
                        <label
                            class="mb-1 block text-xs font-bold text-slate-700"
                            >Nama Kelas</label
                        >
                        <input
                            v-model="form.name"
                            type="text"
                            placeholder="Contoh: 12 IPA - UTBK SNBT Unggulan"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm"
                            required
                        />
                    </div>

                    <div>
                        <label
                            class="mb-1 block text-xs font-bold text-slate-700"
                            >Mata Pelajaran</label
                        >
                        <input
                            v-model="form.subject"
                            type="text"
                            placeholder="Matematika / Fisika / Bahasa Inggris"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm"
                            required
                        />
                    </div>

                    <div>
                        <label
                            class="mb-1 block text-xs font-bold text-slate-700"
                            >Periode Semester</label
                        >
                        <select
                            v-model="form.academic_period_id"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm"
                        >
                            <option value="">-- Pilih Semester --</option>
                            <option
                                v-for="p in academicPeriods"
                                :key="p.id"
                                :value="p.id"
                            >
                                {{ p.name }} {{ p.is_active ? '(Aktif)' : '' }}
                            </option>
                        </select>
                    </div>

                    <div>
                        <label
                            class="mb-1 block text-xs font-bold text-slate-700"
                            >Jenjang Pendidikan</label
                        >
                        <select
                            v-model="form.grade_level"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm"
                        >
                            <option value="SD">SD</option>
                            <option value="SMP">SMP</option>
                            <option value="SMA">SMA</option>
                            <option value="UTBK">UTBK / Alumni</option>
                        </select>
                    </div>

                    <div>
                        <label
                            class="mb-1 block text-xs font-bold text-slate-700"
                            >Level Kelas</label
                        >
                        <input
                            v-model="form.level"
                            type="text"
                            placeholder="Basic / Reguler / Intermediate / Intensif"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm"
                        />
                    </div>

                    <div>
                        <label
                            class="mb-1 block text-xs font-bold text-slate-700"
                            >Tutor Penanggung Jawab</label
                        >
                        <select
                            v-model="form.tutor_id"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm"
                        >
                            <option value="">-- Pilih Tutor --</option>
                            <option
                                v-for="t in tutors"
                                :key="t.id"
                                :value="t.id"
                            >
                                {{ t.name }}
                            </option>
                        </select>
                    </div>

                    <div>
                        <label
                            class="mb-1 block text-xs font-bold text-slate-700"
                            >Tarif SPP / Bulan (Rp)</label
                        >
                        <input
                            v-model="form.monthly_fee"
                            type="number"
                            min="0"
                            step="10000"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm"
                            required
                        />
                    </div>

                    <div>
                        <label
                            class="mb-1 block text-xs font-bold text-slate-700"
                            >Kapasitas Siswa</label
                        >
                        <input
                            v-model="form.capacity"
                            type="number"
                            min="1"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm"
                            required
                        />
                    </div>

                    <div>
                        <label
                            class="mb-1 block text-xs font-bold text-slate-700"
                            >Ruang / Lokasi</label
                        >
                        <input
                            v-model="form.room"
                            type="text"
                            placeholder="Ruang Galileo / Online Zoom"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm"
                        />
                    </div>

                    <div class="sm:col-span-2">
                        <label
                            class="mb-1 block text-xs font-bold text-slate-700"
                            >Status Kelas</label
                        >
                        <select
                            v-model="form.status"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm"
                        >
                            <option value="aktif">Aktif</option>
                            <option value="nonaktif">Nonaktif</option>
                            <option value="selesai">Selesai</option>
                        </select>
                    </div>

                    <div class="mt-2 flex justify-end gap-2 sm:col-span-2">
                        <button
                            type="button"
                            @click="showModal = false"
                            class="rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-bold text-slate-600"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="rounded-xl bg-purple-600 px-5 py-2.5 text-xs font-bold text-white hover:bg-purple-700"
                        >
                            Simpan Kelas
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AdminLayout>
</template>
