<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps<{
    searchedEmail?: string;
    application?: {
        id: number;
        name: string;
        email: string;
        subject_specialization: string;
        education: string;
        status: string;
        admin_notes?: string | null;
        created_at: string;
    } | null;
}>();

const emailInput = ref(props.searchedEmail || '');

function checkStatus() {
    if (!emailInput.value) return;
    router.get('/informasi-pendaftaran/cek', { email: emailInput.value });
}

const progressSteps = [
    {
        key: 'menunggu',
        step: 1,
        label: 'Pengajuan Diterima',
        icon: '📥',
        desc: 'Berkas pengajuan Anda telah masuk ke sistem dan menunggu giliran peninjauan oleh tim akademik.',
    },
    {
        key: 'sedang_ditinjau',
        step: 2,
        label: 'Sedang Ditinjau',
        icon: '🔍',
        desc: 'Tim akademik BimbelPro sedang memeriksa kualifikasi Anda. Kami akan menghubungi Anda via WhatsApp/email untuk jadwal wawancara atau microteaching.',
    },
    {
        key: 'diterima',
        step: 3,
        label: 'Diterima & Akun Aktif',
        icon: '✅',
        desc: 'Selamat! Pengajuan Anda telah disetujui. Akun login Tutor Anda sudah aktif. Silakan masuk ke portal untuk melihat kelas dan jadwal mengajar.',
    },
];

function getActiveStepIndex(status: string) {
    if (status === 'ditolak') return -1;
    return progressSteps.findIndex((s) => s.key === status);
}

function getStatusInfo(status: string) {
    switch (status) {
        case 'menunggu':
            return {
                label: '📥 Menunggu Pemeriksaan',
                badgeClass: 'bg-amber-100 text-amber-800 border-amber-200',
                headerClass: 'from-amber-50 to-orange-50 border-amber-200',
            };
        case 'sedang_ditinjau':
            return {
                label: '🔍 Sedang Ditinjau & Diproses',
                badgeClass: 'bg-blue-100 text-blue-800 border-blue-200',
                headerClass: 'from-blue-50 to-indigo-50 border-blue-200',
            };
        case 'diterima':
            return {
                label: '✅ Diterima Menjadi Tutor',
                badgeClass:
                    'bg-emerald-100 text-emerald-800 border-emerald-200',
                headerClass: 'from-emerald-50 to-teal-50 border-emerald-200',
            };
        case 'ditolak':
            return {
                label: '❌ Belum Sesuai Kriteria',
                badgeClass: 'bg-rose-100 text-rose-800 border-rose-200',
                headerClass: 'from-rose-50 to-pink-50 border-rose-200',
            };
        default:
            return {
                label: status,
                badgeClass: 'bg-slate-100 text-slate-700 border-slate-200',
                headerClass: 'from-slate-50 to-slate-50 border-slate-200',
            };
    }
}
</script>

