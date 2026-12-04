<script setup lang="ts">
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

interface Invoice {
    id: number;
    student_id: number;
    invoice_number: string;
    title: string;
    billing_month: string | null;
    amount: number | string;
    due_date: string;
    status: string;
    wa_sent_at: string | null;
    notes: string | null;
    payments_sum_amount: number | string | null;
    student: {
        id: number;
        nis: string;
        name: string;
        parent_name: string | null;
        parent_phone: string | null;
        classroom?: { id: number; name: string; level: string | null } | null;
    };
}

const props = defineProps<{
    invoices: Invoice[];
    students: {
        id: number;
        nis: string;
        name: string;
        classroom?: {
            id: number;
            name: string;
            monthly_fee: number | string;
        } | null;
    }[];
    summary: {
        totalUnpaid: number;
        totalPaid: number;
        unpaidCount: number;
    };
    filters: {
        status?: string;
        month?: string;
    };
}>();

const filterStatus = ref(props.filters.status ?? '');
const filterMonth = ref(props.filters.month ?? '');

const showBulkModal = ref(false);
const showManualModal = ref(false);
const showPayModal = ref(false);
const selectedInvoice = ref<Invoice | null>(null);

const bulkForm = useForm({
    billing_month: new Date().toISOString().slice(0, 7),
    due_date: new Date(new Date().getFullYear(), new Date().getMonth(), 10)
        .toISOString()
        .slice(0, 10),
    notes: '',
});

const manualForm = useForm({
    student_id: '' as number | string,
    title: '',
    billing_month: new Date().toISOString().slice(0, 7),
    amount: 500000,
    due_date: new Date().toISOString().slice(0, 10),
    notes: '',
});

const payForm = useForm({
    invoice_id: 0,
    student_id: 0,
    amount: 0,
    payment_date: new Date().toISOString().slice(0, 10),
    payment_method: 'transfer_bank',
    notes: '',
});

function applyFilter() {
    router.get(
        '/admin/tagihan',
        { status: filterStatus.value, month: filterMonth.value },
        { preserveState: true, replace: true },
    );
}

function submitBulk() {
    bulkForm.post('/admin/tagihan/generate-bulanan', {
        onSuccess: () => (showBulkModal.value = false),
    });
}

function onSelectStudentManual() {
    const found = props.students.find(
        (s) => s.id === Number(manualForm.student_id),
    );
    if (found?.classroom?.monthly_fee) {
        manualForm.amount = Number(found.classroom.monthly_fee);
    }
}

function submitManual() {
    manualForm.post('/admin/tagihan', {
        onSuccess: () => {
            showManualModal.value = false;
            manualForm.reset();
        },
    });
}

function openPayment(inv: Invoice) {
    selectedInvoice.value = inv;
    const paid = Number(inv.payments_sum_amount ?? 0);
    const remaining = Math.max(Number(inv.amount) - paid, 0);

    payForm.invoice_id = inv.id;
    payForm.student_id = inv.student_id;
    payForm.amount = remaining;
    payForm.payment_date = new Date().toISOString().slice(0, 10);
    payForm.payment_method = 'transfer_bank';
    payForm.notes = '';
    showPayModal.value = true;
}

function submitPayment() {
    payForm.post('/admin/pembayaran', {
        onSuccess: () => {
            showPayModal.value = false;
            selectedInvoice.value = null;
        },
    });
}

function normalizePhone(phone: string | null): string {
    if (!phone) return '';
    const digits = phone.replace(/\D/g, '');
    if (digits.startsWith('0')) {
        return '62' + digits.slice(1);
    }
    return digits;
}

function sendWhatsapp(inv: Invoice) {
    const phone = normalizePhone(inv.student.parent_phone);
    if (!phone) {
        alert('Nomor WhatsApp orang tua belum diisi pada data siswa ini.');
        return;
    }

    const parentName = inv.student.parent_name || 'Bapak/Ibu Wali Siswa';
    const className = inv.student.classroom?.name || '-';
    const formattedAmount = formatRupiah(inv.amount);
    const formattedDue = formatDate(inv.due_date);

    const message = [
        `Halo Yth. *${parentName}*,`,
        ``,
        `Berikut kami sampaikan rincian tagihan bimbingan belajar putra/putri Anda di *BimbelPro*:`,
        `• *Nama Siswa:* ${inv.student.name} (${inv.student.nis})`,
        `• *Kelas:* ${className}`,
        `• *No. Tagihan:* ${inv.invoice_number}`,
        `• *Keterangan:* ${inv.title}`,
        `• *Nominal Tagihan:* *${formattedAmount}*`,
        `• *Jatuh Tempo:* ${formattedDue}`,
        ``,
        `Mohon melakukan pembayaran sebelum tanggal jatuh tempo dan mengirimkan bukti transfer ke admin. Terima kasih atas kepercayaan Anda kepada *BimbelPro*.`,
    ].join('\n');

    const waUrl = `https://wa.me/${phone}?text=${encodeURIComponent(message)}`;
    window.open(waUrl, '_blank');

    router.post(
        `/admin/tagihan/${inv.id}/kirim-wa`,
        {},
        { preserveScroll: true },
    );
}

