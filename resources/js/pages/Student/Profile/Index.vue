<script setup lang="ts">
import StudentLayout from '@/layouts/StudentLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps<{
    user: {
        id: number;
        name: string;
        email: string;
        avatar: string | null;
    };
    student?: {
        nis: string;
        name: string;
        grade_level: string;
        school_origin: string | null;
        parent_name: string | null;
        parent_phone: string | null;
        classroom?: {
            name: string;
            subject: string;
            level: string | null;
        } | null;
        academic_period?: {
            name: string;
        } | null;
    } | null;
}>();

const fileInput = ref<HTMLInputElement | null>(null);

const initials = computed(() => {
    const parts = (props.student?.name || props.user.name || 'S').trim().split(' ');
    return parts.slice(0, 2).map((p) => p[0]?.toUpperCase()).join('');
});

const avatarForm = useForm({
    avatar: null as File | null,
});

const profileForm = useForm({
    name: props.user.name,
    email: props.user.email,
});

const passwordForm = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

function triggerFileInput() {
    fileInput.value?.click();
}

function handleAvatarChange(event: Event) {
    const target = event.target as HTMLInputElement;
    const file = target.files?.[0];
    if (!file) return;

    avatarForm.avatar = file;
    avatarForm.post('/siswa/profil/foto', {
        forceFormData: true,
        preserveScroll: true,
        onFinish: () => {
            avatarForm.reset();
            if (fileInput.value) fileInput.value.value = '';
        },
    });
}

function submitProfile() {
    profileForm.put('/siswa/profil', {
        preserveScroll: true,
    });
}

function submitPassword() {
    passwordForm.put('/siswa/profil/password', {
        preserveScroll: true,
        onSuccess: () => {
            passwordForm.reset();
        },
    });
}
</script>

