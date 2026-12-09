<script setup lang="ts">
import TutorLayout from '@/layouts/TutorLayout.vue';
import { Head } from '@inertiajs/vue3';

defineProps<{
    announcements: {
        id: number;
        title: string;
        content: string;
        is_pinned: boolean;
        created_at: string;
        author?: { name: string } | null;
    }[];
}>();

function formatDate(dateStr: string) {
    return new Date(dateStr).toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });
}
</script>

<template>
    <TutorLayout>
        <Head title="Pengumuman" />

        <div class="mb-6">
            <h1 class="text-2xl font-extrabold text-slate-900">Pengumuman Lembaga</h1>
            <p class="mt-1 text-sm text-slate-500">
                Informasi resmi dan edaran akademik dari pengelola BimbelPro.
            </p>
        </div>

        <div class="space-y-4">
            <div
                v-for="item in announcements"
                :key="item.id"
                class="rounded-2xl border border-purple-100 bg-white p-6 shadow-sm"
            >
                <div class="flex flex-wrap items-center gap-2">
                    <span v-if="item.is_pinned" class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-bold text-amber-800">
                        📌 Penting
                    </span>
                    <span class="text-xs text-slate-400">
                        Diterbitkan {{ formatDate(item.created_at) }} oleh {{ item.author?.name ?? 'Admin' }}
                    </span>
                </div>
                <h2 class="mt-2 text-lg font-extrabold text-slate-900">{{ item.title }}</h2>
                <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-slate-600">{{ item.content }}</p>
            </div>
        </div>
    </TutorLayout>
</template>