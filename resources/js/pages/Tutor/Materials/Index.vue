<script setup lang="ts">
import TutorLayout from '@/layouts/TutorLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

interface Material {
    id: number;
    classroom_id: number;
    title: string;
    description: string | null;
    meeting_number: number | null;
    type: 'document' | 'video';
    file_path: string | null;
    video_url: string | null;
    created_at: string;
    classroom: { id: number; name: string; level: string | null };
}

const props = defineProps<{
    materials: Material[];
    classrooms: { id: number; name: string; subject: string; level: string | null }[];
    selectedClassroom: number | null;
}>();

const filterClassroom = ref<number | string>(props.selectedClassroom ?? '');

const form = useForm({
    classroom_id: (props.selectedClassroom ?? props.classrooms[0]?.id ?? '') as number | string,
    title: '',
    description: '',
    meeting_number: 1,
    type: 'document' as 'document' | 'video',
    file: null as File | null,
    video_url: '',
});

function applyFilter() {
    router.get(
        '/tutor/bahan-ajar',
        filterClassroom.value ? { classroom_id: filterClassroom.value } : {},
        { preserveState: true, replace: true }
    );
}

function handleFileChange(event: Event) {
    const target = event.target as HTMLInputElement;
    form.file = target.files?.[0] ?? null;
}

function submit() {
    form.post('/tutor/bahan-ajar', {
        forceFormData: true,
        onSuccess: () => {
            form.title = '';
            form.description = '';
            form.file = null;
            form.video_url = '';
        },
    });
}

function deleteMaterial(id: number) {
    if (confirm('Hapus bahan ajar ini?')) {
        router.delete(`/tutor/bahan-ajar/${id}`, { preserveScroll: true });
    }
}
</script>

