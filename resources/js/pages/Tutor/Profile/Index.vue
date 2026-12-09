<script setup lang="ts">
import TutorLayout from '@/layouts/TutorLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';

const props = defineProps<{
    user: { id: number; name: string; email: string };
    application?: {
        education: string;
        subject_specialization: string;
        experience_years: string;
        phone: string;
    } | null;
}>();

const form = useForm({
    name: props.user.name,
    email: props.user.email,
});

function submit() {
    form.put('/tutor/profil');
}
</script>

<template>
    <TutorLayout>
        <Head title="Profil Saya" />

        <div class="mb-6">
            <h1 class="text-2xl font-extrabold text-slate-900">Profil Tenaga Pengajar</h1>
            <p class="mt-1 text-sm text-slate-500">
                Perbarui identitas akun dan lihat informasi kualifikasi mengajar Anda.
            </p>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <div class="rounded-2xl border border-purple-100 bg-white p-6 shadow-sm">
                <h2 class="mb-4 text-base font-extrabold text-slate-900">Informasi Akun Login</h2>
                <form @submit.prevent="submit" class="space-y-4">
                    <div>
                        <label class="mb-1 block text-xs font-bold text-slate-700">Nama Lengkap & Gelar</label>
                        <input v-model="form.name" type="text" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm" required />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold text-slate-700">Email Login</label>
                        <input v-model="form.email" type="email" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm" required />
                    </div>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="rounded-xl bg-purple-600 px-5 py-2.5 text-xs font-bold text-white hover:bg-purple-700"
                    >
                        Simpan Perubahan
                    </button>
                </form>
            </div>

            <div v-if="application" class="rounded-2xl border border-purple-100 bg-white p-6 shadow-sm">
                <h2 class="mb-4 text-base font-extrabold text-slate-900">Data Kualifikasi Tutor</h2>
                <dl class="space-y-3 text-sm">
                    <div>
                        <dt class="text-xs font-bold text-slate-400">Pendidikan Terakhir</dt>
                        <dd class="font-semibold text-slate-800">{{ application.education }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-bold text-slate-400">Spesialisasi Mata Pelajaran</dt>
                        <dd class="font-semibold text-slate-800">{{ application.subject_specialization }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-bold text-slate-400">Pengalaman Mengajar</dt>
                        <dd class="font-semibold text-slate-800">{{ application.experience_years }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-bold text-slate-400">Kontak Terdaftar</dt>
                        <dd class="font-semibold text-slate-800">{{ application.phone }}</dd>
                    </div>
                </dl>
            </div>
        </div>
    </TutorLayout>
</template>