<template>
    <Head title="Informasi & Cek Status Pendaftaran Tutor | BimbelPro" />

    <div
        class="min-h-screen bg-[#F8FAFC] pb-16 font-['Plus_Jakarta_Sans'] text-slate-800"
    >
        <!-- LIQUID GLASS FLOATING NAVBAR -->
        <header
            class="sticky top-4 z-50 mx-auto max-w-5xl px-4 pt-2 sm:px-6 lg:px-8"
        >
            <nav
                class="relative flex items-center justify-between rounded-2xl border border-white/60 bg-white/70 px-5 py-3.5 shadow-lg shadow-blue-500/5 backdrop-blur-xl transition-all sm:px-6"
            >
                <Link href="/" class="group flex items-center gap-3">
                    <div
                        class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-tr from-[#1E40AF] to-[#2563EB] text-white shadow-md shadow-blue-500/30 transition-transform group-hover:scale-105"
                    >
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="m2 10 10-6 10 6-10 6-10-6Z" />
                            <path d="M6 12.5v4.5c3.5 3 8.5 3 12 0v-4.5" />
                            <path d="M22 10v6" />
                        </svg>
                    </div>
                    <span
                        class="text-xl font-extrabold tracking-tight text-slate-900"
                    >
                        Bimbel<span class="text-blue-600">Pro</span>
                    </span>
                </Link>

                <div class="flex items-center gap-3">
                    <Link
                        href="/daftar-tutor"
                        class="rounded-xl border border-blue-200 bg-blue-50/80 px-4 py-2 text-xs font-bold text-blue-700 shadow-sm transition-all hover:bg-blue-100"
                    >
                        Form Pendaftaran
                    </Link>
                    <Link
                        href="/login"
                        class="rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 px-4 py-2 text-xs font-bold text-white shadow-md shadow-blue-500/25 transition-all hover:opacity-95"
                    >
                        Masuk Sistem
                    </Link>
                </div>
            </nav>
        </header>

        <main class="px-5 py-10 sm:px-6 lg:py-14">
            <div class="mx-auto max-w-4xl space-y-8">
                <div class="flex items-center justify-between">
                    <Link
                        href="/"
                        class="inline-flex items-center gap-1.5 text-xs font-bold text-blue-700 transition hover:text-blue-900 hover:underline"
                    >
                        ← Kembali ke Beranda
                    </Link>
                    <Link
                        href="/daftar-tutor"
                        class="text-xs font-bold text-slate-600 transition hover:text-blue-700"
                    >
                        Daftar Jadi Calon Tutor →
                    </Link>
                </div>

                <!-- STATUS MESSAGE IF ANY -->
                <div
                    v-if="$page.props.flash?.status"
                    class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5 text-sm font-semibold text-emerald-800"
                >
                    {{ $page.props.flash.status }}
                </div>

                <!-- CEK STATUS SECTION -->
                <div
                    class="rounded-3xl border border-blue-100 bg-white p-6 shadow-xl shadow-blue-500/5 sm:p-8"
                >
                    <div class="mb-2 flex items-center gap-3 text-blue-700">
                        <span class="text-xl">◷</span>
                        <h2 class="text-lg font-extrabold text-slate-900">
                            Cek Status Pengajuan Pendaftaran Tutor
                        </h2>
                    </div>

                    <p class="mb-6 text-xs text-slate-500">
                        Masukkan alamat email yang Anda gunakan saat mendaftar
                        untuk melihat perkembangan status verifikasi.
                    </p>

                    <form
                        @submit.prevent="checkStatus"
                        class="flex flex-col gap-3 sm:flex-row"
                    >
                        <input
                            v-model="emailInput"
                            type="email"
                            required
                            placeholder="Ketik email pendaftaran Anda..."
                            class="h-12 flex-1 rounded-xl border border-slate-200 bg-slate-50 px-4 text-sm transition focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-100 focus:outline-none"
                        />
                        <button
                            type="submit"
                            class="h-12 rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 px-6 font-bold text-white shadow-md transition hover:brightness-110"
                        >
                            Cek Status
                        </button>
                    </form>

                    <!-- HASIL PENCARIAN -->
                    <div
                        v-if="searchedEmail"
                        class="mt-6 border-t border-slate-100 pt-6"
                    >
                        <!-- DATA DITEMUKAN -->
                        <div v-if="application">
                            <!-- Header identitas & badge status -->
                            <div
                                class="mb-5 rounded-2xl border bg-gradient-to-br p-5"
                                :class="
                                    getStatusInfo(application.status)
                                        .headerClass
                                "
                            >
                                <div
                                    class="flex flex-col justify-between gap-3 sm:flex-row sm:items-start"
                                >
                                    <div>
                                        <h3
                                            class="text-base font-extrabold text-slate-900"
                                        >
                                            {{ application.name }}
                                        </h3>
                                        <p
                                            class="mt-0.5 text-xs text-slate-600"
                                        >
                                            {{
                                                application.subject_specialization
                                            }}
                                            • {{ application.education }}
                                        </p>
                                        <p
                                            class="mt-1 text-[11px] text-slate-400"
                                        >
                                            Mendaftar:
                                            {{
                                                new Date(
                                                    application.created_at,
                                                ).toLocaleDateString('id-ID', {
                                                    day: 'numeric',
                                                    month: 'long',
                                                    year: 'numeric',
                                                })
                                            }}
                                        </p>
                                    </div>
                                    <span
                                        class="rounded-full border px-4 py-1.5 text-xs font-extrabold whitespace-nowrap"
                                        :class="
                                            getStatusInfo(application.status)
                                                .badgeClass
                                        "
                                    >
                                        {{
                                            getStatusInfo(application.status)
                                                .label
                                        }}
                                    </span>
                                </div>
                            </div>

                            <!-- PROGRESS TRACKER (hanya untuk status normal flow, bukan ditolak) -->
                            <div
                                v-if="application.status !== 'ditolak'"
                                class="mb-4 rounded-2xl border border-blue-100 bg-white p-5"
                            >
                                <p
                                    class="mb-5 text-xs font-extrabold tracking-wider text-blue-900 uppercase"
                                >
                                    Progres Seleksi Anda
                                </p>

                                <!-- Stepper horizontal -->
                                <div class="relative">
                                    <!-- Background line -->
                                    <div
                                        class="absolute top-5 h-0.5 rounded-full bg-slate-100"
                                        style="left: 20px; right: 20px"
                                    ></div>
                                    <!-- Progress line filled -->
                                    <div
                                        class="absolute top-5 h-0.5 rounded-full bg-gradient-to-r from-blue-500 to-indigo-500 transition-all duration-700"
                                        :style="{
                                            left: '20px',
                                            width:
                                                getActiveStepIndex(
                                                    application.status,
                                                ) <= 0
                                                    ? '0%'
                                                    : getActiveStepIndex(
                                                            application.status,
                                                        ) === 1
                                                      ? '50%'
                                                      : '100%',
                                            maxWidth: 'calc(100% - 40px)',
                                        }"
                                    ></div>

                                    <div
                                        class="relative flex justify-between px-2"
                                    >
                                        <div
                                            v-for="(step, idx) in progressSteps"
                                            :key="step.key"
                                            class="flex flex-col items-center gap-2"
                                            style="width: 33%"
                                        >
                                            <!-- Node -->
                                            <div
                                                class="relative z-10 flex h-10 w-10 items-center justify-center rounded-full border-2 text-base font-bold transition-all duration-300"
                                                :class="[
                                                    application.status ===
                                                    step.key
                                                        ? 'scale-110 border-blue-500 bg-blue-600 text-white shadow-lg shadow-blue-200/60'
                                                        : getActiveStepIndex(
                                                                application.status,
                                                            ) > idx
                                                          ? 'border-emerald-400 bg-emerald-500 text-white'
                                                          : 'border-slate-200 bg-white text-slate-300',
                                                ]"
                                            >
                                                <span
                                                    v-if="
                                                        getActiveStepIndex(
                                                            application.status,
                                                        ) > idx &&
                                                        application.status !==
                                                            step.key
                                                    "
                                                    >✓</span
                                                >
                                                <span v-else>{{
                                                    step.icon
                                                }}</span>
                                            </div>

                                            <!-- Label -->
                                            <div
                                                class="max-w-[80px] text-center"
                                            >
                                                <p
                                                    class="text-[10px] leading-tight font-extrabold"
                                                    :class="
                                                        application.status ===
                                                        step.key
                                                            ? 'text-blue-700'
                                                            : getActiveStepIndex(
                                                                    application.status,
                                                                ) > idx
                                                              ? 'text-emerald-600'
                                                              : 'text-slate-400'
                                                    "
                                                >
                                                    {{ step.label }}
                                                </p>
                                                <p
                                                    class="mt-0.5 text-[9px] leading-tight text-slate-400"
                                                >
                                                    Tahap {{ step.step }} dari 3
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Deskripsi tahap aktif -->
                                <div
                                    class="mt-5 rounded-xl border border-blue-100 bg-blue-50 p-4 text-xs leading-relaxed text-slate-600"
                                >
                                    <p class="mb-1 font-bold text-slate-800">
                                        {{
                                            progressSteps.find(
                                                (s) =>
                                                    s.key ===
                                                    application!.status,
                                            )?.label
                                        }}
                                    </p>
                                    {{
                                        progressSteps.find(
                                            (s) =>
                                                s.key === application!.status,
                                        )?.desc
                                    }}
                                </div>
                            </div>

                            <!-- STATUS DITOLAK -->
                            <div
                                v-if="application.status === 'ditolak'"
                                class="mb-4 rounded-2xl border border-rose-200 bg-rose-50 p-5"
                            >
                                <div class="flex gap-3">
                                    <span class="shrink-0 text-2xl">❌</span>
                                    <div>
                                        <p
                                            class="text-sm font-bold text-rose-800"
                                        >
                                            Pengajuan Belum Sesuai Kriteria
                                        </p>
                                        <p
                                            class="mt-1 text-xs leading-relaxed text-rose-600"
                                        >
                                            Mohon maaf, saat ini kualifikasi
                                            yang Anda ajukan belum sesuai dengan
                                            kebutuhan formasi tenaga pengajar
                                            kami. Anda dapat mencoba mendaftar
                                            kembali di lain waktu.
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <!-- CATATAN DARI ADMIN -->
                            <div
                                v-if="application.admin_notes"
                                class="mb-4 rounded-2xl border border-indigo-100 bg-indigo-50 p-4"
                            >
                                <div class="flex items-start gap-3">
                                    <span class="shrink-0 text-lg">💬</span>
                                    <div class="text-xs">
                                        <p
                                            class="mb-1.5 font-extrabold text-indigo-900"
                                        >
                                            Catatan dari Tim Akademik BimbelPro:
                                        </p>
                                        <p
                                            class="leading-relaxed text-indigo-700 italic"
                                        >
                                            "{{ application.admin_notes }}"
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <!-- CTA JIKA DITERIMA -->
                            <div
                                v-if="application.status === 'diterima'"
                                class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5"
                            >
                                <p
                                    class="mb-1 text-sm font-extrabold text-emerald-900"
                                >
                                    🎉 Selamat! Akun Tutor Anda sudah aktif.
                                </p>
                                <p
                                    class="mb-4 text-xs leading-relaxed text-emerald-700"
                                >
                                    Silakan masuk menggunakan email
                                    <strong>{{ application.email }}</strong> dan
                                    password yang telah diberikan oleh admin.
                                    Ganti password Anda setelah login pertama.
                                </p>
                                <Link
                                    href="/login"
                                    class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-5 py-2.5 text-xs font-bold text-white shadow-md shadow-emerald-200 transition hover:bg-emerald-700"
                                >
                                    Masuk ke Portal Tutor →
                                </Link>
                            </div>
                        </div>

                        <!-- DATA TIDAK DITEMUKAN -->
                        <div
                            v-else
                            class="rounded-2xl border border-dashed border-slate-200 bg-slate-50 p-8 text-center"
                        >
                            <p class="mb-2 text-3xl">🔎</p>
                            <p class="text-sm font-bold text-slate-700">
                                Data Pendaftaran Tidak Ditemukan
                            </p>
                            <p class="mt-1 text-xs text-slate-500">
                                Tidak ada pengajuan pendaftaran dengan email
                                <span class="font-bold text-blue-600">{{
                                    searchedEmail
                                }}</span
                                >.
                            </p>
                            <div class="mt-4">
                                <Link
                                    href="/daftar-tutor"
                                    class="text-xs font-bold text-blue-600 hover:text-blue-800"
                                >
                                    Belum mendaftar? Klik di sini untuk daftar
                                    sebagai calon tutor →
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ALUR LENGKAP PENERIMAAN -->
                <div
                    class="rounded-3xl border border-blue-100 bg-white p-6 shadow-sm sm:p-8"
                >
                    <h2 class="mb-6 text-lg font-extrabold text-slate-900">
                        Alur Penerimaan Calon Pengajar BimbelPro
                    </h2>

                    <div class="grid gap-6 sm:grid-cols-2">
                        <div
                            class="flex gap-4 rounded-2xl border border-blue-100/60 bg-blue-50/60 p-4"
                        >
                            <div
                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-600 text-sm font-bold text-white"
                            >
                                1
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-slate-900">
                                    Pengajuan Pendaftaran
                                </h3>
                                <p
                                    class="mt-1 text-xs leading-relaxed text-slate-600"
                                >
                                    Calon pengajar mengisi formulir data diri,
                                    pendidikan, bidang keahlian, dan motivasi
                                    melalui halaman publik.
                                </p>
                            </div>
                        </div>

                        <div
                            class="flex gap-4 rounded-2xl border border-blue-100/60 bg-blue-50/60 p-4"
                        >
                            <div
                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-600 text-sm font-bold text-white"
                            >
                                2
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-slate-900">
                                    Pemeriksaan Berkas
                                </h3>
                                <p
                                    class="mt-1 text-xs leading-relaxed text-slate-600"
                                >
                                    Admin akademik meneliti kecocokan latar
                                    belakang pendidikan dengan kebutuhan kelas
                                    belajar aktif.
                                </p>
                            </div>
                        </div>

                        <div
                            class="flex gap-4 rounded-2xl border border-blue-100/60 bg-blue-50/60 p-4"
                        >
                            <div
                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-600 text-sm font-bold text-white"
                            >
                                3
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-slate-900">
                                    Seleksi & Wawancara
                                </h3>
                                <p
                                    class="mt-1 text-xs leading-relaxed text-slate-600"
                                >
                                    Calon tutor terpilih dihubungi untuk
                                    wawancara teknis dan microteaching untuk
                                    menguji metode komunikasi.
                                </p>
                            </div>
                        </div>

                        <div
                            class="flex gap-4 rounded-2xl border border-blue-100/60 bg-blue-50/60 p-4"
                        >
                            <div
                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-600 text-sm font-bold text-white"
                            >
                                4
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-slate-900">
                                    Aktivasi Akun & Penugasan
                                </h3>
                                <p
                                    class="mt-1 text-xs leading-relaxed text-slate-600"
                                >
                                    Setelah disetujui, akun Tutor diaktifkan
                                    otomatis dan diberikan akses ke kelas serta
                                    jadwal mengajar.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</template>
