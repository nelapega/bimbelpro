<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{
    invoice: {
        id: number;
        invoice_number: string;
        title: string;
        billing_month: string;
        amount: number | string;
        due_date: string;
        status: string;
        payment_method: string | null;
        payment_sender: string | null;
        updated_at: string;
        student?: {
            nis: string;
            name: string;
            parent_name: string | null;
            classroom?: {
                name: string;
                subject: string;
            } | null;
        } | null;
    };
    backUrl: string;
}>();

function formatRupiah(val: number | string) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(Number(val));
}

function terbilang(nilai: number): string {
    const angka = Math.floor(Math.abs(nilai));
    const baca = ['', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam', 'Tujuh', 'Delapan', 'Sembilan', 'Sepuluh', 'Sebelas'];

    if (angka < 12) return baca[angka];
    if (angka < 20) return `${terbilang(angka - 10)} Belas`;
    if (angka < 100) return `${terbilang(Math.floor(angka / 10))} Puluh ${terbilang(angka % 10)}`.trim();
    if (angka < 200) return `Seratus ${terbilang(angka - 100)}`.trim();
    if (angka < 1000) return `${terbilang(Math.floor(angka / 100))} Ratus ${terbilang(angka % 100)}`.trim();
    if (angka < 2000) return `Seribu ${terbilang(angka - 1000)}`.trim();
    if (angka < 1000000) return `${terbilang(Math.floor(angka / 1000))} Ribu ${terbilang(angka % 1000)}`.trim();
    if (angka < 1000000000) return `${terbilang(Math.floor(angka / 1000000))} Juta ${terbilang(angka % 1000000)}`.trim();
    return '';
}

const amountInWords = computed(() => {
    const num = Number(props.invoice.amount);
    if (num <= 0) return 'Nol Rupiah';
    return `${terbilang(num)} Rupiah`;
});

const paidDateFormatted = computed(() => {
    return new Date(props.invoice.updated_at).toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });
});

function printReceipt() {
    window.print();
}
</script>