<template>
    <TutorLayout>
        <Head title="Bahan Ajar" />

        <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900">Bahan Ajar & Video Pembelajaran</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Unggah modul PDF/PPTX atau bagikan tautan video penjelasan agar dapat diakses siswa.
                </p>
            </div>

            <select
                v-model="filterClassroom"
                @change="applyFilter"
                class="rounded-xl border border-purple-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-700"
            >
                <option value="">Semua Kelas Saya</option>
                <option v-for="c in classrooms" :key="c.id" :value="c.id">{{ c.name }}</option>
            </select>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <!-- FORM UPLOAD BAHAN AJAR -->
            <div class="rounded-2xl border border-purple-100 bg-white p-6 shadow-sm">
                <h2 class="mb-4 text-base font-extrabold text-slate-900">Bagikan Materi Baru</h2>

                <form @submit.prevent="submit" class="space-y-4">
                    <div>
                        <label class="mb-1 block text-xs font-bold text-slate-700">Kelas Tujuan</label>
                        <select v-model="form.classroom_id" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm" required>
                            <option value="">-- Pilih Kelas --</option>
                            <option v-for="c in classrooms" :key="c.id" :value="c.id">
                                {{ c.name }} {{ c.level ? `(${c.level})` : '' }}
                            </option>
                        </select>
                    </div>

                    <div class="grid grid-cols-3 gap-2">
                        <div class="col-span-1">
                            <label class="mb-1 block text-xs font-bold text-slate-700">Pertemuan</label>
                            <input v-model="form.meeting_number" type="number" min="1" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm" />
                        </div>
                        <div class="col-span-2">
                            <label class="mb-1 block text-xs font-bold text-slate-700">Jenis Materi</label>
                            <select v-model="form.type" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                                <option value="document">Dokumen Modul (PDF/PPT/DOC)</option>
                                <option value="video">Video Pembelajaran (Link)</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-bold text-slate-700">Judul Bahan Ajar</label>
                        <input
                            v-model="form.title"
                            type="text"
                            placeholder="Contoh: Rangkuman & Latihan Soal Limit Fungsi"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm"
                            required
                        />
                        <p v-if="form.errors.title" class="mt-1 text-xs text-rose-600">{{ form.errors.title }}</p>
                    </div>

                    <div v-if="form.type === 'document'">
                        <label class="mb-1 block text-xs font-bold text-slate-700">
                            File Dokumen (PDF, DOCX, PPTX, JPG/PNG · Maks 15MB)
                        </label>
                        <input
                            type="file"
                            accept=".pdf,.doc,.docx,.ppt,.pptx,.jpg,.jpeg,.png"
                            @change="handleFileChange"
                            class="w-full rounded-xl border border-dashed border-purple-300 bg-purple-50/40 p-2.5 text-xs"
                            required
                        />
                        <p v-if="form.errors.file" class="mt-1 text-xs text-rose-600">{{ form.errors.file }}</p>
                    </div>

                    <div v-else>
                        <label class="mb-1 block text-xs font-bold text-slate-700">
                            Tautan Video (YouTube Unlisted / Google Drive)
                        </label>
                        <input
                            v-model="form.video_url"
                            type="url"
                            placeholder="https://www.youtube.com/watch?v=..."
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm"
                            required
                        />
                        <p v-if="form.errors.video_url" class="mt-1 text-xs text-rose-600">{{ form.errors.video_url }}</p>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-bold text-slate-700">Catatan / Instruksi Belajar</label>
                        <textarea
                            v-model="form.description"
                            rows="2"
                            placeholder="Instruksi singkat untuk siswa..."
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm"
                        ></textarea>
                    </div>

                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="w-full rounded-xl bg-purple-600 px-4 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-purple-700 disabled:opacity-50"
                    >
                        {{ form.processing ? 'Mengunggah...' : '+ Bagikan Bahan Ajar' }}
                    </button>
                </form>
            </div>

            <!-- DAFTAR BAHAN AJAR -->
            <div class="space-y-3 lg:col-span-2">
                <div
                    v-for="item in materials"
                    :key="item.id"
                    class="flex flex-col justify-between gap-4 rounded-2xl border border-purple-100 bg-white p-5 shadow-sm sm:flex-row sm:items-center"
                >
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-md bg-purple-100 px-2 py-0.5 text-[11px] font-bold text-purple-800">
                                {{ item.classroom.name }}
                            </span>
                            <span v-if="item.meeting_number" class="rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-700">
                                Pertemuan {{ item.meeting_number }}
                            </span>
                            <span
                                class="rounded-md px-2 py-0.5 text-[11px] font-bold"
                                :class="
                                    item.type === 'video'
                                        ? 'bg-rose-100 text-rose-700'
                                        : 'bg-indigo-100 text-indigo-700'
                                "
                            >
                                {{ item.type === 'video' ? '▶ Video' : '📄 Dokumen' }}
                            </span>
                        </div>

                        <h3 class="text-base font-extrabold text-slate-900">{{ item.title }}</h3>
                        <p v-if="item.description" class="text-xs text-slate-500">{{ item.description }}</p>
                    </div>

                    <div class="flex shrink-0 items-center gap-2">
                        <a
                            v-if="item.type === 'document' && item.file_path"
                            :href="`/storage/${item.file_path}`"
                            target="_blank"
                            class="rounded-xl bg-purple-50 px-3.5 py-2 text-xs font-bold text-purple-800 ring-1 ring-purple-200 hover:bg-purple-100"
                        >
                            Unduh / Lihat
                        </a>
                        <a
                            v-if="item.type === 'video' && item.video_url"
                            :href="item.video_url"
                            target="_blank"
                            class="rounded-xl bg-rose-50 px-3.5 py-2 text-xs font-bold text-rose-700 ring-1 ring-rose-200 hover:bg-rose-100"
                        >
                            Buka Video
                        </a>
                        <button
                            @click="deleteMaterial(item.id)"
                            class="rounded-xl border border-slate-200 px-3 py-2 text-xs font-bold text-slate-500 hover:border-rose-200 hover:text-rose-600"
                        >
                            Hapus
                        </button>
                    </div>
                </div>

                <div v-if="materials.length === 0" class="rounded-2xl border border-purple-100 bg-white p-10 text-center text-sm text-slate-400">
                    Belum ada bahan ajar yang diunggah untuk kelas ini.
                </div>
            </div>
        </div>
    </TutorLayout>
</template>