function deleteInvoice(id: number) {
    if (confirm('Hapus tagihan ini?')) {
        router.delete(`/admin/tagihan/${id}`);
    }
}

function formatRupiah(val: number | string) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(Number(val));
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
        <Head title="Tagihan SPP" />

        <div
            class="mb-6 flex flex-col justify-between gap-4 lg:flex-row lg:items-center"
        >
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900">
                    Tagihan SPP & Notifikasi WhatsApp
                </h1>
                <p class="mt-1 text-sm text-slate-500">
                    Generate tagihan bulanan otomatis dan kirim rincian langsung
                    ke WhatsApp orang tua.
                </p>
            </div>

            <div class="flex flex-wrap gap-2.5">
                <button
                    @click="showBulkModal = true"
                    class="rounded-xl bg-gradient-to-r from-purple-600 to-indigo-600 px-4 py-2.5 text-xs font-bold text-white shadow-sm hover:opacity-95"
                >
                    ⚡ Generate Tagihan Bulanan
                </button>
                <button
                    @click="showManualModal = true"
                    class="rounded-xl border border-purple-200 bg-white px-4 py-2.5 text-xs font-bold text-purple-800 hover:bg-purple-50"
                >
                    + Tagihan Satuan
                </button>
            </div>
        </div>

        <!-- KARTU RINGKASAN -->
        <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div
                class="rounded-2xl border border-purple-100 bg-white p-5 shadow-sm"
            >
                <p class="text-xs font-bold text-slate-500">
                    Total Tagihan Belum Lunas
                </p>
                <p class="mt-1.5 text-2xl font-extrabold text-rose-600">
                    {{ formatRupiah(summary.totalUnpaid) }}
                </p>
                <p class="mt-1 text-[11px] text-slate-400">
                    {{ summary.unpaidCount }} tagihan menunggu pembayaran
                </p>
            </div>
            <div
                class="rounded-2xl border border-purple-100 bg-white p-5 shadow-sm"
            >
                <p class="text-xs font-bold text-slate-500">
                    Total Tagihan Lunas
                </p>
                <p class="mt-1.5 text-2xl font-extrabold text-emerald-600">
                    {{ formatRupiah(summary.totalPaid) }}
                </p>
                <p class="mt-1 text-[11px] text-slate-400">
                    Terkonfirmasi masuk ke kas bimbel
                </p>
            </div>
            <div
                class="rounded-2xl border border-purple-100 bg-white p-5 shadow-sm"
            >
                <p class="mb-2 text-xs font-bold text-slate-500">
                    Filter Data Tagihan
                </p>
                <div class="flex gap-2">
                    <select
                        v-model="filterStatus"
                        @change="applyFilter"
                        class="w-1/2 rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold"
                    >
                        <option value="">Semua Status</option>
                        <option value="belum_lunas">Belum Lunas</option>
                        <option value="lunas">Lunas</option>
                    </select>
                    <input
                        v-model="filterMonth"
                        @change="applyFilter"
                        type="month"
                        class="w-1/2 rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold"
                    />
                </div>
            </div>
        </div>

        <!-- TABEL TAGIHAN -->
        <div
            class="overflow-hidden rounded-2xl border border-purple-100 bg-white shadow-sm"
        >
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead
                        class="border-b border-purple-100 bg-purple-50/60 text-xs font-bold text-purple-950 uppercase"
                    >
                        <tr>
                            <th class="px-5 py-3.5">No. Tagihan & Siswa</th>
                            <th class="px-5 py-3.5">
                                Keterangan & Jatuh Tempo
                            </th>
                            <th class="px-5 py-3.5">Nominal</th>
                            <th class="px-5 py-3.5">Status</th>
                            <th class="px-5 py-3.5">Notifikasi WA</th>
                            <th class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr
                            v-for="inv in invoices"
                            :key="inv.id"
                            class="hover:bg-purple-50/30"
                        >
                            <td class="px-5 py-4">
                                <span
                                    class="text-[11px] font-bold text-purple-700"
                                    >{{ inv.invoice_number }}</span
                                >
                                <p class="font-bold text-slate-900">
                                    {{ inv.student.name }}
                                </p>
                                <p class="text-xs text-slate-500">
                                    Wali:
                                    {{ inv.student.parent_name ?? '-' }} ({{
                                        inv.student.parent_phone ??
                                        'No WA kosong'
                                    }})
                                </p>
                            </td>
                            <td class="px-5 py-4">
                                <p class="text-xs font-bold text-slate-800">
                                    {{ inv.title }}
                                </p>
                                <p class="text-[11px] text-slate-500">
                                    Jatuh tempo: {{ formatDate(inv.due_date) }}
                                </p>
                            </td>
                            <td class="px-5 py-4">
                                <p
                                    class="text-xs font-extrabold text-slate-900"
                                >
                                    {{ formatRupiah(inv.amount) }}
                                </p>
                                <p
                                    v-if="
                                        Number(inv.payments_sum_amount ?? 0) >
                                            0 && inv.status !== 'lunas'
                                    "
                                    class="text-[11px] font-semibold text-amber-700"
                                >
                                    Terbayar:
                                    {{
                                        formatRupiah(
                                            inv.payments_sum_amount ?? 0,
                                        )
                                    }}
                                </p>
                            </td>
                            <td class="px-5 py-4">
                                <span
                                    class="rounded-full px-2.5 py-1 text-xs font-bold"
                                    :class="
                                        inv.status === 'lunas'
                                            ? 'bg-emerald-100 text-emerald-800'
                                            : 'bg-rose-100 text-rose-700'
                                    "
                                >
                                    {{
                                        inv.status === 'lunas'
                                            ? '✓ Lunas'
                                            : 'Belum Lunas'
                                    }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-xs">
                                <button
                                    @click="sendWhatsapp(inv)"
                                    class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-3 py-1.5 text-xs font-bold text-white shadow-xs transition hover:bg-emerald-700"
                                >
                                    <span>Kirim WA</span>
                                </button>
                                <p
                                    v-if="inv.wa_sent_at"
                                    class="mt-1 text-[10px] text-emerald-700"
                                >
                                    ✓ Terkirim {{ formatDate(inv.wa_sent_at) }}
                                </p>
                            </td>
                            <td class="px-5 py-4 text-right text-xs font-bold">
                                <div class="flex justify-end gap-1.5">
                                    <button
                                        v-if="inv.status !== 'lunas'"
                                        @click="openPayment(inv)"
                                        class="rounded-lg bg-purple-100 px-2.5 py-1.5 text-purple-800 hover:bg-purple-200"
                                    >
                                        Catat Bayar
                                    </button>
                                    <button
                                        v-if="inv.status !== 'lunas'"
                                        @click="deleteInvoice(inv.id)"
                                        class="rounded-lg border border-rose-200 px-2.5 py-1.5 text-rose-600 hover:bg-rose-50"
                                    >
                                        Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="invoices.length === 0">
                            <td
                                colspan="6"
                                class="px-5 py-8 text-center text-sm text-slate-400"
                            >
                                Belum ada data tagihan. Klik "Generate Tagihan
                                Bulanan" untuk membuat tagihan massal.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- MODAL GENERATE BULANAN -->
        <div
            v-if="showBulkModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs"
        >
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
                <h2 class="text-lg font-extrabold text-slate-900">
                    Generate Tagihan Bulanan Otomatis
                </h2>
                <p class="mt-1 text-xs text-slate-500">
                    Sistem akan membuatkan tagihan untuk seluruh siswa aktif
                    sesuai tarif kelasnya masing-masing.
                </p>

                <form @submit.prevent="submitBulk" class="mt-4 space-y-4">
                    <div>
                        <label
                            class="mb-1 block text-xs font-bold text-slate-700"
                            >Bulan Tagihan</label
                        >
                        <input
                            v-model="bulkForm.billing_month"
                            type="month"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm"
                            required
                        />
                    </div>
                    <div>
                        <label
                            class="mb-1 block text-xs font-bold text-slate-700"
                            >Tanggal Jatuh Tempo</label
                        >
                        <input
                            v-model="bulkForm.due_date"
                            type="date"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm"
                            required
                        />
                    </div>
                    <div>
                        <label
                            class="mb-1 block text-xs font-bold text-slate-700"
                            >Catatan Tambahan (Opsional)</label
                        >
                        <input
                            v-model="bulkForm.notes"
                            type="text"
                            placeholder="Contoh: Paket 8x Pertemuan/Bulan"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm"
                        />
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button
                            type="button"
                            @click="showBulkModal = false"
                            class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-bold text-slate-600"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="bulkForm.processing"
                            class="rounded-xl bg-purple-600 px-5 py-2 text-xs font-bold text-white hover:bg-purple-700"
                        >
                            Generate Sekarang
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL TAGIHAN SATUAN -->
        <div
            v-if="showManualModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs"
        >
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
                <h2 class="mb-4 text-lg font-extrabold text-slate-900">
                    Buat Tagihan Satuan
                </h2>
                <form @submit.prevent="submitManual" class="space-y-4">
                    <div>
                        <label
                            class="mb-1 block text-xs font-bold text-slate-700"
                            >Pilih Siswa</label
                        >
                        <select
                            v-model="manualForm.student_id"
                            @change="onSelectStudentManual"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm"
                            required
                        >
                            <option value="">-- Pilih Siswa --</option>
                            <option
                                v-for="s in students"
                                :key="s.id"
                                :value="s.id"
                            >
                                {{ s.nis }} - {{ s.name }}
                            </option>
                        </select>
                    </div>
                    <div>
                        <label
                            class="mb-1 block text-xs font-bold text-slate-700"
                            >Judul Tagihan</label
                        >
                        <input
                            v-model="manualForm.title"
                            type="text"
                            placeholder="Contoh: Biaya Pendaftaran / Tryout"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm"
                            required
                        />
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label
                                class="mb-1 block text-xs font-bold text-slate-700"
                                >Nominal (Rp)</label
                            >
                            <input
                                v-model="manualForm.amount"
                                type="number"
                                min="1000"
                                step="1000"
                                class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm"
                                required
                            />
                        </div>
                        <div>
                            <label
                                class="mb-1 block text-xs font-bold text-slate-700"
                                >Jatuh Tempo</label
                            >
                            <input
                                v-model="manualForm.due_date"
                                type="date"
                                class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm"
                                required
                            />
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button
                            type="button"
                            @click="showManualModal = false"
                            class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-bold text-slate-600"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="manualForm.processing"
                            class="rounded-xl bg-purple-600 px-5 py-2 text-xs font-bold text-white hover:bg-purple-700"
                        >
                            Simpan Tagihan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL CATAT PEMBAYARAN -->
        <div
            v-if="showPayModal && selectedInvoice"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs"
        >
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
                <h2 class="text-lg font-extrabold text-slate-900">
                    Catat Pembayaran Siswa
                </h2>
                <p class="mt-1 text-xs text-slate-500">
                    {{ selectedInvoice.invoice_number }} ·
                    {{ selectedInvoice.student.name }}
                </p>

                <form @submit.prevent="submitPayment" class="mt-4 space-y-4">
                    <div>
                        <label
                            class="mb-1 block text-xs font-bold text-slate-700"
                            >Nominal Dibayar (Rp)</label
                        >
                        <input
                            v-model="payForm.amount"
                            type="number"
                            min="1000"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm"
                            required
                        />
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label
                                class="mb-1 block text-xs font-bold text-slate-700"
                                >Tanggal Bayar</label
                            >
                            <input
                                v-model="payForm.payment_date"
                                type="date"
                                class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm"
                                required
                            />
                        </div>
                        <div>
                            <label
                                class="mb-1 block text-xs font-bold text-slate-700"
                                >Metode Pembayaran</label
                            >
                            <select
                                v-model="payForm.payment_method"
                                class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm"
                            >
                                <option value="transfer_bank">
                                    Transfer Bank
                                </option>
                                <option value="qris">QRIS</option>
                                <option value="e_wallet">
                                    E-Wallet (DANA/OVO/GoPay)
                                </option>
                                <option value="tunai">Tunai / Cash</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label
                            class="mb-1 block text-xs font-bold text-slate-700"
                            >Catatan / Ref Transfer</label
                        >
                        <input
                            v-model="payForm.notes"
                            type="text"
                            placeholder="Contoh: Transfer BCA a.n. Orang Tua"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm"
                        />
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button
                            type="button"
                            @click="showPayModal = false"
                            class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-bold text-slate-600"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="payForm.processing"
                            class="rounded-xl bg-emerald-600 px-5 py-2 text-xs font-bold text-white hover:bg-emerald-700"
                        >
                            Konfirmasi Pembayaran
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AdminLayout>
</template>
