<script setup lang="ts">
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

interface Registration {
    id: number;
    registration_number: string;
    name: string;
    email: string;
    phone: string | null;
    grade_level: string;
    school_origin: string | null;
    parent_name: string;
    parent_phone: string;
    notes: string | null;
    status: 'pending' | 'diterima' | 'ditolak';
    admin_notes: string | null;
    classroom?: {
        name: string;
        subject: string;
        monthly_fee: number | string;
    } | null;
    student?: {
        nis: string;
    } | null;
}

const props = defineProps<{
    registrations: Registration[];
    pendingCount: number;
    filters: { status?: string };
}>();

const statusFilter = ref(props.filters.status ?? '');
const rejectTarget = ref<Registration | null>(null);
const rejectForm = useForm({
    admin_notes: '',
});

function applyFilter() {
    router.get(
        '/admin/pendaftaran-siswa',
        statusFilter.value ? { status: statusFilter.value } : {},
        { preserveState: true, replace: true }
    );
}

function approveRegistration(reg: Registration) {
    if (
        confirm(
            `Terima pendaftaran ${reg.name}? Sistem akan otomatis membuat NIS, akun login siswa (password: siswa123), dan tagihan SPP awal.`
        )
    ) {
        router.post(`/admin/pendaftaran-siswa/${reg.id}/terima`, {}, { preserveScroll: true });
    }
}

function openReject(reg: Registration) {
    rejectTarget.value = reg;
    rejectForm.admin_notes = '';
}

function submitReject() {
    if (!rejectTarget.value) return;
    rejectForm.post(`/admin/pendaftaran-siswa/${rejectTarget.value.id}/tolak`, {
        preserveScroll: true,
        onSuccess: () => {
            rejectTarget.value = null;
        },
    });
}
</script>

<template>
    <AdminLayout>
        <Head title="Pendaftaran Siswa Baru" />

        <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900">Verifikasi Pendaftaran Siswa Baru</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Setujui pendaftaran online untuk menerbitkan NIS, akun login siswa, dan tagihan SPP pertama secara otomatis.
                </p>
            </div>

            <select
                v-model="statusFilter"
                @change="applyFilter"
                class="rounded-xl border border-purple-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-700"
            >
                <option value="">Semua Status ({{ registrations.length }})</option>
                <option value="pending">Menunggu Verifikasi ({{ pendingCount }})</option>
                <option value="diterima">Diterima</option>
                <option value="ditolak">Ditolak</option>
            </select>
        </div>

        <div class="overflow-hidden rounded-2xl border border-purple-100 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-purple-100 bg-purple-50/60 text-xs font-bold text-purple-950 uppercase">
                        <tr>
                            <th class="px-5 py-3.5">No. Reg & Calon Siswa</th>
                            <th class="px-5 py-3.5">Program Pilihan</th>
                            <th class="px-5 py-3.5">Orang Tua / WA</th>
                            <th class="px-5 py-3.5">Status</th>
                            <th class="px-5 py-3.5 text-right">Aksi Verifikasi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="reg in registrations" :key="reg.id" class="hover:bg-purple-50/30">
                            <td class="px-5 py-4">
                                <span class="text-[11px] font-bold text-purple-700">{{ reg.registration_number }}</span>
                                <p class="font-bold text-slate-900">{{ reg.name }}</p>
                                <p class="text-xs text-slate-500">
                                    {{ reg.email }} · {{ reg.grade_level }} ({{ reg.school_origin ?? '-' }})
                                </p>
                            </td>
                            <td class="px-5 py-4 text-xs">
                                <p class="font-bold text-slate-800">{{ reg.classroom?.name ?? '-' }}</p>
                                <p v-if="reg.notes" class="mt-0.5 text-slate-500">Catatan: {{ reg.notes }}</p>
                            </td>
                            <td class="px-5 py-4 text-xs">
                                <p class="font-bold text-slate-800">{{ reg.parent_name }}</p>
                                <p class="text-emerald-700">WA: {{ reg.parent_phone }}</p>
                            </td>
                            <td class="px-5 py-4 text-xs">
                                <span
                                    class="rounded-full px-2.5 py-1 font-bold uppercase"
                                    :class="{
                                        'bg-amber-100 text-amber-800': reg.status === 'pending',
                                        'bg-emerald-100 text-emerald-800': reg.status === 'diterima',
                                        'bg-rose-100 text-rose-700': reg.status === 'ditolak',
                                    }"
                                >
                                    {{ reg.status }}
                                </span>
                                <p v-if="reg.student?.nis" class="mt-1 font-bold text-purple-800">
                                    NIS: {{ reg.student.nis }}
                                </p>
                            </td>
                            <td class="px-5 py-4 text-right text-xs font-bold">
                                <div v-if="reg.status === 'pending'" class="flex justify-end gap-2">
                                    <button
                                        @click="approveRegistration(reg)"
                                        class="rounded-xl bg-emerald-600 px-3.5 py-2 text-white hover:bg-emerald-700"
                                    >
                                        ✓ Terima & Aktifkan
                                    </button>
                                    <button
                                        @click="openReject(reg)"
                                        class="rounded-xl border border-rose-200 px-3 py-2 text-rose-600 hover:bg-rose-50"
                                    >
                                        Tolak
                                    </button>
                                </div>
                                <span v-else class="text-slate-400">Selesai diproses</span>
                            </td>
                        </tr>
                        <tr v-if="registrations.length === 0">
                            <td colspan="5" class="px-5 py-8 text-center text-sm text-slate-400">
                                Belum ada pendaftaran siswa baru.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- MODAL TOLAK PENDAFTARAN -->
        <div v-if="rejectTarget" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
                <h2 class="text-lg font-extrabold text-slate-900">Tolak Pendaftaran Siswa</h2>
                <p class="mt-1 text-xs text-slate-500">Calon Siswa: {{ rejectTarget.name }}</p>

                <form @submit.prevent="submitReject" class="mt-4 space-y-4">
                    <div>
                        <label class="mb-1 block text-xs font-bold text-slate-700">Alasan Penolakan *</label>
                        <textarea
                            v-model="rejectForm.admin_notes"
                            rows="3"
                            placeholder="Contoh: Kuota kelas pilihan sudah penuh, silakan pilih kelas reguler."
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm"
                            required
                        ></textarea>
                    </div>
                    <div class="flex justify-end gap-2">
                        <button
                            type="button"
                            @click="rejectTarget = null"
                            class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-bold text-slate-600"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="rejectForm.processing"
                            class="rounded-xl bg-rose-600 px-4 py-2 text-xs font-bold text-white hover:bg-rose-700"
                        >
                            Konfirmasi Tolak
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AdminLayout>
</template>