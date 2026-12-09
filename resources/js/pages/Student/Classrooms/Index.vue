<script setup lang="ts">
import StudentLayout from '@/layouts/StudentLayout.vue';
import { Head } from '@inertiajs/vue3';
import { ref } from 'vue';

interface Material {
    id: number;
    title: string;
    description: string | null;
    meeting_number: number | null;
    type: 'document' | 'video';
    file_path: string | null;
    video_url: string | null;
    tutor?: { name: string } | null;
}

defineProps<{
    classroom: {
        name: string;
        subject: string;
        grade_level: string;
        level: string | null;
        room: string | null;
        academic_period?: { name: string } | null;
        tutor?: {
            name: string;
            email: string;
            tutor_application?: {
                education: string;
                subject_specialization: string;
            } | null;
        } | null;
    } | null;
    materials: Material[];
}>();

const activeVideoId = ref<number | null>(null);

function getYoutubeEmbedUrl(url: string | null): string | null {
    if (!url) return null;
    const regExp = /(?:youtube\.com\/(?:watch\?v=|embed\/|shorts\/)|youtu\.be\/)([a-zA-Z0-9_-]{11})/;
    const match = url.match(regExp);
    return match ? `https://www.youtube.com/embed/${match[1]}` : null;
}
</script>

<template>
    <StudentLayout>
        <Head title="Kelas & Bahan Ajar" />

        <div class="mb-6">
            <h1 class="text-2xl font-extrabold text-slate-900">Kelas & Bahan Ajar</h1>
            <p class="mt-1 text-sm text-slate-500">
                Informasi kelas, profil Tutor pengampu, serta modul dan video materi pembelajaran.
            </p>
        </div>

        <template v-if="classroom">
            <!-- KARTU INFO KELAS & TUTOR -->
            <div class="mb-6 grid grid-cols-1 gap-4 rounded-2xl border border-purple-100 bg-white p-6 shadow-sm md:grid-cols-2">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="rounded-lg bg-purple-100 px-2.5 py-1 text-xs font-bold text-purple-800">
                            {{ classroom.grade_level }} {{ classroom.level ? `· ${classroom.level}` : '' }}
                        </span>
                        <span class="text-xs font-semibold text-slate-400">
                            {{ classroom.academic_period?.name ?? 'Semester Aktif' }}
                        </span>
                    </div>
                    <h2 class="mt-2.5 text-xl font-extrabold text-slate-900">{{ classroom.name }}</h2>
                    <p class="text-xs font-semibold text-purple-700">Mata Pelajaran: {{ classroom.subject }}</p>
                    <p class="mt-1 text-xs text-slate-500">Ruang Belajar: {{ classroom.room ?? '-' }}</p>
                </div>

                <div class="rounded-xl border border-purple-100 bg-purple-50/50 p-4">
                    <p class="text-[11px] font-bold tracking-wider text-purple-800 uppercase">Tutor Pengampu</p>
                    <p class="mt-1 text-base font-extrabold text-slate-900">
                        {{ classroom.tutor?.name ?? 'Belum ditentukan' }}
                    </p>
                    <p v-if="classroom.tutor?.tutor_application" class="mt-1 text-xs text-slate-600">
                        {{ classroom.tutor.tutor_application.education }} ·
                        {{ classroom.tutor.tutor_application.subject_specialization }}
                    </p>
                </div>
            </div>

            <!-- DAFTAR BAHAN AJAR -->
            <h2 class="mb-4 text-lg font-extrabold text-slate-900">Daftar Materi & Modul Pembelajaran</h2>

            <div class="space-y-4">
                <div
                    v-for="mat in materials"
                    :key="mat.id"
                    class="rounded-2xl border border-purple-100 bg-white p-5 shadow-sm"
                >
                    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                        <div class="space-y-1">
                            <div class="flex items-center gap-2">
                                <span v-if="mat.meeting_number" class="rounded-md bg-purple-100 px-2.5 py-0.5 text-[11px] font-bold text-purple-800">
                                    Pertemuan {{ mat.meeting_number }}
                                </span>
                                <span
                                    class="rounded-md px-2.5 py-0.5 text-[11px] font-bold"
                                    :class="
                                        mat.type === 'video'
                                            ? 'bg-rose-100 text-rose-700'
                                            : 'bg-indigo-100 text-indigo-700'
                                    "
                                >
                                    {{ mat.type === 'video' ? '▶ Video Materi' : '📄 Dokumen Modul' }}
                                </span>
                            </div>

                            <h3 class="text-base font-extrabold text-slate-900">{{ mat.title }}</h3>
                            <p v-if="mat.description" class="text-xs text-slate-600">{{ mat.description }}</p>
                        </div>

                        <div class="flex shrink-0 items-center gap-2">
                            <a
                                v-if="mat.type === 'document' && mat.file_path"
                                :href="`/storage/${mat.file_path}`"
                                download
                                target="_blank"
                                class="rounded-xl bg-purple-600 px-4 py-2.5 text-xs font-bold text-white shadow-xs transition hover:bg-purple-700"
                            >
                                ⬇ Download Materi
                            </a>

                            <template v-if="mat.type === 'video' && mat.video_url">
                                <button
                                    v-if="getYoutubeEmbedUrl(mat.video_url)"
                                    @click="activeVideoId = activeVideoId === mat.id ? null : mat.id"
                                    class="rounded-xl bg-rose-600 px-4 py-2.5 text-xs font-bold text-white shadow-xs transition hover:bg-rose-700"
                                >
                                    {{ activeVideoId === mat.id ? 'Tutup Pemutar Video' : '▶ Tonton di Sini' }}
                                </button>
                                <a
                                    :href="mat.video_url"
                                    target="_blank"
                                    class="rounded-xl border border-slate-200 px-3.5 py-2.5 text-xs font-bold text-slate-700 hover:bg-slate-50"
                                >
                                    Buka Tab Baru ↗
                                </a>
                            </template>
                        </div>
                    </div>

                    <!-- PEMUTAR VIDEO YOUTUBE EMBED -->
                    <div
                        v-if="mat.type === 'video' && activeVideoId === mat.id && getYoutubeEmbedUrl(mat.video_url)"
                        class="mt-4 overflow-hidden rounded-xl border border-purple-100 bg-black"
                    >
                        <div class="aspect-video w-full">
                            <iframe
                                :src="getYoutubeEmbedUrl(mat.video_url)!"
                                class="h-full w-full"
                                frameborder="0"
                                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                                allowfullscreen
                            ></iframe>
                        </div>
                    </div>
                </div>

                <div v-if="materials.length === 0" class="rounded-2xl border border-purple-100 bg-white p-10 text-center text-sm text-slate-400">
                    Belum ada bahan ajar yang dibagikan oleh Tutor pada kelas ini.
                </div>
            </div>
        </template>

        <div v-else class="rounded-2xl border border-purple-100 bg-white p-10 text-center text-sm text-slate-400">
            Anda belum terdaftar pada kelas aktif mana pun.
        </div>
    </StudentLayout>
</template>