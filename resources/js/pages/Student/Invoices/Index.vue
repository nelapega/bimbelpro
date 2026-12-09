<script setup lang="ts">
import StudentLayout from '@/layouts/StudentLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

interface InvoiceItem {
    id: number;
    invoice_number: string;
    title: string;
    billing_month: string;
    amount: number | string;
    due_date: string;
    status: 'belum_lunas' | 'lunas';
    payment_proof: string | null;
    payment_method: string | null;
    payment_sender: string | null;
    payment_submitted_at: string | null;
    verification_status: 'none' | 'pending' | 'approved' | 'rejected';
    rejection_reason: string | null;
}

defineProps<{
    student?: {
        nis: string;
        name: string;
        classroom?: { name: string } | null;
    } | null;
    invoices: InvoiceItem[];
    summary: {
        unpaidAmount: number;
        unpaidCount: number;
        pendingVerificationCount: number;
        paidAmount: number;
    };
}>();

const selectedInvoice = ref<InvoiceItem | null>(null);
const previewUrl = ref<string | null>(null);

const form = useForm({
    payment_method: 'Transfer Bank BCA',
    payment_sender: '',
    payment_proof: null as File | null,
});

function openUploadModal(invoice: InvoiceItem) {
    selectedInvoice.value = invoice;
    form.reset();
    form.payment_method = invoice.payment_method || 'Transfer Bank BCA';
    form.payment_sender = invoice.payment_sender || '';
    previewUrl.value = null;
}

function closeUploadModal() {
    selectedInvoice.value = null;
    previewUrl.value = null;
    form.reset();
}

function handleFileChange(event: Event) {
    const target = event.target as HTMLInputElement;
    const file = target.files?.[0];
    if (!file) return;

    form.payment_proof = file;
    previewUrl.value = URL.createObjectURL(file);
}

