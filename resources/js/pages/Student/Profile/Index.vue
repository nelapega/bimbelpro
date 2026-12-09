<script setup lang="ts">
import StudentLayout from '@/layouts/StudentLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';

const props = defineProps<{
    user: {
        id: number;
        name: string;
        email: string;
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

const profileForm = useForm({
    name: props.user.name,
    email: props.user.email,
});

const passwordForm = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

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

        <div class="mb-6">
            <h1 class="text-2xl font-extrabold text-slate-900">Profil & Pengaturan Akun</h1>
            <p class="mt-1 text-sm text-slate-500">
                Kelola informasi login dan periksa data akademik yang terdaftar pada sistem BimbelPro.
            </p>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <!-- BIODATA AKADEMIK SISWA (READ-ONLY) -->
            <div class="rounded-2xl border border-purple-100 bg-white p-6 shadow-sm">
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="text-base font-extrabold text-slate-900">Identitas Akademik</h2>
                    <span v-if="student?.nis" class="rounded-lg bg-purple-100 px-2.5 py-1 text-xs font-extrabold text-purple-800">
                        {{ student.nis }}
                    </span>
                </div>

                <dl v-if="student" class="space-y-3.5 text-sm">
                    <div>
                        <dt class="text-xs font-bold text-slate-400">Kelas Terdaftar</dt>
                        <dd class="mt-0.5 font-bold text-slate-900">
                            {{ student.classroom?.name ?? 'Belum ditempatkan' }}
                            <span v-if="student.classroom?.level" class="ml-1 rounded bg-purple-50 px-2 py-0.5 text-[11px] font-bold text-purple-700">
                                {{ student.classroom.level }}
                            </span>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-bold text-slate-400">Periode Semester</dt>
                        <dd class="mt-0.5 font-semibold text-slate-800">
                            {{ student.academic_period?.name ?? '-' }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-bold text-slate-400">Jenjang & Asal Sekolah</dt>
                        <dd class="mt-0.5 font-semibold text-slate-800">
                            {{ student.grade_level }} · {{ student.school_origin ?? '-' }}
                        </dd>
                    </div>
                    <div class="border-t border-slate-100 pt-3">
                        <dt class="text-xs font-bold text-slate-400">Orang Tua / Wali</dt>
                        <dd class="mt-0.5 font-semibold text-slate-800">{{ student.parent_name ?? '-' }}</dd>
                        <dd class="text-xs text-slate-500">WhatsApp Tagihan: {{ student.parent_phone ?? '-' }}</dd>
                    </div>
                </dl>

                <p v-else class="text-xs text-slate-400">
                    Data profil akademik belum terhubung dengan akun ini.
                </p>

                <div class="mt-5 rounded-xl bg-purple-50/70 p-3.5 text-[11px] leading-relaxed text-purple-900">
                    Jika terdapat perubahan kelas, asal sekolah, atau nomor WhatsApp wali, silakan hubungi Admin BimbelPro.
                </div>
            </div>

            <!-- FORM UBAH PROFIL & KATA SANDI -->
            <div class="space-y-6 lg:col-span-2">
                <!-- UBAH NAMA & EMAIL -->
                <div class="rounded-2xl border border-purple-100 bg-white p-6 shadow-sm">
                    <h2 class="mb-4 text-base font-extrabold text-slate-900">Informasi Akun Login</h2>

                    <form @submit.prevent="submitProfile" class="space-y-4">
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label class="mb-1 block text-xs font-bold text-slate-700">Nama Lengkap Siswa</label>
                                <input
                                    v-model="profileForm.name"
                                    type="text"
                                    class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-purple-500 focus:outline-none"
                                    required
                                />
                                <p v-if="profileForm.errors.name" class="mt-1 text-xs text-rose-600">{{ profileForm.errors.name }}</p>
                            </div>

                            <div>
                                <label class="mb-1 block text-xs font-bold text-slate-700">Alamat Email Login</label>
                                <input
                                    v-model="profileForm.email"
                                    type="email"
                                    class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-purple-500 focus:outline-none"
                                    required
                                />
                                <p v-if="profileForm.errors.email" class="mt-1 text-xs text-rose-600">{{ profileForm.errors.email }}</p>
                            </div>
                        </div>

                        <div class="flex justify-end">
                            <button
                                type="submit"
                                :disabled="profileForm.processing"
                                class="rounded-xl bg-purple-600 px-5 py-2.5 text-xs font-bold text-white shadow-xs transition hover:bg-purple-700 disabled:opacity-50"
                            >
                                {{ profileForm.processing ? 'Menyimpan...' : 'Simpan Profil' }}
                            </button>
                        </div>
                    </form>
                </div>

                <!-- UBAH KATA SANDI -->
                <div class="rounded-2xl border border-purple-100 bg-white p-6 shadow-sm">
                    <h2 class="mb-4 text-base font-extrabold text-slate-900">Keamanan & Ganti Kata Sandi</h2>

                    <form @submit.prevent="submitPassword" class="space-y-4">
                        <div>
                            <label class="mb-1 block text-xs font-bold text-slate-700">Kata Sandi Saat Ini</label>
                            <input
                                v-model="passwordForm.current_password"
                                type="password"
                                placeholder="Masukkan kata sandi lama"
                                class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-purple-500 focus:outline-none"
                                required
                            />
                            <p v-if="passwordForm.errors.current_password" class="mt-1 text-xs text-rose-600">
                                {{ passwordForm.errors.current_password }}
                            </p>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label class="mb-1 block text-xs font-bold text-slate-700">Kata Sandi Baru (Min. 6 Karakter)</label>
                                <input
                                    v-model="passwordForm.password"
                                    type="password"
                                    placeholder="Kata sandi baru"
                                    class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-purple-500 focus:outline-none"
                                    required
                                />
                                <p v-if="passwordForm.errors.password" class="mt-1 text-xs text-rose-600">
                                    {{ passwordForm.errors.password }}
                                </p>
                            </div>

                            <div>
                                <label class="mb-1 block text-xs font-bold text-slate-700">Konfirmasi Kata Sandi Baru</label>
                                <input
                                    v-model="passwordForm.password_confirmation"
                                    type="password"
                                    placeholder="Ulangi kata sandi baru"
                                    class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-purple-500 focus:outline-none"
                                    required
                                />
                            </div>
                        </div>

                        <div class="flex justify-end">
                            <button
                                type="submit"
                                :disabled="passwordForm.processing"
                                class="rounded-xl bg-slate-900 px-5 py-2.5 text-xs font-bold text-white shadow-xs transition hover:bg-slate-800 disabled:opacity-50"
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