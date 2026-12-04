<script setup lang="ts">
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';

interface Payment {
    id: number;
    payment_number: string;
    amount: number | string;
    payment_date: string;
    payment_method: string;
    status: string;
    notes: string | null;
    student: { id: number; nis: string; name: string };
    invoice: { id: number; invoice_number: string; title: string };
}

const props = defineProps<{
    payments: Payment[];
    unpaidInvoices: {
        id: number;
        student_id: number;
        invoice_number: string;
        title: string;
        amount: number | string;
        student: { id: number; nis: string; name: string };
    }[];
}>();

const form = useForm({
    invoice_id: '' as number | string,
    student_id: 0,
    amount: 0,
    payment_date: new Date().toISOString().slice(0, 10),
    payment_method: 'transfer_bank',
    notes: '',
});

function onSelectInvoice() {
    const inv = props.unpaidInvoices.find(
        (i) => i.id === Number(form.invoice_id),
    );
    if (inv) {
        form.student_id = inv.student_id;
        form.amount = Number(inv.amount);
    }
}

function submit() {
    form.post('/admin/pembayaran', {
        onSuccess: () => form.reset(),
    });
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
        <Head title="Riwayat Pembayaran" />

        <div class="mb-6">
            <h1 class="text-2xl font-extrabold text-slate-900">
                Pencatatan & Riwayat Pembayaran
            </h1>
            <p class="mt-1 text-sm text-slate-500">
                Catat pelunasan tagihan siswa secara penuh maupun bertahap.
            </p>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <!-- FORM INPUT PEMBAYARAN -->
            <div
                class="rounded-2xl border border-purple-100 bg-white p-6 shadow-sm"
            >
                <h2 class="mb-4 text-base font-bold text-slate-900">
                    Input Pembayaran Baru
                </h2>
                <form @submit.prevent="submit" class="space-y-4">
                    <div>
                        <label
                            class="mb-1 block text-xs font-bold text-slate-700"
                            >Pilih Tagihan Belum Lunas</label
                        >
                        <select
                            v-model="form.invoice_id"
                            @change="onSelectInvoice"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-xs font-semibold"
                            required
                        >
                            <option value="">-- Pilih No. Tagihan --</option>
                            <option
                                v-for="inv in unpaidInvoices"
                                :key="inv.id"
                                :value="inv.id"
                            >
                                {{ inv.invoice_number }} -
                                {{ inv.student.name }} ({{
                                    formatRupiah(inv.amount)
                                }})
                            </option>
                        </select>
                    </div>

                    <div>
                        <label
                            class="mb-1 block text-xs font-bold text-slate-700"
                            >Nominal Dibayar (Rp)</label
                        >
                        <input
                            v-model="form.amount"
                            type="number"
                            min="1000"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm"
                            required
                        />
                    </div>

                    <div>
                        <label
                            class="mb-1 block text-xs font-bold text-slate-700"
                            >Tanggal Pembayaran</label
                        >
                        <input
                            v-model="form.payment_date"
                            type="date"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm"
                            required
                        />
                    </div>

                    <div>
                        <label
                            class="mb-1 block text-xs font-bold text-slate-700"
                            >Metode</label
                        >
                        <select
                            v-model="form.payment_method"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm"
                        >
                            <option value="transfer_bank">Transfer Bank</option>
                            <option value="qris">QRIS</option>
                            <option value="e_wallet">E-Wallet</option>
                            <option value="tunai">Tunai</option>
                        </select>
                    </div>

                    <div>
                        <label
                            class="mb-1 block text-xs font-bold text-slate-700"
                            >Catatan</label
                        >
                        <input
                            v-model="form.notes"
                            type="text"
                            placeholder="Keterangan bukti bayar"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm"
                        />
                    </div>

                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="w-full rounded-xl bg-purple-600 px-4 py-2.5 text-xs font-bold text-white shadow-sm hover:bg-purple-700"
                    >
                        Simpan Pembayaran
                    </button>
                </form>
            </div>

            <!-- RIWAYAT PEMBAYARAN -->
            <div class="lg:col-span-2">
                <div
                    class="overflow-hidden rounded-2xl border border-purple-100 bg-white shadow-sm"
                >
                    <table class="w-full text-left text-sm">
                        <thead
                            class="border-b border-purple-100 bg-purple-50/60 text-xs font-bold text-purple-950 uppercase"
                        >
                            <tr>
                                <th class="px-5 py-3.5">No. Kuitansi</th>
                                <th class="px-5 py-3.5">Siswa & Tagihan</th>
                                <th class="px-5 py-3.5">Tanggal & Metode</th>
                                <th class="px-5 py-3.5 text-right">Nominal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr
                                v-for="pay in payments"
                                :key="pay.id"
                                class="hover:bg-purple-50/30"
                            >
                                <td
                                    class="px-5 py-4 text-xs font-bold text-purple-700"
                                >
                                    {{ pay.payment_number }}
                                </td>
                                <td class="px-5 py-4">
                                    <p class="font-bold text-slate-900">
                                        {{ pay.student.name }}
                                    </p>
                                    <p class="text-xs text-slate-500">
                                        {{ pay.invoice.invoice_number }} ·
                                        {{ pay.invoice.title }}
                                    </p>
                                </td>
                                <td class="px-5 py-4 text-xs text-slate-600">
                                    <p>{{ formatDate(pay.payment_date) }}</p>
                                    <span
                                        class="mt-0.5 inline-block rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-semibold uppercase"
                                    >
                                        {{
                                            pay.payment_method.replace('_', ' ')
                                        }}
                                    </span>
                                </td>
                                <td
                                    class="px-5 py-4 text-right text-xs font-extrabold text-emerald-700"
                                >
                                    {{ formatRupiah(pay.amount) }}
                                </td>
                            </tr>
                            <tr v-if="payments.length === 0">
                                <td
                                    colspan="4"
                                    class="px-5 py-8 text-center text-sm text-slate-400"
                                >
                                    Belum ada riwayat pembayaran.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
