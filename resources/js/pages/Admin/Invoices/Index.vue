<script setup lang="ts">
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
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
    whatsapp_sent_at: string | null;
    student?: {
        id: number;
        nis: string;
        name: string;
        parent_phone: string | null;
        classroom?: { name: string } | null;
    } | null;
}

const props = defineProps<{
    invoices: InvoiceItem[];
    students: {
        id: number;
        nis: string;
        name: string;
        parent_phone: string | null;
        classroom?: { name: string; monthly_fee: number | string } | null;
    }[];
    pendingVerificationCount: number;
    filters: { filter?: string };
}>();

const activeFilter = ref(props.filters.filter ?? '');
const showCreateModal = ref(false);
const showGenerateModal = ref(false);
const proofModalInvoice = ref<InvoiceItem | null>(null);
const rejectReason = ref('');
const showRejectInput = ref(false);

const createForm = useForm({
    student_id: '',
    title: '',
    billing_month: new Date().toISOString().slice(0, 7),
    amount: '',
    due_date: '',
    notes: '',
});

const generateForm = useForm({
    billing_month: new Date().toISOString().slice(0, 7),
    due_date: '',
});

function changeFilter(val: string) {
    activeFilter.value = val;
    router.get('/admin/tagihan', val ? { filter: val } : {}, { preserveState: true, replace: true });
}

function submitCreate() {
    createForm.post('/admin/tagihan', {
        preserveScroll: true,
        onSuccess: () => {
            showCreateModal.value = false;
            createForm.reset();
        },
    });
}

function submitGenerate() {
    generateForm.post('/admin/tagihan/generate-bulanan', {
        preserveScroll: true,
        onSuccess: () => {
            showGenerateModal.value = false;
        },
    });
}

function openProofModal(inv: InvoiceItem) {
    proofModalInvoice.value = inv;
    showRejectInput.value = false;
    rejectReason.value = '';
}

function approvePayment(inv: InvoiceItem) {
    if (confirm(`Verifikasi bukti transfer untuk ${inv.invoice_number} (${inv.student?.name}) dan tandai LUNAS?`)) {
        router.post(
            `/admin/tagihan/${inv.id}/verifikasi-bayar`,
            {},
            {
                preserveScroll: true,
                onSuccess: () => {
                    proofModalInvoice.value = null;
                },
            }
        );
    }
}

function submitRejectPayment() {
    if (!proofModalInvoice.value || !rejectReason.value.trim()) return;

    router.post(
        `/admin/tagihan/${proofModalInvoice.value.id}/tolak-bayar`,
        { rejection_reason: rejectReason.value },
        {
            preserveScroll: true,
            onSuccess: () => {
                proofModalInvoice.value = null;
                rejectReason.value = '';
                showRejectInput.value = false;
            },
        }
    );
}

function sendWhatsapp(inv: InvoiceItem) {
    router.post(`/admin/tagihan/${inv.id}/kirim-wa`, {}, { preserveScroll: true });

    if (inv.student?.parent_phone) {
        const phone = inv.student.parent_phone.replace(/[^0-9]/g, '');
        const text = encodeURIComponent(
            `Halo Bapak/Ibu Wali dari ${inv.student.name} (${inv.student.nis}), pengingat tagihan BimbelPro *${inv.title}* (${inv.invoice_number}) sebesar *${formatRupiah(inv.amount)}* jatuh tempo pada *${inv.due_date}*. Terima kasih.`
        );
        window.open(`https://wa.me/${phone}?text=${text}`, '_blank');
    }
}

