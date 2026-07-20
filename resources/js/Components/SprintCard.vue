<template>
    <div class="rounded-xl p-5 transition-all duration-150 group"
         @dragover.prevent="onDragOver"
         @dragleave="onDragLeave"
         @drop.prevent="onDrop"
         :style="(hovered || isDragOver)
             ? 'background:#28282C; border:1px solid rgba(113,112,255,0.4);'
             : 'background:#191A1B; border:1px solid rgba(255,255,255,0.08);'"
         @mouseover="hovered = true" @mouseleave="hovered = false">

        <!-- Header: name + status -->
        <div class="flex items-start justify-between mb-2">
            <Link :href="`/sprints/${sprint.sprint_id}`"
                  class="text-text-primary truncate hover:underline underline-offset-2 decoration-text-muted/30"
                  style="font-size:14px; font-weight:590;">
                {{ sprint.name }}
            </Link>
            <span class="inline-flex items-center px-2 py-0.5 rounded-pill text-xs shrink-0 ml-3"
                  :style="statusStyle">
                {{ statusLabel }}
            </span>
        </div>

        <!-- Date range -->
        <div class="flex items-center gap-2 mb-2">
            <svg class="w-3.5 h-3.5 text-text-muted shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
            </svg>
            <span class="text-text-tertiary" style="font-size:12px;">
                {{ formatDate(sprint.date_start) }} → {{ formatDate(sprint.date_end) }}
            </span>
        </div>

        <!-- Comment preview -->
        <p v-if="sprint.comment" class="text-text-muted mb-3 line-clamp-2" style="font-size:12px; line-height:1.5;">
            {{ sprint.comment }}
        </p>

        <!-- Footer: meta + actions -->
        <div class="flex items-center justify-between pt-3" style="border-top:1px solid rgba(255,255,255,0.05);">
            <span class="text-text-muted" style="font-size:11px; font-weight:510; text-transform:uppercase; letter-spacing:0.05em;">
                {{ daysRemaining }}
            </span>

            <!-- Action buttons — visible on hover -->
            <div class="flex items-center gap-1 opacity-0 group-hover:opacity-100 transition-opacity duration-150">
                <Link :href="`/sprints/${sprint.sprint_id}`"
                      class="px-2 py-1 rounded text-xs transition-colors duration-100 text-text-tertiary hover:text-text-primary"
                      style="font-weight:510; background:rgba(255,255,255,0.04);">
                    Open
                </Link>
                <button v-if="canManage"
                        @click.stop="$emit('edit', sprint)"
                        class="px-2 py-1 rounded text-xs transition-colors duration-100 text-text-tertiary hover:text-text-primary"
                        style="font-weight:510; background:rgba(255,255,255,0.04);">
                    Edit
                </button>
                <button v-if="canManage"
                        @click.stop="$emit('create-task', sprint)"
                        class="px-2 py-1 rounded text-xs transition-colors duration-100"
                        style="font-weight:510; color:#5E6AD2; background:rgba(94,106,210,0.08);">
                    + Task
                </button>
                <button v-if="canManage && sprint.status === 'active'"
                        @click.stop="$emit('close-sprint', sprint)"
                        class="px-2 py-1 rounded text-xs transition-colors duration-100"
                        style="font-weight:510; color:#FF991F; background:rgba(255,153,31,0.08);">
                    Close
                </button>
                <button v-if="canManage"
                        @click.stop="$emit('delete-sprint', sprint)"
                        class="px-2 py-1 rounded text-xs transition-colors duration-100"
                        style="font-weight:510; color:#DE350B; background:rgba(222,53,11,0.08);">
                    Delete
                </button>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, computed } from 'vue';
import { Link } from '@inertiajs/vue3';

const props = defineProps({
    sprint: { type: Object, required: true },
    canManage: { type: Boolean, default: false },
});

const emit = defineEmits(['edit', 'create-task', 'close-sprint', 'delete-sprint', 'drop-task']);

const hovered = ref(false);
const isDragOver = ref(false);
const formatDate = (d) => d ? new Date(d).toLocaleDateString('en-GB', { day: 'numeric', month: 'short' }) : '—';

const onDragOver = (e) => {
    if (props.sprint.status === 'completed' || props.sprint.status === 'cancelled') return;
    isDragOver.value = true;
};

const onDragLeave = () => {
    isDragOver.value = false;
};

const onDrop = (e) => {
    isDragOver.value = false;
    if (props.sprint.status === 'completed' || props.sprint.status === 'cancelled') return;
    
    const taskId = e.dataTransfer.getData('text/plain');
    if (taskId) {
        emit('drop-task', { taskId, sprintId: props.sprint.sprint_id });
    }
};

const statusLabel = computed(() => ({ planned: 'Planned', active: 'Active', completed: 'Completed', cancelled: 'Cancelled' })[props.sprint.status] || props.sprint.status);
const statusStyle = computed(() => ({
    planned:   'font-weight:510; background:rgba(94,106,210,0.12); color:#828FFF; border:1px solid rgba(94,106,210,0.2);',
    active:    'font-weight:510; background:rgba(16,185,129,0.12); color:#10B981; border:1px solid rgba(16,185,129,0.2);',
    completed: 'font-weight:510; background:rgba(255,255,255,0.05); color:#D0D6E0; border:1px solid rgba(255,255,255,0.08);',
    cancelled: 'font-weight:510; background:rgba(222,53,11,0.08); color:#DE350B; border:1px solid rgba(222,53,11,0.2);',
})[props.sprint.status] || '');

const daysRemaining = computed(() => {
    if (props.sprint.status === 'completed') return 'Completed';
    if (props.sprint.status === 'cancelled') return 'Cancelled';
    const diff = Math.ceil((new Date(props.sprint.date_end) - new Date()) / 86400000);
    if (diff < 0) return 'Overdue';
    if (diff === 0) return 'Ends today';
    return `${diff}d left`;
});
</script>
