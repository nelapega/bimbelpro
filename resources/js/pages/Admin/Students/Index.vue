<script setup lang="ts">
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

interface Student {
    id: number;
    user_id: number | null;
    classroom_id: number | null;
    academic_period_id: number | null;
    nis: string;
    name: string;
    email: string | null;
    phone: string | null;
    grade_level: string;
    school_origin: string | null;
    parent_name: string | null;
    parent_phone: string | null;
    address: string | null;
    status: string;
    classroom?: { id: number; name: string; level: string | null } | null;
    academic_period?: { id: number; name: string; is_active: boolean } | null;
}

const props = defineProps<{
    students: Student[];
    classrooms: {
        id: number;
        name: string;
        level: string | null;
        grade_level: string;
    }[];
    academicPeriods: { id: number; name: string; is_active: boolean }[];
    filters: { search?: string };
}>();

const search = ref(props.filters.search ?? '');
const showModal = ref(false);
const editingId = ref<number | null>(null);

const activeSemester = props.academicPeriods.find((p) => p.is_active);

const form = useForm({
    nis: '',
    name: '',
    email: '',
    phone: '',
    grade_level: 'SMA',
    school_origin: '',
    parent_name: '',
    parent_phone: '',
    address: '',
    classroom_id: '' as number | string,
    academic_period_id: (activeSemester?.id ?? '') as number | string,
    status: 'aktif',
    create_account: true,
});

function handleSearch() {
    router.get(
        '/admin/siswa',
        { search: search.value },
        { preserveState: true, replace: true },
    );
}

function openCreate() {
    editingId.value = null;
    form.reset();
    form.academic_period_id = activeSemester?.id ?? '';
    form.create_account = true;
    showModal.value = true;
}

function openEdit(st: Student) {
    editingId.value = st.id;
    form.nis = st.nis;
    form.name = st.name;
    form.email = st.email ?? '';
    form.phone = st.phone ?? '';
    form.grade_level = st.grade_level;
    form.school_origin = st.school_origin ?? '';
    form.parent_name = st.parent_name ?? '';
    form.parent_phone = st.parent_phone ?? '';
    form.address = st.address ?? '';
    form.classroom_id = st.classroom_id ?? '';
    form.academic_period_id = st.academic_period_id ?? '';
    form.status = st.status;
    showModal.value = true;
}

function submit() {
    if (editingId.value) {
        form.put(`/admin/siswa/${editingId.value}`, {
            onSuccess: () => (showModal.value = false),
        });
    } else {
        form.post('/admin/siswa', {
            onSuccess: () => (showModal.value = false),
        });
    }
}

function activateAccount(id: number) {
    router.post(`/admin/siswa/${id}/akun`);
}

function renewSemester(id: number) {
    router.post(`/admin/siswa/${id}/perpanjang`);
}

function deleteStudent(id: number) {
    if (confirm('Hapus data siswa ini?')) {
        router.delete(`/admin/siswa/${id}`);
    }
}
</script>

