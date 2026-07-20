<template>
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-4">
                    <Link href="/statistics" class="flex items-center justify-center w-8 h-8 rounded-lg hover:bg-white/[0.05] transition-colors text-text-muted hover:text-text-primary">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                    </Link>
                    <div>
                        <h1 class="text-text-primary" style="font-size:24px; font-weight:400;">Project Statistics: {{ project.name }}</h1>
                        <p class="mt-0.5 text-text-tertiary" style="font-size:13px;">
                            Detailed performance metrics and team overview
                        </p>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <Link :href="`/projects/${project.id}`" class="btn-primary">
                        Go to Project Board
                    </Link>
                </div>
            </div>
        </template>

        <div class="py-8">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
                <!-- Summary Cards -->
                <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 gap-4">
                    <div class="stat-card">
                        <p class="stat-label">Total Tracked Hours</p>
                        <p class="stat-value text-accent-blue">{{ stats.total_tracked_hours }}h</p>
                        <p class="stat-sub">Across all tasks</p>
                    </div>
                    <div class="stat-card">
                        <p class="stat-label">Completion Rate</p>
                        <p class="stat-value text-accent-green">{{ stats.completion_rate }}%</p>
                        <p class="stat-sub">Based on task count</p>
                    </div>
                    <div class="stat-card">
                        <p class="stat-label">Total Tasks</p>
                        <p class="stat-value">{{ stats.total_tasks }}</p>
                        <p class="stat-sub">{{ stats.done_tasks }} done</p>
                    </div>
                    <div class="stat-card">
                        <p class="stat-label">Story Points</p>
                        <p class="stat-value">{{ stats.story_points }}</p>
                        <p class="stat-sub">Total effort estimated</p>
                    </div>
                    <div class="stat-card">
                        <p class="stat-label text-accent-red">Overdue Tasks</p>
                        <p class="stat-value text-accent-red">{{ stats.overdue_tasks }}</p>
                        <p class="stat-sub">Past deadline, not done</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 xl:grid-cols-2 gap-8">
                    <!-- Task Status Overview -->
                    <div class="panel h-full">
                        <div class="flex items-center justify-between mb-5">
                            <div><h2 class="section-title">Task status overview</h2><p class="section-sub">Distribution of tasks across workflow stages</p></div>
                            <span class="text-text-muted font-mono" style="font-size:12px;">{{ stats.total_tasks }} total</span>
                        </div>
                        <div class="space-y-4">
                            <div v-for="item in taskStatusCards" :key="item.key">
                                <div class="flex items-center justify-between mb-1.5">
                                    <div class="flex items-center gap-2"><div class="w-2 h-2 rounded-full" :style="`background:${item.color};`"></div><span class="text-text-secondary" style="font-size:13px; font-weight:510;">{{ item.label }}</span></div>
                                    <span class="text-text-primary font-mono" style="font-size:13px;">{{ item.value }}</span>
                                </div>
                                <div class="h-2 w-full rounded-full overflow-hidden" style="background:rgba(255,255,255,0.06);"><div class="h-full rounded-full transition-all duration-500" :style="`width:${getPercentage(item.value, stats.total_tasks)}%; background:${item.color};`"></div></div>
                            </div>
                        </div>
                    </div>

                    <!-- Team Leaderboard -->
                    <div class="panel h-full flex flex-col">
                        <div class="flex items-center justify-between mb-5">
                            <div><h2 class="section-title">Team Performance</h2><p class="section-sub">Member contributions on this project</p></div>
                            <div>
                                <select v-model="userSortBy" class="form-input-dark" style="min-width:160px; padding-top:6px; padding-bottom:6px; font-size:12px;">
                                    <option value="most_completed">Most completed</option>
                                    <option value="most_hours">Most hours logged</option>
                                    <option value="most_uncompleted">Most uncompleted</option>
                                </select>
                            </div>
                        </div>
                        
                        <div v-if="!userStats || userStats.length === 0" class="flex-1 flex items-center justify-center py-8 text-center rounded-lg" style="border:1px dashed rgba(255,255,255,0.06);">
                            <p class="text-text-muted" style="font-size:13px;">No team members found.</p>
                        </div>
                        <div v-else class="flex-1 overflow-hidden flex flex-col">
                            <div class="grid gap-4 px-4 py-2 mb-2" style="grid-template-columns: 2fr 1fr 1fr 1fr 1fr 1fr;">
                                <span class="tbl-header">Team Member</span>
                                <span class="tbl-header text-right">Completed</span>
                                <span class="tbl-header text-right">Uncompleted</span>
                                <span class="tbl-header text-right">Est. (h)</span>
                                <span class="tbl-header text-right">Act. (h)</span>
                                <span class="tbl-header text-right">Efficiency</span>
                            </div>
                            <div class="space-y-2 overflow-y-auto flex-1 pr-2">
                                <div v-for="u in sortedUsers" :key="u.id" class="grid gap-4 items-center rounded-lg px-4 py-3 transition-colors hover:bg-white/[0.02]" style="grid-template-columns: 2fr 1fr 1fr 1fr 1fr 1fr; background:#0F1011; border:1px solid rgba(255,255,255,0.05);">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <div class="w-7 h-7 rounded-full flex items-center justify-center flex-shrink-0" style="background:rgba(255,255,255,0.1); color:#D0D6E0; font-size:11px; font-weight:600;">
                                            {{ u.name.charAt(0) }}
                                        </div>
                                        <span class="text-text-primary truncate" style="font-size:13px; font-weight:510;">{{ u.name }}</span>
                                    </div>
                                    <span class="text-text-primary font-mono text-right" style="font-size:14px;">{{ u.completed_tasks }}</span>
                                    <span class="text-text-primary font-mono text-right" style="font-size:14px;">{{ u.uncompleted_tasks }}</span>
                                    <span class="text-text-primary font-mono text-right" style="font-size:14px;">{{ u.estimated_hours }}h</span>
                                    <span class="text-text-primary font-mono text-right" style="font-size:14px;">{{ u.actual_hours }}h</span>
                                    <div class="text-right">
                                        <span v-if="u.efficiency" class="font-mono px-2 py-0.5 rounded-full" :style="getEfficiencyBadgeStyle(u.efficiency)" style="font-size:12px;">
                                            {{ u.efficiency }}%
                                        </span>
                                        <span v-else class="text-text-muted" style="font-size:12px;">—</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Project Task Report -->
                <div class="panel">
                    <div class="mb-5">
                        <h2 class="section-title">Project Task Report</h2>
                        <p class="section-sub">Filter tasks by sprint, status, and assignee</p>
                    </div>

                    <!-- Filters -->
                    <div class="flex flex-wrap items-end gap-4 mb-5 pb-5" style="border-bottom:1px solid rgba(255,255,255,0.05);">
                        <div>
                            <label class="filter-label">Sprint</label>
                            <select v-model="filterSprint" class="form-input-dark" style="min-width:150px;">
                                <option value="">All sprints</option>
                                <option v-for="s in sprints" :key="s.id" :value="s.sprint_id">{{ s.name }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="filter-label">Status</label>
                            <select v-model="filterStatus" class="form-input-dark" style="min-width:150px;">
                                <option value="">All statuses</option>
                                <option value="todo">To Do</option>
                                <option value="in_progress">In Progress</option>
                                <option value="review">Review</option>
                                <option value="done">Done</option>
                            </select>
                        </div>
                        <div>
                            <label class="filter-label">Assignee</label>
                            <select v-model="filterMember" class="form-input-dark" style="min-width:180px;">
                                <option value="">All members</option>
                                <option v-for="u in userStats" :key="u.id" :value="u.id">{{ u.name }}</option>
                            </select>
                        </div>
                        <button @click="clearFilters" class="btn-secondary" style="height:38px;">Clear</button>
                    </div>

                    <!-- Results summary -->
                    <div class="flex items-center justify-between mb-4">
                        <span class="text-text-tertiary" style="font-size:13px;">
                            Showing <strong class="text-text-primary">{{ filteredTasks.length }}</strong> task{{ filteredTasks.length !== 1 ? 's' : '' }}
                        </span>
                        <div class="flex items-center gap-4">
                            <span class="text-text-muted font-mono" style="font-size:12px;">{{ filteredStoryPoints }} SP</span>
                            <span class="text-text-muted font-mono" style="font-size:12px;">{{ filteredHours }}h tracked</span>
                        </div>
                    </div>

                    <!-- Empty state -->
                    <div v-if="filteredTasks.length === 0" class="flex items-center justify-center py-12 text-center rounded-lg" style="border:1px dashed rgba(255,255,255,0.06);">
                        <p class="text-text-muted" style="font-size:13px;">No tasks match the selected filters.</p>
                    </div>

                    <!-- Tasks table -->
                    <div v-else>
                        <div class="report-grid px-4 py-2 mb-2">
                            <span class="tbl-header">Task</span>
                            <span class="tbl-header">Status</span>
                            <span class="tbl-header">Sprint</span>
                            <span class="tbl-header">Priority</span>
                            <span class="tbl-header text-right">Hours</span>
                            <span class="tbl-header">Assignees</span>
                        </div>
                        <div class="space-y-2" style="max-height:400px; overflow-y:auto;">
                            <div v-for="t in filteredTasks" :key="t.task_id" class="report-grid items-center rounded-lg px-4 py-3 hover:bg-white/[0.02] transition-colors" style="background:#0F1011; border:1px solid rgba(255,255,255,0.05);">
                                <span class="text-text-primary truncate" style="font-size:13px; font-weight:510;">{{ t.name }}</span>
                                <span class="text-xs font-mono px-2 py-0.5 rounded-full inline-block w-fit" :style="statusStyle(t.status)">{{ statusLabel(t.status) }}</span>
                                <span class="text-text-tertiary truncate" style="font-size:12px;">{{ getSprintName(t.sprint_id) }}</span>
                                <span class="text-xs font-mono px-2 py-0.5 rounded-full inline-block w-fit" :style="priorityStyle(t.priority)">{{ t.priority }}</span>
                                <span class="text-text-primary font-mono text-right" style="font-size:13px;">{{ t.tracked_hours }}h</span>
                                <div class="flex flex-wrap gap-1">
                                    <span v-for="a in t.assignees" :key="a.id" class="text-xs px-2 py-0.5 rounded-full" style="background:rgba(94,106,210,0.15); color:#8B93DB;">{{ a.name }}</span>
                                    <span v-if="!t.assignees.length" class="text-text-muted" style="font-size:12px;">—</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
import { ref, computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({
    project: { type: Object, required: true },
    stats: { type: Object, required: true },
    userStats: { type: Array, default: () => [] },
    sprints: { type: Array, default: () => [] },
    tasks: { type: Array, default: () => [] },
});

const userSortBy = ref('most_completed');

const sortedUsers = computed(() => {
    let users = [...props.userStats];
    if (userSortBy.value === 'most_completed') {
        users.sort((a, b) => b.completed_tasks - a.completed_tasks);
    } else if (userSortBy.value === 'most_hours') {
        users.sort((a, b) => b.tracked_hours - a.tracked_hours);
    } else if (userSortBy.value === 'most_uncompleted') {
        users.sort((a, b) => b.uncompleted_tasks - a.uncompleted_tasks);
    }
    return users;
});

const filterSprint = ref('');
const filterStatus = ref('');
const filterMember = ref('');

const clearFilters = () => { filterSprint.value = ''; filterStatus.value = ''; filterMember.value = ''; };

const filteredTasks = computed(() => {
    let list = props.tasks || [];
    if (filterSprint.value) {
        list = list.filter(t => t.sprint_id === filterSprint.value);
    }
    if (filterStatus.value) {
        list = list.filter(t => t.status === filterStatus.value);
    }
    if (filterMember.value) {
        list = list.filter(t => t.assignees.some(a => a.id === Number(filterMember.value)));
    }
    return list;
});

const filteredStoryPoints = computed(() => filteredTasks.value.reduce((s, t) => s + (t.story_points || 0), 0));
const filteredHours = computed(() => filteredTasks.value.reduce((s, t) => s + (t.tracked_hours || 0), 0).toFixed(1));

const getPercentage = (value, total) => (!total || total === 0) ? 0 : Math.round((value / total) * 100);
const getSprintName = (id) => {
    const s = props.sprints.find(sp => sp.sprint_id === id);
    return s ? s.name : '—';
};

const statusLabel = (s) => ({ todo: 'To Do', in_progress: 'In Progress', review: 'Review', done: 'Done' }[s] || s);
const statusStyle = (s) => {
    const map = { todo: 'background:rgba(138,143,152,0.15); color:#A0A4AB;', in_progress: 'background:rgba(94,106,210,0.15); color:#8B93DB;', review: 'background:rgba(255,153,31,0.15); color:#FFB84D;', done: 'background:rgba(16,185,129,0.15); color:#34D399;' };
    return map[s] || map.todo;
};
const priorityStyle = (p) => {
    const map = { critical: 'background:rgba(222,53,11,0.15); color:#FF6B4A;', high: 'background:rgba(255,153,31,0.15); color:#FFB84D;', medium: 'background:rgba(94,106,210,0.15); color:#8B93DB;', low: 'background:rgba(138,143,152,0.15); color:#A0A4AB;' };
    return map[p] || map.low;
};

const taskStatusCards = computed(() => [
    { key: 'todo', label: 'To Do', value: props.stats.todo_tasks, color: '#8A8F98' },
    { key: 'in_progress', label: 'In Progress', value: props.stats.in_progress_tasks, color: '#5E6AD2' },
    { key: 'review', label: 'Review', value: props.stats.review_tasks, color: '#FF991F' },
    { key: 'done', label: 'Done', value: props.stats.done_tasks, color: '#10B981' },
]);

const getEfficiencyBadgeStyle = (eff) => {
    if (eff >= 100) return 'background:rgba(16,185,129,0.15); color:#34D399;'; // Green
    if (eff >= 80) return 'background:rgba(255,153,31,0.15); color:#FFB84D;'; // Yellow
    return 'background:rgba(222,53,11,0.15); color:#FF6B4A;'; // Red
};
</script>

<style scoped>
.stat-card { border-radius: 12px; padding: 20px; background: #191A1B; border: 1px solid rgba(255,255,255,0.08); }
.stat-label { font-size: 11px; font-weight: 510; text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 4px; color: var(--text-muted, #6B6F76); }
.stat-value { font-size: 26px; font-weight: 400; font-family: ui-monospace, monospace; color: var(--text-primary, #D0D6E0); }
.stat-sub { margin-top: 8px; font-size: 12px; color: var(--text-tertiary, #8A8F98); }

.panel { border-radius: 12px; padding: 20px; background: #191A1B; border: 1px solid rgba(255,255,255,0.08); }
.section-title { font-size: 16px; font-weight: 590; color: var(--text-primary, #D0D6E0); }
.section-sub { margin-top: 2px; font-size: 13px; color: var(--text-tertiary, #8A8F98); }

.tbl-header { font-size: 11px; font-weight: 510; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-muted, #6B6F76); }
.filter-label { display: block; margin-bottom: 6px; font-size: 11px; font-weight: 510; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-muted, #6B6F76); }
.report-grid { display: grid; gap: 16px; grid-template-columns: 2fr 0.8fr 1fr 0.7fr 0.6fr 1.2fr; }

.text-accent-blue { color: #8B93DB; }
.text-accent-green { color: #34D399; }
.text-accent-red { color: #FF6B4A; }
</style>