<template>
    <Head :title="`Kwitansi ${invoice.invoice_number}`" />

    <div class="min-h-screen bg-[#FAF8FF] py-10 font-['Plus_Jakarta_Sans'] text-slate-800 print:bg-white print:py-0">
        <div class="mx-auto max-w-3xl px-4 sm:px-6 print:max-w-full print:px-0">
            <!-- NAVIGASI (TERSEMBUNYI SAAT PRINT) -->
            <div class="mb-6 flex items-center justify-between print:hidden">
                <Link
                    :href="backUrl"
                    class="rounded-xl border border-purple-200 bg-white px-4 py-2.5 text-xs font-bold text-purple-900 shadow-xs hover:bg-purple-50"
                >
                    ← Kembali ke Daftar Tagihan
                </Link>

                <button
                    type="button"
                    @click="printReceipt"
                    class="rounded-xl bg-purple-600 px-5 py-2.5 text-xs font-bold text-white shadow-sm hover:bg-purple-700"
                >
                    🖨️ Cetak Kwitansi / Simpan PDF
                </button>
            </div>

            <!-- LEMBAR KWITANSI RESMI -->
            <div class="overflow-hidden rounded-3xl border border-purple-200 bg-white shadow-lg print:rounded-none print:border-slate-300 print:shadow-none">
                <!-- KOP LEMBAGA -->
                <div class="flex flex-col justify-between gap-4 bg-[#260645] p-7 text-white sm:flex-row sm:items-center">
                    <div class="flex items-center gap-3.5">
                        <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-purple-600 text-white">
                            <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="m2 10 10-6 10 6-10 6-10-6Z" />
                                <path d="M6 12.5v4.5c3.5 3 8.5 3 12 0v-4.5" />
                            </svg>
                        </div>
                        <div>
                            <h1 class="text-xl font-extrabold tracking-tight">
                                Bimbel<span class="text-purple-300">Pro</span> Indonesia
                            </h1>
                            <p class="text-xs text-purple-200">
                                Lembaga Bimbingan Belajar & Persiapan UTBK Terpadu
                            </p>
                        </div>
                    </div>

                    <div class="sm:text-right">
                        <span class="rounded-lg bg-white/15 px-3 py-1 text-xs font-extrabold tracking-wider text-purple-100 uppercase">
                            Kwitansi Pembayaran
                        </span>
                        <p class="mt-1.5 text-xs font-bold text-white">No: KWT-{{ invoice.invoice_number }}</p>
                    </div>
                </div>

                <!-- BODY KWITANSI -->
                <div class="p-7 sm:p-8">
                    <!-- IDENTITAS SISWA & INFO TRANSAKSI -->
                    <div class="grid grid-cols-1 gap-6 border-b border-slate-100 pb-6 sm:grid-cols-2">
                        <div class="space-y-1.5 text-xs">
                            <p class="font-bold tracking-wider text-slate-400 uppercase">Telah Diterima Dari</p>
                            <p class="text-base font-extrabold text-slate-900">
                                {{ invoice.student?.name ?? '-' }}
                            </p>
                            <p class="text-slate-600">
                                NIS: <strong>{{ invoice.student?.nis ?? '-' }}</strong> · Kelas:
                                <strong>{{ invoice.student?.classroom?.name ?? '-' }}</strong>
                            </p>
                            <p class="text-slate-600">
                                Wali Murid: {{ invoice.student?.parent_name ?? '-' }}
                            </p>
                        </div>

                        <div class="space-y-1.5 text-xs sm:text-right">
                            <p class="font-bold tracking-wider text-slate-400 uppercase">Rincian Transaksi</p>
                            <p class="text-slate-700">
                                Ref. Invoice: <strong>{{ invoice.invoice_number }}</strong>
                            </p>
                            <p class="text-slate-700">
                                Tanggal Lunas: <strong>{{ paidDateFormatted }}</strong>
                            </p>
                            <p class="text-slate-700">
                                Metode: <strong>{{ invoice.payment_method ?? 'Transfer / Tunai' }}</strong>
                            </p>
                            <p v-if="invoice.payment_sender" class="text-slate-600">
                                Pengirim: {{ invoice.payment_sender }}
                            </p>
                        </div>
                    </div>

                    <!-- TABEL RINCIAN -->
                    <div class="mt-6 overflow-hidden rounded-2xl border border-slate-200">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-purple-50 font-bold text-purple-950 uppercase">
                                <tr>
                                    <th class="px-4 py-3">Deskripsi Pembayaran</th>
                                    <th class="px-4 py-3">Periode</th>
                                    <th class="px-4 py-3 text-right">Jumlah</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr>
                                    <td class="px-4 py-4 font-bold text-slate-900">
                                        {{ invoice.title }}
                                    </td>
                                    <td class="px-4 py-4 text-slate-600">
                                        {{ invoice.billing_month }}
                                    </td>
                                    <td class="px-4 py-4 text-right text-sm font-extrabold text-slate-900">
                                        {{ formatRupiah(invoice.amount) }}
                                    </td>
                                </tr>
                            </tbody>
                            <tfoot class="border-t border-slate-200 bg-slate-50">
                                <tr>
                                    <td colspan="2" class="px-4 py-3.5 text-xs font-extrabold text-slate-700 uppercase">
                                        Total Pembayaran Diterima
                                    </td>
                                    <td class="px-4 py-3.5 text-right text-base font-extrabold text-purple-800">
                                        {{ formatRupiah(invoice.amount) }}
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <!-- TERBILANG -->
                    <div class="mt-4 rounded-xl border border-purple-100 bg-purple-50/50 px-4 py-3 text-xs text-purple-950">
                        <span class="font-bold">Terbilang:</span>
                        <span class="italic"> # {{ amountInWords }} #</span>
                    </div>

                    <!-- STEMPEL LUNAS & PENGESAHAN -->
                    <div class="mt-8 flex flex-col items-start justify-between gap-6 sm:flex-row sm:items-end">
                        <div class="inline-flex items-center gap-2 rounded-2xl border-2 border-emerald-600 bg-emerald-50 px-5 py-2.5 text-emerald-800">
                            <span class="text-lg font-extrabold">✓</span>
                            <div>
                                <p class="text-sm leading-none font-extrabold tracking-widest uppercase">
                                    LUNAS / PAID
                                </p>
                                <p class="mt-0.5 text-[10px] font-semibold">Tervalidasi Sistem BimbelPro</p>
                            </div>
                        </div>

                        <div class="text-left text-xs sm:text-right">
                            <p class="text-slate-500">Bandar Lampung, {{ paidDateFormatted }}</p>
                            <p class="mt-10 font-extrabold text-slate-900 underline">Bagian Keuangan BimbelPro</p>
                            <p class="text-[11px] text-slate-500">Bukti pembayaran sah secara elektronik</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
@media print {
    body {
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
}
</style>