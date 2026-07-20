<template>
    <div :draggable="!isOverdue"
         @dragstart="onDragStart"
         @dragend="onDragEnd"
         class="rounded-xl p-4 transition-all duration-150 select-none group"
         :class="{ 'opacity-40 scale-95': isDragging }"
         :style="hovered
             ? (isOverdue ? 'background:#28282C; border:1px solid #DE350B; box-shadow:0 0 0 1px rgba(222,53,11,0.2); cursor:not-allowed;' : 'background:#28282C; border:1px solid rgba(255,255,255,0.12); cursor:grab;')
             : (isOverdue ? 'background:#191A1B; border:1px solid #DE350B; cursor:not-allowed;' : 'background:#191A1B; border:1px solid rgba(255,255,255,0.08); cursor:grab;')"
         @mouseover="hovered = true" @mouseleave="hovered = false">

        <!-- Header: name + priority -->
        <div class="flex items-start justify-between mb-2">
            <button @click="$emit('view', task)"
                    class="text-left text-text-primary truncate hover:underline underline-offset-2 decoration-text-muted/30"
                    style="font-size:13px; font-weight:510;">
                {{ task.name }}
            </button>
            <span class="inline-flex items-center px-1.5 py-0.5 rounded-pill text-xs shrink-0 ml-2"
                  :style="priorityStyle">
                {{ task.priority }}
            </span>
        </div>

        <!-- Description -->
        <p v-if="task.description" class="text-text-tertiary mb-3 line-clamp-2" style="font-size:12px; line-height:1.4;">
            {{ task.description }}
        </p>

        <!-- Time tracking summary -->
        <div v-if="task.estimated_time || totalSpent > 0" class="mb-3 px-3 py-2.5 rounded-lg space-y-1"
             style="background:rgba(255,255,255,0.03); border:1px solid rgba(255,255,255,0.05);">
            <div class="flex items-center justify-between">
                <span class="text-text-muted" style="font-size:10px; font-weight:510; text-transform:uppercase; letter-spacing:0.05em;">Estimate</span>
                <span class="text-text-secondary font-mono" style="font-size:11px;">{{ task.estimated_time ? formatHours(task.estimated_time) + 'h' : '—' }}</span>
            </div>
            <div class="flex items-center justify-between">
                <span class="text-text-muted" style="font-size:10px; font-weight:510; text-transform:uppercase; letter-spacing:0.05em;">Spent</span>
                <span class="text-text-secondary font-mono" style="font-size:11px;">{{ formatHours(totalSpent) }}h</span>
            </div>
            <div v-if="task.estimated_time" class="flex items-center justify-between pt-1" style="border-top:1px solid rgba(255,255,255,0.04);">
                <span class="text-text-muted" style="font-size:10px; font-weight:510; text-transform:uppercase; letter-spacing:0.05em;">
                    {{ isOverBudget ? 'Over' : 'Remaining' }}
                </span>
                <span class="font-mono" :style="isOverBudget ? 'font-size:11px; color:#DE350B;' : 'font-size:11px; color:#10B981;'">
                    {{ formatHours(Math.abs(timeDifference)) }}h
                </span>
            </div>
        </div>

        <!-- Meta row -->
        <div class="flex items-center justify-between pt-2" style="border-top:1px solid rgba(255,255,255,0.04);">
            <div class="flex items-center gap-2">
                <span v-if="task.story_points" class="inline-flex items-center px-1.5 py-0.5 rounded text-text-tertiary font-mono"
                      style="font-size:10px; background:rgba(255,255,255,0.05);">
                    {{ task.story_points }} SP
                </span>
                <span v-if="task.task_type" class="inline-flex items-center px-1.5 py-0.5 rounded-pill text-xs"
                      :style="taskTypeStyle">
                    {{ task.task_type }}
                </span>
                <span v-if="task.pb_id" class="text-text-muted font-mono" style="font-size:10px;">
                    PB-{{ task.pb_id }}
                </span>
            </div>
            <span v-if="task.deadline" :class="isOverdue ? 'text-red-500 font-medium flex items-center gap-1' : 'text-text-muted'" :style="isOverdue ? 'font-size:10px; color:#DE350B;' : 'font-size:10px;'">
                <span v-if="isOverdue" class="shrink-0" title="Overdue">🚩</span>
                {{ formatDate(task.deadline) }}
            </span>
        </div>

        <!-- Action buttons — visible on hover -->
        <div class="flex items-center gap-1 mt-3 pt-2 opacity-0 group-hover:opacity-100 transition-opacity duration-150"
             style="border-top:1px solid rgba(255,255,255,0.04);">
            <button @click.stop="$emit('view', task)"
                    class="px-2 py-1 rounded text-xs text-text-tertiary hover:text-text-primary transition-colors"
                    style="font-weight:510; background:rgba(255,255,255,0.04);">
                View
            </button>
            <button @click.stop="$emit('edit', task)"
                    class="px-2 py-1 rounded text-xs text-text-tertiary hover:text-text-primary transition-colors"
                    style="font-weight:510; background:rgba(255,255,255,0.04);">
                Edit
            </button>
            <button @click.stop="$emit('log-time', task)"
                    class="px-2 py-1 rounded text-xs transition-colors"
                    style="font-weight:510; color:#5E6AD2; background:rgba(94,106,210,0.08);">
                Log time
            </button>
            <button v-if="canDelete" @click.stop="$emit('remove', task)"
                    class="px-2 py-1 rounded text-xs transition-colors"
                    style="font-weight:510; color:#DE350B; background:rgba(222,53,11,0.06);">
                Remove
            </button>
        </div>
    </div>
