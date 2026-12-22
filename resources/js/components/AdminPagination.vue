<script setup>
import { computed } from 'vue';

const props = defineProps({
    page: {
        type: Number,
        required: true,
    },
    total: {
        type: Number,
        required: true,
    },
    perPage: {
        type: Number,
        default: 10,
    },
});

const emit = defineEmits(['update:page']);

const totalPages = computed(() => Math.max(1, Math.ceil(props.total / props.perPage)));
const safePage = computed(() => Math.min(Math.max(1, props.page), totalPages.value));
const startItem = computed(() => (props.total === 0 ? 0 : (safePage.value - 1) * props.perPage + 1));
const endItem = computed(() => Math.min(props.total, safePage.value * props.perPage));

function goTo(nextPage) {
    const clamped = Math.min(Math.max(1, nextPage), totalPages.value);
    if (clamped !== props.page) {
        emit('update:page', clamped);
    }
}
</script>

<template>
    <div
        v-if="total > 0"
        class="px-4 sm:px-6 py-3.5 bg-soft/40 dark:bg-white/5 border-t border-line dark:border-white/10 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs sm:text-sm"
    >
        <p class="text-muted dark:text-white/65">
            Menampilkan <span class="font-semibold text-pine dark:text-white">{{ startItem }}–{{ endItem }}</span> dari
            <span class="font-semibold text-pine dark:text-white">{{ total }}</span> data
        </p>

        <div class="flex items-center gap-2 self-end sm:self-auto">
            <button
                type="button"
                @click="goTo(safePage - 1)"
                :disabled="safePage <= 1"
                title="Halaman Sebelumnya"
                aria-label="Halaman Sebelumnya"
                class="w-8 h-8 rounded-lg bg-white dark:bg-forest border border-line dark:border-white/15 inline-flex items-center justify-center text-pine dark:text-white hover:border-amberAccent hover:text-amberAccent disabled:opacity-40 disabled:pointer-events-none transition"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                </svg>
            </button>

            <span class="px-2.5 py-1 rounded-lg bg-white dark:bg-forest border border-line dark:border-white/15 text-xs font-medium text-pine dark:text-white whitespace-nowrap">
                {{ safePage }} / {{ totalPages }}
            </span>

            <button
                type="button"
                @click="goTo(safePage + 1)"
                :disabled="safePage >= totalPages"
                title="Halaman Berikutnya"
                aria-label="Halaman Berikutnya"
                class="w-8 h-8 rounded-lg bg-white dark:bg-forest border border-line dark:border-white/15 inline-flex items-center justify-center text-pine dark:text-white hover:border-amberAccent hover:text-amberAccent disabled:opacity-40 disabled:pointer-events-none transition"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                </svg>
            </button>
        </div>
    </div>
</template>