function submitProof() {
    if (!selectedInvoice.value) return;

    form.post(`/siswa/tagihan/${selectedInvoice.value.id}/upload-bukti`, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            closeUploadModal();
        },
    });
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
    <StudentLayout>
        <Head title="Status Tagihan SPP | BimbelPro" />

        <div class="mb-6">
            <h1 class="text-2xl font-extrabold text-slate-900">Status Tagihan & Konfirmasi Bayar</h1>
            <p class="mt-1 text-sm text-slate-500">
                Pantau rincian tagihan SPP bulanan dan unggah bukti transfer agar pembayaran segera diverifikasi Admin.
            </p>
        </div>

        <!-- KARTU RINGKASAN TAGIHAN -->
        <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="rounded-2xl border border-purple-100 bg-white p-5 shadow-sm">
                <span class="text-xs font-bold text-slate-500">Tagihan Belum Lunas</span>
                <p class="mt-1.5 text-2xl font-extrabold text-rose-600">
                    {{ formatRupiah(summary.unpaidAmount) }}
                </p>
                <p class="mt-0.5 text-xs text-slate-400">{{ summary.unpaidCount }} tagihan aktif</p>
            </div>

            <div class="rounded-2xl border border-purple-100 bg-white p-5 shadow-sm">
                <span class="text-xs font-bold text-slate-500">Menunggu Verifikasi</span>
                <p class="mt-1.5 text-2xl font-extrabold text-amber-600">
                    {{ summary.pendingVerificationCount }} Bukti
                </p>
                <p class="mt-0.5 text-xs text-slate-400">Sedang dicek oleh Admin</p>
            </div>

            <div class="rounded-2xl border border-purple-100 bg-white p-5 shadow-sm">
                <span class="text-xs font-bold text-slate-500">Total Sudah Lunas</span>
                <p class="mt-1.5 text-2xl font-extrabold text-emerald-600">
                    {{ formatRupiah(summary.paidAmount) }}
                </p>
                <p class="mt-0.5 text-xs text-slate-400">Riwayat pembayaran tervalidasi</p>
            </div>
        </div>

        <!-- INFO REKENING TUJUAN -->
        <div class="mb-6 rounded-2xl bg-[#260645] p-5 text-white shadow-sm">
            <div class="flex flex-col justify-between gap-4 md:flex-row md:items-center">
                <div>
                    <span class="rounded-full bg-white/15 px-3 py-1 text-[10px] font-bold tracking-wider text-purple-200 uppercase">
                        Rekening Resmi BimbelPro
                    </span>
                    <h2 class="mt-2 text-base font-extrabold">
                        Transfer SPP ke Rekening Yayasan BimbelPro Indonesia
                    </h2>
                    <p class="mt-0.5 text-xs text-purple-200">
                        Sertakan NIS siswa (<strong>{{ student?.nis ?? '-' }}</strong>) pada berita transfer untuk mempercepat pengecekan.
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                    <div class="rounded-xl bg-white/10 px-4 py-2.5">
                        <p class="text-[10px] font-bold text-purple-200 uppercase">Bank BCA</p>
                        <p class="text-sm font-extrabold text-white">8840-1299-4501</p>
                        <p class="text-[11px] text-purple-200">a.n. BimbelPro Edukasi</p>
                    </div>
                    <div class="rounded-xl bg-white/10 px-4 py-2.5">
                        <p class="text-[10px] font-bold text-purple-200 uppercase">Bank Mandiri</p>
                        <p class="text-sm font-extrabold text-white">114-00-9823110-4</p>
                        <p class="text-[11px] text-purple-200">a.n. BimbelPro Edukasi</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- DAFTAR TAGIHAN -->
        <div class="overflow-hidden rounded-2xl border border-purple-100 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-purple-100 bg-purple-50/60 text-xs font-bold text-purple-950 uppercase">
                        <tr>
                            <th class="px-5 py-3.5">No. Invoice & Keterangan</th>
                            <th class="px-5 py-3.5">Jatuh Tempo</th>
                            <th class="px-5 py-3.5">Nominal</th>
                            <th class="px-5 py-3.5">Status Pembayaran</th>
                            <th class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="inv in invoices" :key="inv.id" class="hover:bg-purple-50/30">
                            <td class="px-5 py-4">
                                <span class="text-[11px] font-bold text-purple-700">{{ inv.invoice_number }}</span>
                                <p class="font-bold text-slate-900">{{ inv.title }}</p>
                                <p class="text-xs text-slate-500">Periode: {{ inv.billing_month }}</p>

                                <div
                                    v-if="inv.verification_status === 'rejected' && inv.rejection_reason"
                                    class="mt-2 rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs text-rose-700"
                                >
                                    <strong>Ditolak Admin:</strong> {{ inv.rejection_reason }}
                                </div>
                            </td>

                            <td class="px-5 py-4 text-xs font-semibold text-slate-700">
                                {{ inv.due_date }}
                            </td>

                            <td class="px-5 py-4 text-sm font-extrabold text-slate-900">
                                {{ formatRupiah(inv.amount) }}
                            </td>

                            <td class="px-5 py-4 text-xs">
                                <span
                                    v-if="inv.status === 'lunas'"
                                    class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-3 py-1 font-bold text-emerald-800"
                                >
                                    ✓ Lunas Terverifikasi
                                </span>

                                <div v-else-if="inv.verification_status === 'pending'" class="space-y-1">
                                    <span class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-3 py-1 font-bold text-amber-800">
                                        ⏳ Menunggu Verifikasi Admin
                                    </span>
                                    <p class="text-[11px] text-slate-500">
                                        {{ inv.payment_method }} · Pengirim: {{ inv.payment_sender }}
                                    </p>
                                </div>

                                <span
                                    v-else-if="inv.verification_status === 'rejected'"
                                    class="inline-flex items-center gap-1 rounded-full bg-rose-100 px-3 py-1 font-bold text-rose-700"
                                >
                                    ✕ Bukti Ditolak — Upload Ulang
                                </span>

                                <span
                                    v-else
                                    class="inline-flex items-center gap-1 rounded-full bg-rose-50 px-3 py-1 font-bold text-rose-700 ring-1 ring-rose-200"
                                >
                                    Belum Lunas
                                </span>
                            </td>

                            <td class="px-5 py-4 text-right text-xs font-bold">
                                <div class="flex items-center justify-end gap-2">
                                    <a
                                     v-if="inv.status === 'lunas'"
                                     :href="`/siswa/tagihan/${inv.id}/kwitansi`"
                                     class="rounded-xl bg-emerald-600 px-3.5 py-2 text-white shadow-xs hover:bg-emerald-700"
                                    >
                                        🧾 Kwitansi
                                    </a>
                                    <a
                                        v-if="inv.payment_proof"
                                        :href="`/storage/${inv.payment_proof}`"
                                        target="_blank"
                                        class="rounded-xl border border-slate-200 px-3 py-2 text-slate-700 hover:bg-slate-50"
                                    >
                                        Lihat Bukti
                                    </a>

                                    <button
                                        v-if="inv.status !== 'lunas'"
                                        @click="openUploadModal(inv)"
                                        class="rounded-xl bg-purple-600 px-3.5 py-2 text-white shadow-xs hover:bg-purple-700"
                                    >
                                        {{
                                            inv.verification_status === 'pending'
                                                ? 'Ganti Bukti'
                                                : inv.verification_status === 'rejected'
                                                  ? 'Upload Ulang'
                                                  : 'Upload Bukti Bayar'
                                        }}
                                    </button>
                                </div>
                            </td>
                        </tr>

                        <tr v-if="invoices.length === 0">
                            <td colspan="5" class="px-5 py-10 text-center text-sm text-slate-400">
                                Belum ada catatan tagihan untuk akun Anda.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- MODAL UPLOAD BUKTI PEMBAYARAN -->
        <div v-if="selectedInvoice" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
                <div class="border-b border-slate-100 pb-3.5">
                    <span class="text-[11px] font-bold text-purple-700">{{ selectedInvoice.invoice_number }}</span>
                    <h2 class="text-lg font-extrabold text-slate-900">Unggah Bukti Pembayaran</h2>
                    <p class="mt-0.5 text-xs text-slate-500">
                        {{ selectedInvoice.title }} ·
                        <strong class="text-slate-900">{{ formatRupiah(selectedInvoice.amount) }}</strong>
                    </p>
                </div>

                <form @submit.prevent="submitProof" class="mt-4 space-y-4">
                    <div>
                        <label class="mb-1 block text-xs font-bold text-slate-700">Metode Pembayaran *</label>
                        <select
                            v-model="form.payment_method"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900"
                            required
                        >
                            <option value="Transfer Bank BCA">Transfer Bank BCA</option>
                            <option value="Transfer Bank Mandiri">Transfer Bank Mandiri</option>
                            <option value="QRIS BimbelPro">QRIS BimbelPro</option>
                            <option value="E-Wallet (DANA / OVO / GoPay)">E-Wallet (DANA / OVO / GoPay)</option>
                        </select>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-bold text-slate-700">
                            Nama Pengirim / Pemilik Rekening *
                        </label>
                        <input
                            v-model="form.payment_sender"
                            type="text"
                            placeholder="Contoh: Ir. Gunawan"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900"
                            required
                        />
                        <p v-if="form.errors.payment_sender" class="mt-1 text-xs text-rose-600">
                            {{ form.errors.payment_sender }}
                        </p>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-bold text-slate-700">
                            Foto / Screenshot Struk Transfer (JPG, PNG, WEBP · Maks. 3MB) *
                        </label>
                        <input
                            type="file"
                            accept="image/png,image/jpeg,image/webp"
                            @change="handleFileChange"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-700"
                            required
                        />
                        <p v-if="form.errors.payment_proof" class="mt-1 text-xs text-rose-600">
                            {{ form.errors.payment_proof }}
                        </p>

                        <div v-if="previewUrl" class="mt-3 overflow-hidden rounded-xl border border-purple-100 bg-slate-50 p-2">
                            <img :src="previewUrl" alt="Preview Bukti Bayar" class="mx-auto max-h-44 rounded-lg object-contain" />
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button
                            type="button"
                            @click="closeUploadModal"
                            class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-bold text-slate-600 hover:bg-slate-50"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="rounded-xl bg-purple-600 px-5 py-2 text-xs font-bold text-white hover:bg-purple-700 disabled:opacity-50"
                        >
                            {{ form.processing ? 'Mengunggah...' : 'Kirim Bukti Pembayaran' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </StudentLayout>
</template>