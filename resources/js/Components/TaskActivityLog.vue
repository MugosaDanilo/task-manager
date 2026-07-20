<template>
    <div class="space-y-1">
        <!-- Loading State -->
        <div v-if="loading" class="flex flex-col items-center justify-center py-12">
            <div class="w-6 h-6 rounded-full border-2 border-t-transparent animate-spin mb-3"
                 style="border-color: rgba(94,106,210,0.3); border-top-color: #5E6AD2;"></div>
            <p class="text-text-muted" style="font-size: 13px;">Loading activity…</p>
        </div>

        <!-- Empty State -->
        <div v-else-if="entries.length === 0" class="flex flex-col items-center justify-center py-12 text-center">
            <div class="w-10 h-10 mb-3 rounded-md flex items-center justify-center"
                 style="background: rgba(255,255,255,0.05);">
                <svg class="w-5 h-5 text-text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                          d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <p class="text-text-secondary" style="font-size: 14px; font-weight: 510;">No activity yet</p>
            <p class="mt-1 text-text-tertiary" style="font-size: 13px;">Changes to this task will appear here.</p>
        </div>

        <!-- Activity List -->
        <div v-else class="relative pl-6">
            <!-- Timeline line -->
            <div class="absolute left-[9px] top-2 bottom-2 w-px" style="background: rgba(255,255,255,0.08);"></div>

            <div v-for="entry in entries" :key="entry.history_id"
                 class="relative pb-5 last:pb-0">
                <!-- Timeline dot -->
                <div class="absolute -left-6 top-1 w-[18px] h-[18px] rounded-full flex items-center justify-center"
                     :style="dotStyle(entry)">
                    <div class="w-2 h-2 rounded-full"
                         :style="`background: ${dotColor(entry)};`"></div>
                </div>

                <div v-if="entry.action_type === 'task_closed'" class="rounded-lg px-4 py-3 transition-colors" style="background: rgba(16,185,129,0.05); border: 1px solid rgba(16,185,129,0.2);">
                    <p class="text-text-primary" style="font-size: 13px; font-weight: 590; margin-bottom: 8px;">
                        Task Completed — Final Efficiency Report
                    </p>
                    <div class="grid grid-cols-2 gap-3 mt-2 mb-2">
                        <div>
                            <span class="text-text-muted uppercase tracking-wider block mb-0.5" style="font-size: 10px;">Estimated Hours</span>
                            <span class="text-text-secondary font-mono" style="font-size: 12px;">{{ parseClosureReport(entry.new_value).estimated_hours }}h</span>
                        </div>
                        <div>
                            <span class="text-text-muted uppercase tracking-wider block mb-0.5" style="font-size: 10px;">Actual Hours</span>
                            <span class="text-text-secondary font-mono" style="font-size: 12px;">{{ parseClosureReport(entry.new_value).actual_hours }}h</span>
                        </div>
                        <div>
                            <span class="text-text-muted uppercase tracking-wider block mb-0.5" style="font-size: 10px;">Efficiency</span>
                            <span class="font-mono" style="font-size: 12px;" :style="getEfficiencyColor(parseClosureReport(entry.new_value).efficiency)">
                                {{ parseClosureReport(entry.new_value).efficiency ? parseClosureReport(entry.new_value).efficiency + '%' : 'N/A' }}
                            </span>
                        </div>
                        <div>
                            <span class="text-text-muted uppercase tracking-wider block mb-0.5" style="font-size: 10px;">Completed On Time</span>
                            <span class="text-text-secondary" style="font-size: 12px;">
                                {{ parseClosureReport(entry.new_value).was_overdue ? '❌ Overdue' : '✅ Yes' }}
                            </span>
                        </div>
                    </div>
                    <p class="mt-2 text-text-muted" style="font-size: 11px;">
                        {{ formatTimestamp(entry.created_at) }}
                    </p>
                </div>

                <div v-else class="rounded-lg px-3 py-2.5 transition-colors"
                     style="background: rgba(255,255,255,0.02); border: 1px solid rgba(255,255,255,0.04);">
                    <p class="text-text-secondary" style="font-size: 13px; line-height: 1.5;">
                        <span class="text-text-primary" style="font-weight: 510;">{{ entry.user?.name || 'System' }}</span>
                        {{ formatDescription(entry) }}
                    </p>
                    <p v-if="entry.comment && showComment(entry)" class="mt-1" 
                       :style="[
                           'font-size: 12px; line-height: 1.4; font-style: italic;',
                           entry.action_type === 'status_changed' && entry.new_value === 'cancelled' ? 'color: #DE350B;' : 'color: #8A8F98;'
                       ]">
                        {{ entry.comment }}
                    </p>
                    <p class="mt-1 text-text-muted" style="font-size: 11px;">
                        {{ formatTimestamp(entry.created_at) }}
                    </p>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, watch, onMounted } from 'vue';

const props = defineProps({
    task: { type: Object, default: null },
});

const loading = ref(false);
const entries = ref([]);