<template>
    <StudentLayout>
        <Head title="Pengaturan Akun Siswa" />

    <!-- HEADER HALAMAN -->
        <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900">
                    Profil & Pengaturan Akun
                </h1>
                <p class="mt-1 text-sm text-slate-500">
                    Kelola foto profil, informasi login, dan periksa ringkasan identitas akademik Anda.
                </p>
            </div>

            <a
                v-if="student"
                href="/siswa/kartu-pelajar"
                class="inline-flex items-center gap-2 rounded-xl bg-[#260645] px-4 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-purple-900"
            >
                <span>🪪</span>
                Cetak Kartu Pelajar
            </a>
        </div>

        <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
            <!-- KARTU IDENTITAS AKADEMIK (KIRI - 5 KOLOM) -->
            <div class="xl:col-span-5">
                <div class="overflow-hidden rounded-2xl border border-purple-100 bg-white shadow-sm">
                    <!-- BANNER KARTU SISWA -->
                    <div class="bg-[#260645] p-6 text-white">
                        <div class="flex items-center justify-between gap-3">
                            <span class="rounded-full bg-white/15 px-3 py-1 text-[11px] font-bold tracking-wider text-purple-200 uppercase">
                                Kartu Identitas Siswa
                            </span>
                            <span
                                v-if="student?.nis"
                                class="rounded-lg bg-purple-600 px-3 py-1 text-xs font-extrabold text-white"
                            >
                                {{ student.nis }}
                            </span>
                        </div>

                        <div class="mt-5 flex items-center gap-4">
                            <!-- FOTO PROFIL / AVATAR -->
                            <div class="relative shrink-0">
                                <button
                                    type="button"
                                    @click="triggerFileInput"
                                    title="Klik untuk ganti foto profil"
                                    class="group relative flex h-16 w-16 items-center justify-center overflow-hidden rounded-2xl bg-purple-600 text-lg font-extrabold text-white shadow-md ring-2 ring-white/25 transition hover:ring-purple-300"
                                >
                                    <img
                                        v-if="user.avatar"
                                        :src="`/storage/${user.avatar}`"
                                        :alt="student?.name ?? user.name"
                                        class="h-full w-full object-cover"
                                    />
                                    <span v-else>{{ initials }}</span>

                                    <div class="absolute inset-0 flex items-center justify-center bg-black/50 opacity-0 transition group-hover:opacity-100">
                                        <span class="text-[10px] font-bold text-white">Ubah</span>
                                    </div>
                                </button>

                                <input
                                    ref="fileInput"
                                    type="file"
                                    accept="image/png,image/jpeg,image/webp"
                                    class="hidden"
                                    @change="handleAvatarChange"
                                />
                            </div>

                            <div class="min-w-0 flex-1">
                                <h2 class="truncate text-lg font-extrabold text-white">
                                    {{ student?.name ?? user.name }}
                                </h2>
                                <p class="truncate text-xs text-purple-200">
                                    {{ user.email }}
                                </p>
                                <button
                                    type="button"
                                    @click="triggerFileInput"
                                    :disabled="avatarForm.processing"
                                    class="mt-2 inline-flex items-center gap-1.5 rounded-lg bg-white/15 px-2.5 py-1 text-[11px] font-bold text-white transition hover:bg-white/25 disabled:opacity-50"
                                >
                                    <span>📷</span>
                                    {{ avatarForm.processing ? 'Mengunggah...' : 'Ganti Foto Profil' }}
                                </button>
                            </div>
                        </div>

                        <p v-if="avatarForm.errors.avatar" class="mt-2 text-xs text-rose-300">
                            {{ avatarForm.errors.avatar }}
                        </p>
                    </div>

                    <!-- RINCIAN DATA AKADEMIK -->
                    <div class="p-6">
                        <div v-if="student" class="space-y-3">
                            <div class="rounded-xl border border-purple-100 bg-purple-50/40 p-3.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[11px] font-bold tracking-wider text-purple-800 uppercase">
                                        Kelas Terdaftar
                                    </span>
                                    <span
                                        v-if="student.classroom?.level"
                                        class="rounded-md bg-purple-600 px-2.5 py-0.5 text-[10px] font-bold text-white"
                                    >
                                        {{ student.classroom.level }}
                                    </span>
                                </div>
                                <p class="mt-1 text-sm font-extrabold text-slate-900">
                                    {{ student.classroom?.name ?? 'Belum ditempatkan' }}
                                </p>
                                <p v-if="student.classroom?.subject" class="mt-0.5 text-xs text-slate-600">
                                    Program: {{ student.classroom.subject }}
                                </p>
                            </div>

                            <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3.5">
                                <span class="block text-[11px] font-bold tracking-wider text-slate-500 uppercase">
                                    Periode Semester
                                </span>
                                <p class="mt-1 text-sm font-bold text-slate-900">
                                    {{ student.academic_period?.name ?? '-' }}
                                </p>
                            </div>

                            <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3.5">
                                <span class="block text-[11px] font-bold tracking-wider text-slate-500 uppercase">
                                    Jenjang & Asal Sekolah
                                </span>
                                <div class="mt-1 flex flex-wrap items-center gap-2">
                                    <span class="rounded-md bg-indigo-100 px-2 py-0.5 text-xs font-extrabold text-indigo-800">
                                        {{ student.grade_level }}
                                    </span>
                                    <span class="text-sm font-bold text-slate-900">
                                        {{ student.school_origin ?? '-' }}
                                    </span>
                                </div>
                            </div>

                            <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3.5">
                                <span class="block text-[11px] font-bold tracking-wider text-slate-500 uppercase">
                                    Orang Tua / Wali Murid
                                </span>
                                <p class="mt-1 text-sm font-bold text-slate-900">
                                    {{ student.parent_name ?? '-' }}
                                </p>
                                <div class="mt-1.5 inline-flex items-center gap-1.5 rounded-lg bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-800 ring-1 ring-emerald-200/70">
                                    <span>WhatsApp Tagihan:</span>
                                    <span class="font-bold">{{ student.parent_phone ?? '-' }}</span>
                                </div>
                            </div>
                        </div>

                        <p v-else class="rounded-xl bg-slate-50 p-4 text-center text-xs text-slate-500">
                            Data profil akademik belum terhubung dengan akun ini.
                        </p>

                        <div class="mt-4 flex items-start gap-2.5 rounded-xl border border-purple-100 bg-purple-50/60 p-3.5 text-xs leading-relaxed text-purple-900">
                            <span class="mt-0.5 flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-purple-600 text-[10px] font-bold text-white">
                                i
                            </span>
                            <p>
                                Jika terdapat perubahan kelas, asal sekolah, atau nomor WhatsApp wali, silakan hubungi Admin BimbelPro.
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- KOLOM KANAN: FORM AKUN & KATA SANDI (7 KOLOM) -->
            <div class="space-y-6 xl:col-span-7">
                <div class="rounded-2xl border border-purple-100 bg-white p-6 shadow-sm">
                    <div class="mb-5 border-b border-slate-100 pb-3.5">
                        <h2 class="text-base font-extrabold text-slate-900">Informasi Akun Login</h2>
                        <p class="mt-0.5 text-xs text-slate-500">
                            Perbarui nama tampilan atau alamat email yang digunakan untuk masuk ke portal siswa.
                        </p>
                    </div>

                    <form @submit.prevent="submitProfile" class="space-y-4">
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label class="mb-1.5 block text-xs font-bold text-slate-700">
                                    Nama Lengkap Siswa
                                </label>
                                <input
                                    v-model="profileForm.name"
                                    type="text"
                                    class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm font-medium text-slate-900 transition focus:border-purple-500 focus:ring-2 focus:ring-purple-500/15 focus:outline-none"
                                    required
                                />
                                <p v-if="profileForm.errors.name" class="mt-1 text-xs text-rose-600">
                                    {{ profileForm.errors.name }}
                                </p>
                            </div>

                            <div>
                                <label class="mb-1.5 block text-xs font-bold text-slate-700">
                                    Alamat Email Login
                                </label>
                                <input
                                    v-model="profileForm.email"
                                    type="email"
                                    class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm font-medium text-slate-900 transition focus:border-purple-500 focus:ring-2 focus:ring-purple-500/15 focus:outline-none"
                                    required
                                />
                                <p v-if="profileForm.errors.email" class="mt-1 text-xs text-rose-600">
                                    {{ profileForm.errors.email }}
                                </p>
                            </div>
                        </div>

                        <div class="flex justify-end pt-2">
                            <button
                                type="submit"
                                :disabled="profileForm.processing"
                                class="rounded-xl bg-purple-600 px-5 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-purple-700 disabled:opacity-50"
                            >
                                {{ profileForm.processing ? 'Menyimpan...' : 'Simpan Perubahan Profil' }}
                            </button>
                        </div>
                    </form>
                </div>

                <div class="rounded-2xl border border-purple-100 bg-white p-6 shadow-sm">
                    <div class="mb-5 border-b border-slate-100 pb-3.5">
                        <h2 class="text-base font-extrabold text-slate-900">Keamanan & Ganti Kata Sandi</h2>
                        <p class="mt-0.5 text-xs text-slate-500">
                            Gunakan kombinasi kata sandi yang kuat agar akun belajar Anda tetap aman.
                        </p>
                    </div>

                    <form @submit.prevent="submitPassword" class="space-y-4">
                        <div>
                            <label class="mb-1.5 block text-xs font-bold text-slate-700">
                                Kata Sandi Saat Ini
                            </label>
                            <input
                                v-model="passwordForm.current_password"
                                type="password"
                                placeholder="Masukkan kata sandi lama"
                                class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 transition focus:border-purple-500 focus:ring-2 focus:ring-purple-500/15 focus:outline-none"
                                required
                            />
                            <p v-if="passwordForm.errors.current_password" class="mt-1 text-xs text-rose-600">
                                {{ passwordForm.errors.current_password }}
                            </p>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label class="mb-1.5 block text-xs font-bold text-slate-700">
                                    Kata Sandi Baru (Min. 6 Karakter)
                                </label>
                                <input
                                    v-model="passwordForm.password"
                                    type="password"
                                    placeholder="Kata sandi baru"
                                    class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 transition focus:border-purple-500 focus:ring-2 focus:ring-purple-500/15 focus:outline-none"
                                    required
                                />
                                <p v-if="passwordForm.errors.password" class="mt-1 text-xs text-rose-600">
                                    {{ passwordForm.errors.password }}
                                </p>
                            </div>

                            <div>
                                <label class="mb-1.5 block text-xs font-bold text-slate-700">
                                    Konfirmasi Kata Sandi Baru
                                </label>
                                <input
                                    v-model="passwordForm.password_confirmation"
                                    type="password"
                                    placeholder="Ulangi kata sandi baru"
                                    class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 transition focus:border-purple-500 focus:ring-2 focus:ring-purple-500/15 focus:outline-none"
                                    required
                                />
                            </div>
                        </div>

                        <div class="flex justify-end pt-2">
                            <button
                                type="submit"
                                :disabled="passwordForm.processing"
                                class="rounded-xl bg-slate-900 px-5 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-slate-800 disabled:opacity-50"
                            >
                                {{ passwordForm.processing ? 'Memperbarui...' : 'Perbarui Kata Sandi' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </StudentLayout>
</template>