<template>
    <AdminLayout>
        <Head title="Data Siswa" />

        <div
            class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-center"
        >
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900">
                    Data Siswa & Portal Akun
                </h1>
                <p class="mt-1 text-sm text-slate-500">
                    Kelola biodata siswa, kontak WA orang tua, aktivasi login
                    portal siswa, dan perpanjangan semester.
                </p>
            </div>

            <div class="flex gap-2">
                <input
                    v-model="search"
                    @keyup.enter="handleSearch"
                    type="text"
                    placeholder="Cari nama / NIS / wali..."
                    class="rounded-xl border border-purple-200 bg-white px-3.5 py-2 text-xs focus:border-purple-500 focus:outline-none"
                />
                <button
                    @click="openCreate"
                    class="rounded-xl bg-purple-600 px-4 py-2.5 text-xs font-bold text-white shadow-sm hover:bg-purple-700"
                >
                    + Tambah Siswa
                </button>
            </div>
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
                            <th class="px-5 py-3.5">NIS & Nama Siswa</th>
                            <th class="px-5 py-3.5">Kelas & Semester</th>
                            <th class="px-5 py-3.5">Orang Tua / WA</th>
                            <th class="px-5 py-3.5">Akun Portal</th>
                            <th class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr
                            v-for="st in students"
                            :key="st.id"
                            class="hover:bg-purple-50/30"
                        >
                            <td class="px-5 py-4">
                                <span
                                    class="text-[11px] font-bold text-purple-700"
                                    >{{ st.nis }}</span
                                >
                                <p class="font-bold text-slate-900">
                                    {{ st.name }}
                                </p>
                                <p class="text-xs text-slate-500">
                                    {{ st.grade_level }} ·
                                    {{ st.school_origin ?? '-' }}
                                </p>
                            </td>
                            <td class="px-5 py-4">
                                <p class="text-xs font-bold text-slate-800">
                                    {{
                                        st.classroom?.name ??
                                        'Belum masuk kelas'
                                    }}
                                </p>
                                <p class="mt-0.5 text-[11px] text-slate-500">
                                    {{
                                        st.academic_period?.name ??
                                        'Belum ada semester'
                                    }}
                                </p>
                            </td>
                            <td class="px-5 py-4 text-xs">
                                <p class="font-bold text-slate-800">
                                    {{ st.parent_name ?? '-' }}
                                </p>
                                <p class="text-emerald-700">
                                    WA: {{ st.parent_phone ?? '-' }}
                                </p>
                            </td>
                            <td class="px-5 py-4">
                                <span
                                    v-if="st.user_id"
                                    class="inline-flex rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-bold text-emerald-800"
                                >
                                    ✓ Akun Aktif
                                </span>
                                <button
                                    v-else
                                    @click="activateAccount(st.id)"
                                    class="rounded-lg bg-amber-100 px-2.5 py-1 text-xs font-bold text-amber-800 hover:bg-amber-200"
                                >
                                    + Aktifkan Akun
                                </button>
                            </td>
                            <td class="px-5 py-4 text-right text-xs font-bold">
                                <div class="flex flex-wrap justify-end gap-1.5">
                                    <button
                                        v-if="
                                            activeSemester &&
                                            st.academic_period_id !==
                                                activeSemester.id
                                        "
                                        @click="renewSemester(st.id)"
                                        class="rounded-lg bg-purple-100 px-2.5 py-1.5 text-purple-800 hover:bg-purple-200"
                                    >
                                        Perpanjang Smt
                                    </button>
                                    <button
                                        @click="openEdit(st)"
                                        class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-slate-700 hover:bg-slate-50"
                                    >
                                        Edit
                                    </button>
                                    <button
                                        @click="deleteStudent(st.id)"
                                        class="rounded-lg border border-rose-200 px-2.5 py-1.5 text-rose-600 hover:bg-rose-50"
                                    >
                                        Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="students.length === 0">
                            <td
                                colspan="5"
                                class="px-5 py-8 text-center text-sm text-slate-400"
                            >
                                Belum ada data siswa.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- MODAL FORM SISWA -->
        <div
            v-if="showModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs"
        >
            <div
                class="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl"
            >
                <h2 class="mb-4 text-lg font-extrabold text-slate-900">
                    {{
                        editingId ? 'Edit Data Siswa' : 'Pendaftaran Siswa Baru'
                    }}
                </h2>

                <form
                    @submit.prevent="submit"
                    class="grid grid-cols-1 gap-4 sm:grid-cols-2"
                >
                    <div>
                        <label
                            class="mb-1 block text-xs font-bold text-slate-700"
                            >NIS (Nomor Induk Siswa)</label
                        >
                        <input
                            v-model="form.nis"
                            type="text"
                            placeholder="BP-2026-011"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm"
                            required
                        />
                    </div>

                    <div>
                        <label
                            class="mb-1 block text-xs font-bold text-slate-700"
                            >Nama Lengkap Siswa</label
                        >
                        <input
                            v-model="form.name"
                            type="text"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm"
                            required
                        />
                    </div>

                    <div>
                        <label
                            class="mb-1 block text-xs font-bold text-slate-700"
                            >Email Siswa (Untuk Login Portal)</label
                        >
                        <input
                            v-model="form.email"
                            type="email"
                            placeholder="nama@student.com"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm"
                        />
                    </div>

                    <div>
                        <label
                            class="mb-1 block text-xs font-bold text-slate-700"
                            >No. HP Siswa</label
                        >
                        <input
                            v-model="form.phone"
                            type="text"
                            placeholder="0812..."
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm"
                        />
                    </div>

                    <div>
                        <label
                            class="mb-1 block text-xs font-bold text-slate-700"
                            >Jenjang</label
                        >
                        <select
                            v-model="form.grade_level"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm"
                        >
                            <option value="SD">SD</option>
                            <option value="SMP">SMP</option>
                            <option value="SMA">SMA</option>
                            <option value="UTBK">UTBK</option>
                        </select>
                    </div>

                    <div>
                        <label
                            class="mb-1 block text-xs font-bold text-slate-700"
                            >Asal Sekolah</label
                        >
                        <input
                            v-model="form.school_origin"
                            type="text"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm"
                        />
                    </div>

                    <div>
                        <label
                            class="mb-1 block text-xs font-bold text-slate-700"
                            >Nama Orang Tua / Wali</label
                        >
                        <input
                            v-model="form.parent_name"
                            type="text"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm"
                            required
                        />
                    </div>

                    <div>
                        <label
                            class="mb-1 block text-xs font-bold text-slate-700"
                            >No. WhatsApp Orang Tua (Format 628...)</label
                        >
                        <input
                            v-model="form.parent_phone"
                            type="text"
                            placeholder="628123456789"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm"
                            required
                        />
                    </div>

                    <div>
                        <label
                            class="mb-1 block text-xs font-bold text-slate-700"
                            >Penempatan Kelas</label
                        >
                        <select
                            v-model="form.classroom_id"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm"
                        >
                            <option value="">-- Pilih Kelas --</option>
                            <option
                                v-for="c in classrooms"
                                :key="c.id"
                                :value="c.id"
                            >
                                {{ c.name }} {{ c.level ? `(${c.level})` : '' }}
                            </option>
                        </select>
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

                    <div class="sm:col-span-2">
                        <label
                            class="mb-1 block text-xs font-bold text-slate-700"
                            >Alamat Lengkap</label
                        >
                        <textarea
                            v-model="form.address"
                            rows="2"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm"
                        ></textarea>
                    </div>

                    <div v-if="!editingId" class="sm:col-span-2">
                        <label
                            class="flex items-center gap-2.5 rounded-xl border border-purple-100 bg-purple-50/70 p-3 text-xs font-bold text-purple-900"
                        >
                            <input
                                v-model="form.create_account"
                                type="checkbox"
                                class="rounded text-purple-600"
                            />
                            Sekaligus buatkan akun login Portal Siswa (Password
                            default: siswa123)
                        </label>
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
                            Simpan Data Siswa
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AdminLayout>
</template>