const statusLabels = {
    todo: 'To Do',
    in_progress: 'In Progress',
    review: 'Review',
    done: 'Done',
    due: 'Due',
};

const priorityLabels = {
    low: 'Low',
    medium: 'Medium',
    high: 'High',
    critical: 'Critical',
};

const fetchActivity = async () => {
    if (!props.task?.task_id) return;

    loading.value = true;
    entries.value = [];

    try {
        const response = await fetch(`/tasks/${props.task.task_id}/activity`, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });

        if (response.ok) {
            entries.value = await response.json();
        }
    } catch (err) {
        console.error('Failed to load activity log:', err);
    } finally {
        loading.value = false;
    }
};

const formatDescription = (entry) => {
    switch (entry.action_type) {
        case 'task_created':
            return 'created this task';

        case 'status_changed':
            return `changed status from ${statusLabels[entry.old_value] || entry.old_value} to ${statusLabels[entry.new_value] || entry.new_value}`;

        case 'priority_changed':
            return `changed priority from ${priorityLabels[entry.old_value] || entry.old_value} to ${priorityLabels[entry.new_value] || entry.new_value}`;

        case 'story_points_changed': {
            const oldPts = entry.old_value ?? '—';
            const newPts = entry.new_value ?? '—';
            return `changed story points from ${oldPts} to ${newPts}`;
        }

        case 'name_changed':
            return `renamed task from "${entry.old_value}" to "${entry.new_value}"`;

        case 'description_changed':
            return 'updated the description';

        case 'deadline_changed': {
            const oldD = entry.old_value ? formatDateShort(entry.old_value) : 'none';
            const newD = entry.new_value ? formatDateShort(entry.new_value) : 'none';
            return `changed deadline from ${oldD} to ${newD}`;
        }

        case 'sprint_changed':
            return `moved task from ${entry.old_value || 'Backlog'} to ${entry.new_value || 'Backlog'}`;

        case 'user_assigned':
            return `assigned ${entry.new_value}`;

        case 'user_unassigned':
            return `unassigned ${entry.old_value}`;

        case 'due_marked':
            return 'marked this task as Due because the deadline was missed';

        case 'deadline_extended': {
            const oldDe = entry.old_value ? formatDateShort(entry.old_value) : 'none';
            const newDe = entry.new_value ? formatDateShort(entry.new_value) : 'none';
            return `extended the deadline from ${oldDe} to ${newDe}`;
        }

        case 'due_cleared':
            return 'cleared the Due status after extending the deadline';

        default:
            return entry.comment || `performed ${entry.action_type.replace(/_/g, ' ')}`;
    }
};

const formatTimestamp = (ts) => {
    if (!ts) return '';
    const date = new Date(ts);
    const now = new Date();
    const diffMs = now - date;
    const diffMin = Math.floor(diffMs / 60000);
    const diffHour = Math.floor(diffMs / 3600000);
    const diffDay = Math.floor(diffMs / 86400000);

    if (diffMin < 1) return 'Just now';
    if (diffMin < 60) return `${diffMin}m ago`;
    if (diffHour < 24) return `${diffHour}h ago`;
    if (diffDay < 7) return `${diffDay}d ago`;

    return date.toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' })
        + ' at '
        + date.toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit' });
};

const formatDateShort = (d) => {
    if (!d) return '—';
    return new Date(d).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' });
};

const dotColor = (entry) => {
    if (entry.action_type === 'status_changed' && entry.new_value === 'cancelled') return '#DE350B';

    const colors = {
        task_created:        '#10B981',
        task_closed:         '#10B981',
        status_changed:      '#5E6AD2',
        priority_changed:    '#FF991F',
        story_points_changed:'#828FFF',
        name_changed:        '#D0D6E0',
        description_changed: '#D0D6E0',
        deadline_changed:    '#FF991F',
        sprint_changed:      '#5E6AD2',
        user_assigned:       '#10B981',
        user_unassigned:     '#DE350B',
        due_marked:          '#DE350B',
        deadline_extended:   '#FF991F',
        due_cleared:         '#10B981',
    };
    return colors[entry.action_type] || '#8A8F98';
};

const parseClosureReport = (val) => {
    try { return JSON.parse(val); } catch(e) { return {}; }
};

const getEfficiencyColor = (eff) => {
    if (!eff) return 'color: #6B6F76;';
    if (eff >= 100) return 'color: #34D399;';
    if (eff >= 80) return 'color: #FFB84D;';
    return 'color: #FF6B4A;';
};

const showComment = (entry) => {
    if (entry.action_type === 'status_changed' && entry.new_value === 'cancelled') return true;
    
    // Show comment for deadline extensions and due events (reason)
    const typesWithComment = ['deadline_extended', 'due_marked', 'due_cleared'];
    return typesWithComment.includes(entry.action_type);
};

const dotStyle = (entry) => {
    const color = dotColor(entry);
    return `background: ${color}15; border: 1px solid ${color}30;`;
};

onMounted(() => {
    if (props.task) fetchActivity();
});

watch(() => props.task?.task_id, (newId) => {
    if (newId) fetchActivity();
});
</script>
