<script setup>
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';

const props = defineProps({
    modelValue: {
        type: [String, Number],
        default: '',
    },
    options: {
        type: Array,
        required: true,

    },
    placeholder: {
        type: String,
        default: 'Pilih opsi...',
    },
    searchable: {
        type: Boolean,
        default: false,
    },
    searchPlaceholder: {
        type: String,
        default: 'Cari...',
    },
});

const emit = defineEmits(['update:modelValue']);

const isOpen = ref(false);
const searchQuery = ref('');
const searchInputRef = ref(null);
const containerRef = ref(null);

const normalizedOptions = computed(() =>
    props.options.map((opt) =>
        typeof opt === 'object' && opt !== null ? opt : { value: opt, label: String(opt) }
    )
);

const filteredOptions = computed(() => {
    if (!props.searchable) return normalizedOptions.value;
    const q = searchQuery.value.trim().toLowerCase();
    if (!q) return normalizedOptions.value;
    return normalizedOptions.value.filter((o) => o.label.toLowerCase().includes(q));
});

watch(isOpen, (open) => {
    if (open && props.searchable) {
        searchQuery.value = '';
        nextTick(() => {
            searchInputRef.value?.focus();
        });
    } else if (!open) {
        searchQuery.value = '';
    }
});

const selectedLabel = computed(() => {
    const found = normalizedOptions.value.find((o) => o.value === props.modelValue);
    return found ? found.label : props.placeholder;
});

function selectOption(opt) {
    emit('update:modelValue', opt.value);
    isOpen.value = false;
}

function onClickOutside(e) {
    if (containerRef.value && !containerRef.value.contains(e.target)) {
        isOpen.value = false;
    }
}

function onKeydown(e) {
    if (e.key === 'Escape') {
        isOpen.value = false;
    }
}

onMounted(() => {
    document.addEventListener('click', onClickOutside);
    document.addEventListener('keydown', onKeydown);
});

onUnmounted(() => {
    document.removeEventListener('click', onClickOutside);
    document.removeEventListener('keydown', onKeydown);
});
</script>

<template>
    <div ref="containerRef" class="relative w-full">
        <button
            type="button"
            @click="isOpen = !isOpen"
            :aria-expanded="isOpen"
            :class="[
                'w-full py-2.5 bg-transparent border-0 border-b text-sm text-left flex items-center justify-between gap-2 transition focus:outline-none',
                isOpen
                    ? 'border-amberAccent text-pine dark:text-white'
                    : 'border-[#D1D5DB] dark:border-white/20 text-pine dark:text-white hover:border-amberAccent/70'
            ]"
        >
            <span class="truncate">{{ selectedLabel }}</span>
            <svg
                :class="['w-4 h-4 text-muted dark:text-white/60 shrink-0 transition-transform duration-200', isOpen ? 'rotate-180 text-amberAccent' : '']"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
                viewBox="0 0 24 24"
            >
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
            </svg>
        </button>

        <transition
            enter-active-class="transition duration-150 ease-out"
            enter-from-class="opacity-0 translate-y-1 scale-95"
            enter-to-class="opacity-100 translate-y-0 scale-100"
            leave-active-class="transition duration-100 ease-in"
            leave-from-class="opacity-100 translate-y-0 scale-100"
            leave-to-class="opacity-0 translate-y-1 scale-95"
        >
            <div
                v-if="isOpen"
                class="absolute left-0 right-0 mt-1.5 z-50 rounded-xl bg-white dark:bg-forest border border-line dark:border-white/15 shadow-xl overflow-hidden"
            >
                <div v-if="searchable" class="p-2 border-b border-line dark:border-white/10">
                    <input
                        ref="searchInputRef"
                        v-model="searchQuery"
                        type="search"
                        :placeholder="searchPlaceholder"
                        @click.stop
                        class="w-full px-3 py-1.5 rounded-lg bg-soft/60 dark:bg-white/5 border border-line dark:border-white/15 text-xs text-pine dark:text-white focus:outline-none focus:border-amberAccent"
                    />
                </div>
                <div class="py-1.5 max-h-60 overflow-y-auto">
                    <p
                        v-if="filteredOptions.length === 0"
                        class="px-3.5 py-3 text-xs text-center text-muted dark:text-white/60"
                    >
                        Tidak ada hasil yang cocok.
                    </p>
                    <button
                        v-for="opt in filteredOptions"
                        :key="String(opt.value)"
                        type="button"
                        @click="selectOption(opt)"
                        :class="[
                            'w-full px-3.5 py-2 text-sm text-left flex items-center justify-between gap-2 transition',
                            opt.value === modelValue
                                ? 'bg-amberAccent/10 text-amberAccent font-semibold'
                                : 'text-pine dark:text-white/85 hover:bg-soft dark:hover:bg-white/10'
                        ]"
                    >
                        <span class="truncate">{{ opt.label }}</span>
                        <svg
                            v-if="opt.value === modelValue"
                            class="w-4 h-4 text-amberAccent shrink-0"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2.2"
                            viewBox="0 0 24 24"
                        >
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                    </button>
                </div>
            </div>
        </transition>
    </div>
</template>
