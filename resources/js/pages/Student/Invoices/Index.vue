<script setup lang="ts">
import StudentLayout from '@/layouts/StudentLayout.vue';
import { Head } from '@inertiajs/vue3';

defineProps<{
    student: {
        name: string;
        parent_name: string | null;
        parent_phone: string | null;
    } | null;
    invoices: {
        id: number;
        invoice_number: string;
        title: string;
        amount: number | string;
        due_date: string;
        status: string;
        notes: string | null;
        payments_sum_amount: number | string | null;
    }[];
}>();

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
    <StudentLayout>
        <Head title="Status Tagihan" />

        <div class="mb-6">
            <h1 class="text-2xl font-extrabold text-slate-900">Informasi Tagihan SPP Bulanan</h1>
            <p class="mt-1 text-sm text-slate-500">
                Rincian tagihan administrasi bimbingan belajar yang dikirimkan ke WhatsApp orang tua
                <strong>({{ student?.parent_phone ?? '-' }})</strong>.
            </p>
        </div>

        <div class="overflow-hidden rounded-2xl border border-purple-100 bg-white shadow-sm">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-purple-100 bg-purple-50/60 text-xs font-bold text-purple-950 uppercase">
                    <tr>
                        <th class="px-5 py-3.5">No. Tagihan</th>
                        <th class="px-5 py-3.5">Keterangan</th>
                        <th class="px-5 py-3.5">Jatuh Tempo</th>
                        <th class="px-5 py-3.5">Nominal</th>
                        <th class="px-5 py-3.5">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <tr v-for="inv in invoices" :key="inv.id" class="hover:bg-purple-50/30">
                        <td class="px-5 py-4 text-xs font-bold text-purple-700">{{ inv.invoice_number }}</td>
                        <td class="px-5 py-4">
                            <p class="font-bold text-slate-900">{{ inv.title }}</p>
                            <p v-if="inv.notes" class="text-xs text-slate-500">{{ inv.notes }}</p>
                        </td>
                        <td class="px-5 py-4 text-xs text-slate-600">{{ formatDate(inv.due_date) }}</td>
                        <td class="px-5 py-4 text-xs font-extrabold text-slate-900">{{ formatRupiah(inv.amount) }}</td>
                        <td class="px-5 py-4">
                            <span
                                class="rounded-full px-3 py-1 text-xs font-bold"
                                :class="
                                    inv.status === 'lunas'
                                        ? 'bg-emerald-100 text-emerald-800'
                                        : 'bg-rose-100 text-rose-700'
                                "
                            >
                                {{ inv.status === 'lunas' ? '✓ Lunas' : 'Belum Lunas' }}
                            </span>
                        </td>
                    </tr>
                    <tr v-if="invoices.length === 0">
                        <td colspan="5" class="px-5 py-8 text-center text-sm text-slate-400">
                            Belum ada data tagihan untuk akun Anda.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </StudentLayout>
</template>