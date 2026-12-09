<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps<{
    classrooms: {
        id: number;
        name: string;
        subject: string;
        grade_level: string;
        level: string | null;
        monthly_fee: number | string;
        capacity: number;
        students_count: number;
        tutor?: { name: string } | null;
    }[];
    selectedClassroomId: number | null;
}>();

const form = useForm({
    classroom_id: (props.selectedClassroomId ?? props.classrooms[0]?.id ?? '') as number | string,
    name: '',
    email: '',
    phone: '',
    grade_level: 'SMA',
    school_origin: '',
    parent_name: '',
    parent_phone: '',
    address: '',
    notes: '',
});

function submit() {
    form.post('/daftar-siswa');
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
    <Head title="Pendaftaran Siswa Baru | BimbelPro" />

    <div class="min-h-screen bg-[#FAF8FF] py-10 font-['Plus_Jakarta_Sans'] text-slate-800">
        <div class="mx-auto max-w-3xl px-4 sm:px-6">
            <div class="mb-6 flex items-center justify-between">
                <Link href="/" class="text-xs font-bold text-purple-700 hover:underline">
                    ← Kembali ke Beranda
                </Link>
                <Link href="/cek-pendaftaran-siswa" class="text-xs font-bold text-slate-600 hover:text-purple-700">
                    Cek Status Pendaftaran →
                </Link>
            </div>

            <div class="overflow-hidden rounded-3xl border border-purple-100 bg-white shadow-sm">
                <div class="bg-[#260645] p-7 text-white">
                    <span class="rounded-full bg-white/15 px-3 py-1 text-[11px] font-bold tracking-wider text-purple-200 uppercase">
                        Pendaftaran Online Siswa Baru
                    </span>
                    <h1 class="mt-3 text-2xl font-extrabold">Formulir Pendaftaran BimbelPro</h1>
                    <p class="mt-1 text-xs leading-relaxed text-purple-200">
                        Lengkapi data calon siswa dan kontak WhatsApp orang tua untuk verifikasi kelas serta aktivasi akun Portal Belajar.
                    </p>
                </div>

                <form @submit.prevent="submit" class="space-y-5 p-7">
                    <div>
                        <label class="mb-1.5 block text-xs font-bold text-slate-700">
                            Pilih Program / Kelas Bimbel *
                        </label>
                        <select
                            v-model="form.classroom_id"
                            class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-slate-900 focus:border-purple-500 focus:outline-none"
                            required
                        >
                            <option value="">-- Pilih Kelas yang Diminati --</option>
                            <option v-for="cls in classrooms" :key="cls.id" :value="cls.id">
                                {{ cls.name }} ({{ cls.grade_level }}{{ cls.level ? ` - ${cls.level}` : '' }}) · {{ formatRupiah(cls.monthly_fee) }}/bln
                            </option>
                        </select>
                        <p v-if="form.errors.classroom_id" class="mt-1 text-xs text-rose-600">
                            {{ form.errors.classroom_id }}
                        </p>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-xs font-bold text-slate-700">Nama Lengkap Siswa *</label>
                            <input
                                v-model="form.name"
                                type="text"
                                placeholder="Nama sesuai rapor"
                                class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900"
                                required
                            />
                            <p v-if="form.errors.name" class="mt-1 text-xs text-rose-600">{{ form.errors.name }}</p>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-bold text-slate-700">
                                Email Siswa (Untuk Akun Login) *
                            </label>
                            <input
                                v-model="form.email"
                                type="email"
                                placeholder="siswa@email.com"
                                class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900"
                                required
                            />
                            <p v-if="form.errors.email" class="mt-1 text-xs text-rose-600">{{ form.errors.email }}</p>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-bold text-slate-700">Jenjang Pendidikan *</label>
                            <select
                                v-model="form.grade_level"
                                class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900"
                            >
                                <option value="SD">SD</option>
                                <option value="SMP">SMP</option>
                                <option value="SMA">SMA</option>
                                <option value="UTBK">UTBK / Alumni</option>
                            </select>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-bold text-slate-700">Asal Sekolah</label>
                            <input
                                v-model="form.school_origin"
                                type="text"
                                placeholder="Contoh: SMAN 1 Bandar Lampung"
                                class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900"
                            />
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-bold text-slate-700">Nama Orang Tua / Wali *</label>
                            <input
                                v-model="form.parent_name"
                                type="text"
                                placeholder="Nama lengkap orang tua"
                                class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900"
                                required
                            />
                            <p v-if="form.errors.parent_name" class="mt-1 text-xs text-rose-600">
                                {{ form.errors.parent_name }}
                            </p>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-bold text-slate-700">
                                No. WhatsApp Orang Tua (628...) *
                            </label>
                            <input
                                v-model="form.parent_phone"
                                type="text"
                                placeholder="628123456789"
                                class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900"
                                required
                            />
                            <p v-if="form.errors.parent_phone" class="mt-1 text-xs text-rose-600">
                                {{ form.errors.parent_phone }}
                            </p>
                        </div>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-bold text-slate-700">Alamat Domisili</label>
                        <textarea
                            v-model="form.address"
                            rows="2"
                            placeholder="Alamat tempat tinggal siswa"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900"
                        ></textarea>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-bold text-slate-700">Catatan / Target Belajar (Opsional)</label>
                        <input
                            v-model="form.notes"
                            type="text"
                            placeholder="Contoh: Persiapan UTBK Teknik Informatika / Perbaikan nilai Matematika"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900"
                        />
                    </div>

                    <div class="rounded-xl border border-purple-100 bg-purple-50/70 p-4 text-xs leading-relaxed text-purple-900">
                        Setelah formulir dikirim, Anda akan mendapatkan <strong>Nomor Registrasi</strong>. Admin BimbelPro akan memverifikasi data Anda dan mengaktifkan akun Portal Siswa (password default: <strong>siswa123</strong>).
                    </div>

                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="w-full rounded-xl bg-purple-600 py-3.5 text-sm font-bold text-white shadow-md transition hover:bg-purple-700 disabled:opacity-50"
                    >
                        {{ form.processing ? 'Mengirim Pendaftaran...' : 'Kirim Pendaftaran Siswa Sekarang →' }}
                    </button>
                </form>
            </div>
        </div>
    </div>
</template>