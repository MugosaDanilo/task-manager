<template>
    <AuthenticatedLayout>
        <template #header>
            <div>
                <h1 class="text-text-primary" style="font-size:24px; font-weight:400;">{{ isAdmin ? 'Dashboard' : 'My Statistics' }}</h1>
                <p class="mt-0.5 text-text-tertiary" style="font-size:13px;">
                    {{ isAdmin
                        ? 'Project and team performance overview'
                        : 'Your personal performance across assigned projects' }}
                </p>
            </div>
        </template>

        <div class="py-8">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
                <!-- ========== ADMIN VIEW ========== -->
                <template v-if="isAdmin">
                <!-- Summary Cards -->
                <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                    <div class="stat-card"><p class="stat-label">Total projects</p><p class="stat-value">{{ stats.total_projects }}</p><p class="stat-sub">{{ stats.active_projects }} active · {{ stats.completed_projects }} completed</p></div>
                    <div class="stat-card"><p class="stat-label">Total sprints</p><p class="stat-value">{{ stats.total_sprints }}</p><p class="stat-sub">Across visible projects</p></div>
                    <div class="stat-card"><p class="stat-label">Total tasks</p><p class="stat-value">{{ stats.total_tasks }}</p><p class="stat-sub">{{ stats.story_points }} story points total</p></div>
                    <div class="stat-card"><p class="stat-label">Completion rate</p><p class="stat-value">{{ stats.completion_rate }}%</p><p class="stat-sub">Based on completed tasks</p></div>
                </div>

                <!-- Recent Projects -->
                <div class="panel">
                    <div class="mb-5"><h2 class="section-title">Recent projects</h2><p class="section-sub">Latest visible projects in the system</p></div>
                    <div v-if="!recentProjects || recentProjects.length === 0" class="flex items-center justify-center py-12 text-center rounded-lg" style="border:1px dashed rgba(255,255,255,0.06);"><p class="text-text-muted" style="font-size:13px;">No projects available.</p></div>
                    <div v-else class="space-y-3">
                        <Link v-for="project in recentProjects" :key="project.id" :href="`/statistics/projects/${project.id}`" class="block rounded-lg px-4 py-3 transition-colors duration-150 hover:bg-white/[0.03]" style="background:#0F1011; border:1px solid rgba(255,255,255,0.05);">
                            <div class="flex items-center justify-between gap-3"><div class="min-w-0"><p class="text-text-primary truncate" style="font-size:13px; font-weight:590;">{{ project.name }}</p><p class="mt-0.5 text-text-tertiary truncate" style="font-size:12px;">{{ project.owner?.name || 'No owner' }}</p></div><span class="text-text-muted" style="font-size:12px;">{{ formatDate(project.end_date) }}</span></div>
                        </Link>
                    </div>
                </div>

                <!-- Task Report -->
                <div v-if="reportTasks" class="panel">
                    <div class="mb-5">
                        <h2 class="section-title">Task Report</h2>
                        <p class="section-sub">Filter tasks by status, date range, and team member</p>
                    </div>

                    <!-- Filters -->
                    <div class="flex flex-wrap items-end gap-4 mb-5 pb-5" style="border-bottom:1px solid rgba(255,255,255,0.05);">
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
                            <label class="filter-label">From</label>
                            <input type="date" v-model="filterFrom" class="form-input-dark" style="min-width:150px;" />
                        </div>
                        <div>
                            <label class="filter-label">To</label>
                            <input type="date" v-model="filterTo" class="form-input-dark" style="min-width:150px;" />
                        </div>
                        <div>
                            <label class="filter-label">Team member</label>
                            <select v-model="filterMember" class="form-input-dark" style="min-width:180px;">
                                <option value="">All members</option>
                                <option v-for="m in teamMembers" :key="m.id" :value="m.id">{{ m.name }}</option>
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
                            <span class="tbl-header">Project</span>
                            <span class="tbl-header">Priority</span>
                            <span class="tbl-header text-right">Hours</span>
                            <span class="tbl-header">Assignees</span>
                        </div>
                        <div class="space-y-2" style="max-height:420px; overflow-y:auto;">
                            <div v-for="t in filteredTasks" :key="t.task_id" class="report-grid items-center rounded-lg px-4 py-3" style="background:#0F1011; border:1px solid rgba(255,255,255,0.05);">
                                <span class="text-text-primary truncate" style="font-size:13px; font-weight:510;">{{ t.name }}</span>
                                <span class="text-xs font-mono px-2 py-0.5 rounded-full inline-block w-fit" :style="statusStyle(t.status)">{{ statusLabel(t.status) }}</span>
                                <span class="text-text-tertiary truncate" style="font-size:12px;">{{ t.project }}</span>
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

                <!-- Project Breakdown + Task Status Overview -->
                <div class="grid grid-cols-1 xl:grid-cols-2 gap-4">
                    <div class="panel">
                        <div class="mb-5"><h2 class="section-title">Project breakdown</h2><p class="section-sub">Current state of visible projects</p></div>
                        <div class="space-y-3">
                            <div class="inner-row"><span class="row-label">Planned projects</span><span class="row-value">{{ stats.planned_projects }}</span></div>
                            <div class="inner-row"><span class="row-label">Active projects</span><span class="row-value">{{ stats.active_projects }}</span></div>
                            <div class="inner-row"><span class="row-label">Completed projects</span><span class="row-value">{{ stats.completed_projects }}</span></div>
                        </div>
                    </div>
                    <div class="panel">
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
                        <div class="mt-5 pt-5 grid grid-cols-2 sm:grid-cols-4 gap-3" style="border-top:1px solid rgba(255,255,255,0.05);">
                            <div class="inner-card"><p class="inner-label">To do</p><p class="inner-value">{{ stats.todo_tasks }}</p></div>
                            <div class="inner-card"><p class="inner-label">In progress</p><p class="inner-value">{{ stats.in_progress_tasks }}</p></div>
                            <div class="inner-card"><p class="inner-label">Review</p><p class="inner-value">{{ stats.review_tasks }}</p></div>
                            <div class="inner-card"><p class="inner-label">Done</p><p class="inner-value">{{ stats.done_tasks }}</p></div>
                        </div>
                    </div>
                </div>
                </template>

                <!-- ========== USER VIEW (Personal Statistics) ========== -->
                <div v-if="!isAdmin && personalStats" class="space-y-4">
                    <!-- Summary cards -->
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div class="stat-card">
                            <div class="flex items-center gap-3 mb-3"><div class="w-9 h-9 rounded-lg flex items-center justify-center" style="background:rgba(94,106,210,0.15);"><svg class="w-4.5 h-4.5" style="color:#5E6AD2;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></div><p class="stat-label" style="margin-bottom:0;">Total tracked hours</p></div>
                            <p class="stat-value" style="font-size:28px;">{{ totalTrackedHours }}</p>
                        </div>
                        <div class="stat-card">
                            <div class="flex items-center gap-3 mb-3"><div class="w-9 h-9 rounded-lg flex items-center justify-center" style="background:rgba(16,185,129,0.15);"><svg class="w-4.5 h-4.5" style="color:#10B981;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></div><p class="stat-label" style="margin-bottom:0;">Completed tasks</p></div>
                            <p class="stat-value" style="font-size:28px;">{{ totalCompletedTasks }}</p>
                        </div>
                        <div class="stat-card">
                            <div class="flex items-center gap-3 mb-3"><div class="w-9 h-9 rounded-lg flex items-center justify-center" style="background:rgba(255,153,31,0.15);"><svg class="w-4.5 h-4.5" style="color:#FF991F;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 7a2 2 0 012-2h4l2 2h8a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V7z"/></svg></div><p class="stat-label" style="margin-bottom:0;">Active projects</p></div>
                            <p class="stat-value" style="font-size:28px;">{{ personalStats.length }}</p>
                        </div>
                    </div>



                    <!-- Per-project expandable rows -->
                    <div v-if="personalStats.length === 0" class="flex items-center justify-center py-10 text-center rounded-lg panel" style="border:1px dashed rgba(255,255,255,0.06);"><p class="text-text-muted" style="font-size:13px;">No project data available yet.</p></div>

                    <div v-else class="space-y-3">
                        <div v-for="ps in personalStats" :key="ps.project_id" class="panel" style="padding:0; overflow:hidden;">
                            <!-- Project header (clickable) -->
                            <button @click="toggleProject(ps.project_id)" class="w-full flex items-center justify-between px-5 py-4 transition-colors duration-150 hover:bg-white/[0.02]" style="border:none; background:transparent; cursor:pointer;">
                                <div class="flex items-center gap-3 min-w-0">
                                    <svg class="w-4 h-4 text-text-muted flex-shrink-0 transition-transform duration-200" :style="expandedProject === ps.project_id ? 'transform:rotate(90deg)' : ''" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd"/></svg>
                                    <span class="text-text-primary truncate" style="font-size:14px; font-weight:590;">{{ ps.project_name }}</span>
                                    <span class="text-text-muted" style="font-size:12px;">{{ filteredProjectTasks(ps).length }} task{{ filteredProjectTasks(ps).length !== 1 ? 's' : '' }}</span>
                                </div>
                                <div class="flex items-center gap-5 flex-shrink-0">
                                    <div class="flex items-center gap-1.5"><svg class="w-3.5 h-3.5 text-text-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg><span class="text-text-primary font-mono" style="font-size:13px;">{{ ps.tracked_hours }}h</span></div>
                                    <div class="flex items-center gap-1.5"><svg class="w-3.5 h-3.5 text-text-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg><span class="text-text-primary font-mono" style="font-size:13px;">{{ ps.completed_tasks }}/{{ ps.total_tasks }}</span></div>
                                </div>
                            </button>

                            <!-- Expanded task list -->
                            <div v-if="expandedProject === ps.project_id" style="border-top:1px solid rgba(255,255,255,0.05);">
                                <div class="px-5 py-4 flex items-center justify-between" style="border-bottom:1px solid rgba(255,255,255,0.05);">
                                    <div class="flex items-center gap-3">
                                        <span class="text-text-muted" style="font-size:11px; font-weight:510; text-transform:uppercase; letter-spacing:0.05em;">Filter tasks</span>
                                        <select v-model="userStatusFilter" class="form-input-dark" style="min-width:150px; padding-top:4px; padding-bottom:4px; font-size:12px;">
                                            <option value="">All statuses</option>
                                            <option value="todo">To Do</option>
                                            <option value="in_progress">In Progress</option>
                                            <option value="review">Review</option>
                                            <option value="done">Done</option>
                                        </select>
                                    </div>
                                    <Link :href="`/projects/${ps.project_id}`" class="btn-secondary" style="padding: 4px 10px; font-size: 12px;">View Project</Link>
                                </div>
                                <div v-if="filteredProjectTasks(ps).length === 0" class="px-5 py-6 text-center"><p class="text-text-muted" style="font-size:13px;">No tasks match the selected filter.</p></div>
                                <div v-else>
                                    <div class="grid gap-4 px-5 py-2" style="grid-template-columns: 2fr 0.8fr 0.6fr;">
                                        <span class="tbl-header">Task</span>
                                        <span class="tbl-header">Status</span>
                                        <span class="tbl-header text-right">Hours</span>
                                    </div>
                                    <div class="px-5 pb-4 space-y-1.5">
                                        <div v-for="t in filteredProjectTasks(ps)" :key="t.task_id" class="grid gap-4 items-center rounded-lg px-4 py-2.5" style="grid-template-columns: 2fr 0.8fr 0.6fr; background:#0F1011; border:1px solid rgba(255,255,255,0.05);">
                                            <span class="text-text-primary truncate" style="font-size:13px; font-weight:510;">{{ t.name }}</span>
                                            <span class="text-xs font-mono px-2 py-0.5 rounded-full inline-block w-fit" :style="statusStyle(t.status)">{{ statusLabel(t.status) }}</span>
                                            <span class="text-text-primary font-mono text-right" style="font-size:13px;">{{ t.tracked_hours }}h</span>
                                        </div>
                                    </div>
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
import { Link, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({
    stats: { type: Object, default: () => ({}) },
    recentProjects: { type: Array, default: () => [] },
    personalStats: { type: Array, default: null },
    teamMembers: { type: Array, default: () => [] },
    reportTasks: { type: Array, default: () => [] },
});

const isAdmin = computed(() => usePage().props.auth.user.role === 'admin');

// User view state
const userStatusFilter = ref('');
const expandedProject = ref(null);
const toggleProject = (id) => { expandedProject.value = expandedProject.value === id ? null : id; };
const filteredProjectTasks = (ps) => {
    if (!ps.tasks) return [];
    if (!userStatusFilter.value) return ps.tasks;
    return ps.tasks.filter(t => t.status === userStatusFilter.value);
};

// Admin view state
const filterStatus = ref('');
const filterFrom = ref('');
const filterTo = ref('');
const filterMember = ref('');

const clearFilters = () => { filterStatus.value = ''; filterFrom.value = ''; filterTo.value = ''; filterMember.value = ''; };

const filteredTasks = computed(() => {
    let tasks = props.reportTasks || [];
    if (filterStatus.value) {
        tasks = tasks.filter(t => t.status === filterStatus.value);
    }
    if (filterFrom.value) {
        tasks = tasks.filter(t => {
            const d = t.deadline || t.created_at?.split('T')[0];
            return d && d >= filterFrom.value;
        });
    }
    if (filterTo.value) {
        tasks = tasks.filter(t => {
            const d = t.deadline || t.created_at?.split('T')[0];
            return d && d <= filterTo.value;
        });
    }
    if (filterMember.value) {
        tasks = tasks.filter(t => t.assignees.some(a => a.id === Number(filterMember.value)));
    }
    return tasks;
});

const filteredStoryPoints = computed(() => filteredTasks.value.reduce((s, t) => s + (t.story_points || 0), 0));
const filteredHours = computed(() => filteredTasks.value.reduce((s, t) => s + (t.tracked_hours || 0), 0).toFixed(1));

const getPercentage = (value, total) => (!total || total === 0) ? 0 : Math.round((value / total) * 100);
const formatDate = (d) => d ? new Date(d).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' }) : '—';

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

const totalTrackedHours = computed(() => {
    if (!props.personalStats) return 0;
    return props.personalStats.reduce((sum, ps) => sum + ps.tracked_hours, 0).toFixed(1);
});

const totalCompletedTasks = computed(() => {
    if (!props.personalStats) return 0;
    return props.personalStats.reduce((sum, ps) => sum + ps.completed_tasks, 0);
});
</script>

<style scoped>
.stat-card { border-radius: 12px; padding: 20px; background: #191A1B; border: 1px solid rgba(255,255,255,0.08); }
.stat-label { font-size: 11px; font-weight: 510; text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 4px; color: var(--text-muted, #6B6F76); }
.stat-value { font-size: 26px; font-weight: 400; font-family: ui-monospace, monospace; color: var(--text-primary, #D0D6E0); }
.stat-sub { margin-top: 8px; font-size: 12px; color: var(--text-tertiary, #8A8F98); }
.panel { border-radius: 12px; padding: 20px; background: #191A1B; border: 1px solid rgba(255,255,255,0.08); }
.section-title { font-size: 16px; font-weight: 590; color: var(--text-primary, #D0D6E0); }
.section-sub { margin-top: 2px; font-size: 13px; color: var(--text-tertiary, #8A8F98); }
.inner-card { border-radius: 8px; padding: 12px 16px; background: #0F1011; border: 1px solid rgba(255,255,255,0.05); }
.inner-label { font-size: 11px; text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 4px; color: var(--text-muted, #6B6F76); }
.inner-value { font-size: 18px; font-family: ui-monospace, monospace; color: var(--text-primary, #D0D6E0); }
.inner-row { border-radius: 8px; padding: 12px 16px; background: #0F1011; border: 1px solid rgba(255,255,255,0.05); display: flex; align-items: center; justify-content: space-between; }
.row-label { font-size: 13px; font-weight: 510; color: var(--text-secondary, #A0A4AB); }
.row-value { font-size: 16px; font-family: ui-monospace, monospace; color: var(--text-primary, #D0D6E0); }
.tbl-header { font-size: 11px; font-weight: 510; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-muted, #6B6F76); }
.filter-label { display: block; margin-bottom: 6px; font-size: 11px; font-weight: 510; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-muted, #6B6F76); }
.report-grid { display: grid; gap: 16px; grid-template-columns: 2fr 0.8fr 1fr 0.7fr 0.6fr 1.2fr; }
</style>