function deleteInvoice(inv: InvoiceItem) {
    if (confirm(`Hapus tagihan ${inv.invoice_number}?`)) {
        router.delete(`/admin/tagihan/${inv.id}`, { preserveScroll: true });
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
        <Head title="Manajemen Tagihan & Verifikasi Bayar" />

        <div class="mb-6 flex flex-col justify-between gap-4 lg:flex-row lg:items-center">
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900">Tagihan SPP & Verifikasi Pembayaran</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Terbitkan tagihan bulanan dan verifikasi bukti transfer yang diunggah oleh siswa.
                </p>
            </div>

            <div class="flex flex-wrap gap-2.5">
                <button
                    @click="showGenerateModal = true"
                    class="rounded-xl border border-purple-200 bg-purple-50 px-4 py-2.5 text-xs font-bold text-purple-900 hover:bg-purple-100"
                >
                    ⚡ Generate SPP Bulanan
                </button>
                <button
                    @click="showCreateModal = true"
                    class="rounded-xl bg-purple-600 px-4 py-2.5 text-xs font-bold text-white shadow-xs hover:bg-purple-700"
                >
                    + Buat Tagihan Manual
                </button>
            </div>
        </div>

        <!-- TAB FILTER -->
        <div class="mb-5 flex flex-wrap gap-2">
            <button
                @click="changeFilter('')"
                class="rounded-xl px-3.5 py-2 text-xs font-bold transition"
                :class="activeFilter === '' ? 'bg-[#260645] text-white' : 'bg-white text-slate-600 border border-slate-200'"
            >
                Semua Tagihan
            </button>
            <button
                @click="changeFilter('pending_verification')"
                class="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-2 text-xs font-bold transition"
                :class="
                    activeFilter === 'pending_verification'
                        ? 'bg-amber-600 text-white'
                        : 'bg-amber-50 text-amber-800 border border-amber-200'
                "
            >
                <span>⏳ Perlu Verifikasi Bukti</span>
                <span class="rounded-full bg-white/90 px-2 py-0.5 text-[10px] font-extrabold text-amber-900">
                    {{ pendingVerificationCount }}
                </span>
            </button>
            <button
                @click="changeFilter('belum_lunas')"
                class="rounded-xl px-3.5 py-2 text-xs font-bold transition"
                :class="
                    activeFilter === 'belum_lunas'
                        ? 'bg-rose-600 text-white'
                        : 'bg-white text-slate-600 border border-slate-200'
                "
            >
                Belum Lunas
            </button>
            <button
                @click="changeFilter('lunas')"
                class="rounded-xl px-3.5 py-2 text-xs font-bold transition"
                :class="
                    activeFilter === 'lunas'
                        ? 'bg-emerald-600 text-white'
                        : 'bg-white text-slate-600 border border-slate-200'
                "
            >
                Sudah Lunas
            </button>
        </div>

        <!-- TABEL TAGIHAN -->
        <div class="overflow-hidden rounded-2xl border border-purple-100 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-purple-100 bg-purple-50/60 text-xs font-bold text-purple-950 uppercase">
                        <tr>
                            <th class="px-5 py-3.5">Siswa & No. Invoice</th>
                            <th class="px-5 py-3.5">Keterangan & Jatuh Tempo</th>
                            <th class="px-5 py-3.5">Nominal</th>
                            <th class="px-5 py-3.5">Status & Bukti Bayar</th>
                            <th class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="inv in invoices" :key="inv.id" class="hover:bg-purple-50/30">
                            <td class="px-5 py-4">
                                <span class="text-[11px] font-bold text-purple-700">{{ inv.invoice_number }}</span>
                                <p class="font-bold text-slate-900">{{ inv.student?.name ?? '-' }}</p>
                                <p class="text-xs text-slate-500">
                                    {{ inv.student?.nis }} · {{ inv.student?.classroom?.name ?? '-' }}
                                </p>
                            </td>

                            <td class="px-5 py-4 text-xs">
                                <p class="font-bold text-slate-800">{{ inv.title }}</p>
                                <p class="text-slate-500">Jatuh Tempo: {{ inv.due_date }}</p>
                            </td>

                            <td class="px-5 py-4 text-sm font-extrabold text-slate-900">
                                {{ formatRupiah(inv.amount) }}
                            </td>

                            <td class="px-5 py-4 text-xs">
                                <span
                                    v-if="inv.status === 'lunas'"
                                    class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-3 py-1 font-bold text-emerald-800"
                                >
                                    ✓ Lunas
                                </span>

                                <div v-else-if="inv.verification_status === 'pending'" class="space-y-1">
                                    <span class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-3 py-1 font-bold text-amber-800">
                                        ⏳ Bukti Baru Diunggah
                                    </span>
                                    <p class="text-[11px] text-slate-600">
                                        {{ inv.payment_method }} · {{ inv.payment_sender }}
                                    </p>
                                </div>

                                <span
                                    v-else-if="inv.verification_status === 'rejected'"
                                    class="inline-flex items-center gap-1 rounded-full bg-rose-100 px-3 py-1 font-bold text-rose-700"
                                >
                                    ✕ Bukti Ditolak
                                </span>

                                <span
                                    v-else
                                    class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-3 py-1 font-bold text-slate-600"
                                >
                                    Belum Lunas
                                </span>
                            </td>

                            <td class="px-5 py-4 text-right text-xs font-bold">
                                <div class="flex flex-wrap items-center justify-end gap-2">
                                    <a
                                     v-if="inv.status === 'lunas'"
                                     :href="`/admin/tagihan/${inv.id}/kwitansi`"
                                     class="rounded-xl bg-emerald-600 px-3 py-2 text-white shadow-xs hover:bg-emerald-700"
                                 >
                                     🧾 Kwitansi
                                 </a>
                                 
                                    <button
                                        v-if="inv.payment_proof"
                                        @click="openProofModal(inv)"
                                        class="rounded-xl px-3 py-2 text-white shadow-xs"
                                        :class="
                                            inv.verification_status === 'pending'
                                                ? 'bg-amber-600 hover:bg-amber-700'
                                                : 'bg-slate-700 hover:bg-slate-800'
                                        "
                                    >
                                        {{ inv.verification_status === 'pending' ? '🔍 Cek & Verifikasi' : 'Lihat Bukti' }}
                                    </button>

                                    <button
                                        v-if="inv.status === 'belum_lunas'"
                                        @click="sendWhatsapp(inv)"
                                        class="rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-emerald-800 hover:bg-emerald-100"
                                    >
                                        💬 WA Wali
                                    </button>

                                    <button
                                        @click="deleteInvoice(inv)"
                                        class="rounded-xl border border-rose-200 px-2.5 py-2 text-rose-600 hover:bg-rose-50"
                                    >
                                        Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>

                        <tr v-if="invoices.length === 0">
                            <td colspan="5" class="px-5 py-10 text-center text-sm text-slate-400">
                                Tidak ada data tagihan pada filter ini.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- MODAL PREVIEW & VERIFIKASI BUKTI PEMBAYARAN -->
        <div v-if="proofModalInvoice" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4">
            <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-2xl">
                <div class="flex items-start justify-between border-b border-slate-100 pb-3.5">
                    <div>
                        <span class="text-[11px] font-bold text-purple-700">{{ proofModalInvoice.invoice_number }}</span>
                        <h2 class="text-lg font-extrabold text-slate-900">Verifikasi Bukti Transfer</h2>
                        <p class="text-xs text-slate-500">
                            Siswa: <strong>{{ proofModalInvoice.student?.name }}</strong> ·
                            Tagihan: <strong>{{ formatRupiah(proofModalInvoice.amount) }}</strong>
                        </p>
                    </div>
                    <button @click="proofModalInvoice = null" class="text-sm font-bold text-slate-400 hover:text-slate-700">
                        ✕
                    </button>
                </div>

                <div class="mt-4 space-y-3">
                    <div class="grid grid-cols-2 gap-3 rounded-xl bg-slate-50 p-3 text-xs">
                        <div>
                            <span class="text-slate-400">Metode Bayar</span>
                            <p class="font-bold text-slate-800">{{ proofModalInvoice.payment_method ?? '-' }}</p>
                        </div>
                        <div>
                            <span class="text-slate-400">Nama Pengirim</span>
                            <p class="font-bold text-slate-800">{{ proofModalInvoice.payment_sender ?? '-' }}</p>
                        </div>
                    </div>

                    <div v-if="proofModalInvoice.payment_proof" class="overflow-hidden rounded-xl border border-slate-200 bg-slate-900 p-2">
                        <img
                            :src="`/storage/${proofModalInvoice.payment_proof}`"
                            alt="Bukti Transfer"
                            class="mx-auto max-h-80 rounded-lg object-contain"
                        />
                    </div>

                    <div v-if="showRejectInput" class="rounded-xl border border-rose-200 bg-rose-50/70 p-3.5">
                        <label class="mb-1 block text-xs font-bold text-rose-800">Alasan Penolakan Bukti *</label>
                        <textarea
                            v-model="rejectReason"
                            rows="2"
                            placeholder="Contoh: Nominal transfer tidak sesuai atau foto struk buram."
                            class="w-full rounded-xl border border-rose-200 bg-white px-3 py-2 text-xs text-slate-900"
                        ></textarea>
                        <div class="mt-2 flex justify-end gap-2">
                            <button
                                type="button"
                                @click="showRejectInput = false"
                                class="rounded-lg px-3 py-1.5 text-xs font-bold text-slate-600"
                            >
                                Batal
                            </button>
                            <button
                                type="button"
                                @click="submitRejectPayment"
                                class="rounded-lg bg-rose-600 px-3.5 py-1.5 text-xs font-bold text-white hover:bg-rose-700"
                            >
                                Konfirmasi Tolak Bukti
                            </button>
                        </div>
                    </div>
                </div>

                <div v-if="proofModalInvoice.status !== 'lunas' && !showRejectInput" class="mt-5 flex justify-end gap-2.5">
                    <button
                        type="button"
                        @click="showRejectInput = true"
                        class="rounded-xl border border-rose-200 px-4 py-2.5 text-xs font-bold text-rose-600 hover:bg-rose-50"
                    >
                        ✕ Tolak Bukti
                    </button>
                    <button
                        type="button"
                        @click="approvePayment(proofModalInvoice)"
                        class="rounded-xl bg-emerald-600 px-5 py-2.5 text-xs font-bold text-white shadow-sm hover:bg-emerald-700"
                    >
                        ✓ Validasi & Tandai Lunas
                    </button>
                </div>
            </div>
        </div>

        <!-- MODAL BUAT TAGIHAN MANUAL -->
        <div v-if="showCreateModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
                <h2 class="text-lg font-extrabold text-slate-900">Buat Tagihan Manual</h2>
                <form @submit.prevent="submitCreate" class="mt-4 space-y-3.5">
                    <div>
                        <label class="mb-1 block text-xs font-bold text-slate-700">Siswa *</label>
                        <select
                            v-model="createForm.student_id"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm"
                            required
                        >
                            <option value="">-- Pilih Siswa Aktif --</option>
                            <option v-for="s in students" :key="s.id" :value="s.id">
                                {{ s.nis }} - {{ s.name }} ({{ s.classroom?.name ?? 'Tanpa Kelas' }})
                            </option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold text-slate-700">Judul Tagihan *</label>
                        <input
                            v-model="createForm.title"
                            type="text"
                            placeholder="Contoh: Modul Tryout UTBK"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm"
                            required
                        />
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block text-xs font-bold text-slate-700">Bulan Tagihan *</label>
                            <input
                                v-model="createForm.billing_month"
                                type="month"
                                class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"
                                required
                            />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-bold text-slate-700">Nominal (Rp) *</label>
                            <input
                                v-model="createForm.amount"
                                type="number"
                                placeholder="350000"
                                class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"
                                required
                            />
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold text-slate-700">Jatuh Tempo *</label>
                        <input
                            v-model="createForm.due_date"
                            type="date"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm"
                            required
                        />
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button
                            type="button"
                            @click="showCreateModal = false"
                            class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-bold text-slate-600"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="createForm.processing"
                            class="rounded-xl bg-purple-600 px-5 py-2 text-xs font-bold text-white"
                        >
                            Simpan Tagihan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL GENERATE SPP BULANAN -->
        <div v-if="showGenerateModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
                <h2 class="text-lg font-extrabold text-slate-900">Generate Tagihan SPP Bulanan</h2>
                <p class="mt-1 text-xs text-slate-500">
                    Otomatis membuat tagihan bulanan untuk seluruh siswa aktif sesuai tarif kelas masing-masing.
                </p>
                <form @submit.prevent="submitGenerate" class="mt-4 space-y-3.5">
                    <div>
                        <label class="mb-1 block text-xs font-bold text-slate-700">Periode Bulan *</label>
                        <input
                            v-model="generateForm.billing_month"
                            type="month"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm"
                            required
                        />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold text-slate-700">Tanggal Jatuh Tempo *</label>
                        <input
                            v-model="generateForm.due_date"
                            type="date"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm"
                            required
                        />
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button
                            type="button"
                            @click="showGenerateModal = false"
                            class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-bold text-slate-600"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="generateForm.processing"
                            class="rounded-xl bg-purple-600 px-5 py-2 text-xs font-bold text-white"
                        >
                            Generate Sekarang
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AdminLayout>
</template>