</template>

<script setup>
import { ref, computed, inject } from 'vue';

const props = defineProps({
    task: { type: Object, required: true },
    canDelete: { type: Boolean, default: false },
});
defineEmits(['view', 'edit', 'remove', 'log-time']);

const hovered = ref(false);
const isDragging = ref(false);
const formatDate = (d) => d ? new Date(d).toLocaleDateString('en-GB', { day: 'numeric', month: 'short' }) : '';
const formatHours = (h) => {
    if (h == null) return '0';
    const n = parseFloat(h);
    return Number.isInteger(n) ? String(n) : n.toFixed(1);
};

// Time tracking computations
const timeEntries = computed(() => props.task.time_tracking || []);
const totalSpent = computed(() =>
    timeEntries.value
        .filter(e => e.type === 'actual')
        .reduce((sum, e) => sum + parseFloat(e.hours || 0), 0)
);
const timeDifference = computed(() => (props.task.estimated_time || 0) - totalSpent.value);
const isOverBudget = computed(() => timeDifference.value < 0);

const isOverdue = computed(() => {
    return !!props.task.is_due;
});

// Inject the parent board's drag handler
const setDraggingTask = inject('setDraggingTask', null);

const onDragStart = (e) => {
    isDragging.value = true;
    e.dataTransfer.effectAllowed = 'move';
    e.dataTransfer.setData('text/plain', String(props.task.task_id));
    // Notify parent board which task is being dragged
    if (setDraggingTask) setDraggingTask(props.task.task_id);
};
const onDragEnd = () => {
    isDragging.value = false;
    if (setDraggingTask) setDraggingTask(null);
};

const priorityStyle = computed(() => ({
    critical: 'font-weight:510; background:rgba(222,53,11,0.12); color:#DE350B; border:1px solid rgba(222,53,11,0.2);',
    high:     'font-weight:510; background:rgba(255,153,31,0.12); color:#FF991F; border:1px solid rgba(255,153,31,0.2);',
    medium:   'font-weight:510; background:rgba(94,106,210,0.12); color:#828FFF; border:1px solid rgba(94,106,210,0.2);',
    low:      'font-weight:510; background:rgba(255,255,255,0.05); color:#D0D6E0; border:1px solid rgba(255,255,255,0.08);',
})[props.task.priority] || '');

const taskTypeStyle = computed(() => ({
    'Feature':          'font-weight:510; background:rgba(16,185,129,0.12); color:#10B981; border:1px solid rgba(16,185,129,0.2);',
    'Bug':              'font-weight:510; background:rgba(222,53,11,0.12); color:#DE350B; border:1px solid rgba(222,53,11,0.2);',
    'Technical Debt':   'font-weight:510; background:rgba(255,153,31,0.12); color:#FF991F; border:1px solid rgba(255,153,31,0.2);',
})[props.task.task_type] || '');
</script>
