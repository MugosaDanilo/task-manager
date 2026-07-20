<template>
    <Teleport to="body">
        <Transition leave-active-class="duration-200">
            <div v-show="show" class="fixed inset-0 overflow-y-auto z-50 flex items-start justify-center px-4 py-4 sm:py-8">
                <!-- Backdrop -->
                <Transition
                    enter-active-class="ease-out duration-200"
                    enter-from-class="opacity-0"
                    enter-to-class="opacity-100"
                    leave-active-class="ease-in duration-150"
                    leave-from-class="opacity-100"
                    leave-to-class="opacity-0"
                >
                    <div v-show="show" class="fixed inset-0" style="background:rgba(0,0,0,0.65);" @click="close" />
                </Transition>

                <!-- Panel -->
                <Transition
                    enter-active-class="ease-out duration-200"
                    enter-from-class="opacity-0 scale-95"
                    enter-to-class="opacity-100 scale-100"
                    leave-active-class="ease-in duration-150"
                    leave-from-class="opacity-100 scale-100"
                    leave-to-class="opacity-0 scale-95"
                >
                    <div v-show="show"
                         class="relative w-full rounded-xl overflow-y-auto overscroll-contain max-h-[calc(100vh-2rem)] sm:max-h-[calc(100vh-4rem)]"
                         :class="maxWidthClass"
                         style="background:#191A1B; border:1px solid rgba(255,255,255,0.1);">
                        <slot v-if="show" />
                    </div>
                </Transition>
            </div>
        </Transition>
    </Teleport>
</template>

<script setup>
import { computed, onMounted, onUnmounted, watch } from 'vue';

const props = defineProps({
    show:      { type: Boolean, default: false },
    maxWidth:  { type: String, default: 'lg' },
    closeable: { type: Boolean, default: true },
});
const emit = defineEmits(['close']);

const close = () => { if (props.closeable) emit('close'); };

const maxWidthClass = computed(() => ({
    sm:  'max-w-sm',
    md:  'max-w-md',
    lg:  'max-w-lg',
    xl:  'max-w-xl',
    '2xl': 'max-w-2xl',
})[props.maxWidth]);

const closeOnEscape = (e) => { if (e.key === 'Escape' && props.show) close(); };
onMounted(()  => document.addEventListener('keydown', closeOnEscape));
onUnmounted(() => {
    document.removeEventListener('keydown', closeOnEscape);
    document.body.style.overflow = '';
});
watch(() => props.show, (val) => { document.body.style.overflow = val ? 'hidden' : ''; });
</script>
