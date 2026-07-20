<template>
    <div class="space-y-4">
        <!-- Summary Bar -->
        <div v-if="actualEntries.length > 0"
             class="flex items-center justify-between rounded-lg px-4 py-3"
             style="background: rgba(94,106,210,0.08); border: 1px solid rgba(94,106,210,0.15);">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded-md flex items-center justify-center"
                     style="background: rgba(94,106,210,0.15);">
                    <svg class="w-4 h-4" style="color: #828FFF;" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                              d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <div>
                    <p class="text-text-primary" style="font-size: 14px; font-weight: 510;">
                        {{ formatHours(totalActualHours) }} logged
                    </p>
                    <p v-if="estimateHours !== null" class="text-text-tertiary" style="font-size: 12px;">
                        {{ formatHours(estimateHours) }} estimated
                    </p>
                </div>
            </div>
            <span class="px-2 py-0.5 rounded-pill text-text-tertiary font-mono"
                  style="font-size: 11px; background: rgba(255,255,255,0.05);">
                {{ actualEntries.length }} {{ actualEntries.length === 1 ? 'entry' : 'entries' }}
            </span>
        </div>

        <!-- Empty State -->
        <div v-if="allEntries.length === 0" class="flex flex-col items-center justify-center py-12 text-center">
            <div class="w-10 h-10 mb-3 rounded-md flex items-center justify-center"
                 style="background: rgba(255,255,255,0.05);">
                <svg class="w-5 h-5 text-text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                          d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <p class="text-text-secondary" style="font-size: 14px; font-weight: 510;">No time logged yet</p>
            <p class="mt-1 text-text-tertiary" style="font-size: 13px;">Use the "Log time" action to start tracking.</p>
        </div>

        <!-- Entries List -->
        <div v-else class="space-y-2">
            <div v-for="entry in allEntries" :key="entry.id"
                 class="flex items-start gap-3 rounded-lg px-3 py-2.5 transition-colors"
                 :style="entry.type === 'estimate'
                     ? 'background: rgba(255,255,255,0.02); border: 1px dashed rgba(255,255,255,0.06);'
                     : 'background: rgba(255,255,255,0.02); border: 1px solid rgba(255,255,255,0.04);'">

                <!-- Avatar -->
                <div class="w-8 h-8 rounded-full flex items-center justify-center text-white shrink-0 mt-0.5"
                     :style="`background: ${entry.type === 'estimate' ? '#FF991F' : '#5E6AD2'}; font-size: 11px; font-weight: 590;`">
                    {{ userInitials(entry.user?.name) }}
                </div>

                <!-- Content -->
                <div class="flex-1 min-w-0">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-text-secondary" style="font-size: 13px; line-height: 1.5;">
                            <span class="text-text-primary" style="font-weight: 510;">{{ entry.user?.name || 'Unknown' }}</span>
                            {{ entry.type === 'estimate' ? 'estimated' : 'logged' }}
                            <span class="text-text-primary font-mono" style="font-weight: 510;">{{ formatHours(entry.hours) }}</span>
                        </p>
                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-xs shrink-0"
                              :style="entry.type === 'estimate'
                                  ? 'font-weight: 510; background: rgba(255,153,31,0.1); color: #FF991F; border: 1px solid rgba(255,153,31,0.2);'
                                  : 'font-weight: 510; background: rgba(94,106,210,0.1); color: #828FFF; border: 1px solid rgba(94,106,210,0.2);'">
                            {{ entry.type === 'estimate' ? 'Estimate' : 'Actual' }}
                        </span>
                    </div>
                    <p v-if="entry.comment" class="mt-0.5 text-text-muted" style="font-size: 12px; line-height: 1.4;">
                        {{ entry.comment }}
                    </p>
                    <p class="mt-0.5 text-text-muted" style="font-size: 11px;">
                        {{ formatTimestamp(entry.created_at) }}
                    </p>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
    task: { type: Object, default: null },
});

const allEntries = computed(() => {
    if (!props.task?.time_tracking) return [];
    return [...props.task.time_tracking].sort((a, b) => {
        return new Date(b.created_at) - new Date(a.created_at);
    });
});

const actualEntries = computed(() => allEntries.value.filter(e => e.type === 'actual'));

const totalActualHours = computed(() =>
    actualEntries.value.reduce((sum, e) => sum + (e.hours || 0), 0)
);

const estimateHours = computed(() => {
    const estimates = allEntries.value.filter(e => e.type === 'estimate');
    if (estimates.length === 0) return null;
    // Latest estimate is the most relevant
    return estimates[0].hours;
});

const formatHours = (hours) => {
    if (hours === null || hours === undefined) return '0h';
    const h = parseFloat(hours);
    if (h === 1) return '1 hour';
    return `${h} hours`;
};

const userInitials = (name = '') =>
    name
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part.charAt(0))
        .join('')
        .toUpperCase();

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
</script>
