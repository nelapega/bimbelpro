<script setup lang="ts">
import StudentLayout from '@/layouts/StudentLayout.vue';
import { Head } from '@inertiajs/vue3';
</script>

<template>
    <StudentLayout>
        <Head title="Dashboard Siswa" />

        <div
            class="rounded-2xl border border-purple-100 bg-white p-6 shadow-sm"
        >
            <h1 class="text-2xl font-extrabold text-slate-900">
                Portal Siswa BimbelPro
            </h1>
            <p class="mt-2 text-sm text-slate-500">
                Selamat datang di ruang belajar BimbelPro. Pantau kelas, jadwal
                belajar, absensi, dan status tagihan kamu di sini.
            </p>
        </div>
    </StudentLayout>
</template>
