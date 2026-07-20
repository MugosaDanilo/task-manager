<template>
    <AuthenticatedLayout>
        <template #header>
            <div>
                <h1 class="text-text-primary" style="font-size:24px; font-weight:400;">Statistics</h1>
                <p class="mt-0.5 text-text-tertiary" style="font-size:13px;">
                    {{ $page.props.auth.user.role === 'admin'
                        ? 'Project and team performance overview'
                        : 'Overview of your visible projects and team activity' }}
                </p>
            </div>
        </template>

        <div class="py-8">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
                <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                    <div class="rounded-xl p-5" style="background:#191A1B; border:1px solid rgba(255,255,255,0.08);">
                        <p class="text-text-muted mb-1" style="font-size:11px; font-weight:510; text-transform:uppercase; letter-spacing:0.05em;">Total projects</p>
                        <p class="text-text-primary font-mono" style="font-size:26px; font-weight:400;">{{ stats.total_projects }}</p>
                        <p class="mt-2 text-text-tertiary" style="font-size:12px;">
                            {{ stats.active_projects }} active · {{ stats.completed_projects }} completed
                        </p>
                    </div>

                    <div class="rounded-xl p-5" style="background:#191A1B; border:1px solid rgba(255,255,255,0.08);">
                        <p class="text-text-muted mb-1" style="font-size:11px; font-weight:510; text-transform:uppercase; letter-spacing:0.05em;">Total sprints</p>
                        <p class="text-text-primary font-mono" style="font-size:26px; font-weight:400;">{{ stats.total_sprints }}</p>
                        <p class="mt-2 text-text-tertiary" style="font-size:12px;">Across visible projects</p>
                    </div>

                    <div class="rounded-xl p-5" style="background:#191A1B; border:1px solid rgba(255,255,255,0.08);">
                        <p class="text-text-muted mb-1" style="font-size:11px; font-weight:510; text-transform:uppercase; letter-spacing:0.05em;">Total tasks</p>
                        <p class="text-text-primary font-mono" style="font-size:26px; font-weight:400;">{{ stats.total_tasks }}</p>
                        <p class="mt-2 text-text-tertiary" style="font-size:12px;">{{ stats.story_points }} story points total</p>
                    </div>

                    <div class="rounded-xl p-5" style="background:#191A1B; border:1px solid rgba(255,255,255,0.08);">
                        <p class="text-text-muted mb-1" style="font-size:11px; font-weight:510; text-transform:uppercase; letter-spacing:0.05em;">Completion rate</p>
                        <p class="text-text-primary font-mono" style="font-size:26px; font-weight:400;">{{ stats.completion_rate }}%</p>
                        <p class="mt-2 text-text-tertiary" style="font-size:12px;">Based on completed tasks</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 xl:grid-cols-3 gap-4">
                    <div class="xl:col-span-2 rounded-xl p-5" style="background:#191A1B; border:1px solid rgba(255,255,255,0.08);">
                        <div class="flex items-center justify-between mb-5">
                            <div>
                                <h2 class="text-text-primary" style="font-size:16px; font-weight:590;">Task status overview</h2>
                                <p class="mt-0.5 text-text-tertiary" style="font-size:13px;">Distribution of tasks across workflow stages</p>
                            </div>
                            <span class="text-text-muted font-mono" style="font-size:12px;">{{ stats.total_tasks }} total</span>
                        </div>

                        <div class="space-y-4">
                            <div v-for="item in taskStatusCards" :key="item.key">
                                <div class="flex items-center justify-between mb-1.5">
                                    <div class="flex items-center gap-2">
                                        <div class="w-2 h-2 rounded-full" :style="`background:${item.color};`"></div>
                                        <span class="text-text-secondary" style="font-size:13px; font-weight:510;">{{ item.label }}</span>
                                    </div>
                                    <span class="text-text-primary font-mono" style="font-size:13px;">{{ item.value }}</span>
                                </div>
                                <div class="h-2 w-full rounded-full overflow-hidden" style="background:rgba(255,255,255,0.06);">
                                    <div class="h-full rounded-full transition-all duration-500"
                                         :style="`width:${getPercentage(item.value, stats.total_tasks)}%; background:${item.color};`"></div>
                                </div>
                            </div>
                        </div>

                        <div class="mt-5 pt-5 grid grid-cols-2 sm:grid-cols-4 gap-3" style="border-top:1px solid rgba(255,255,255,0.05);">
                            <div class="rounded-lg px-4 py-3" style="background:#0F1011; border:1px solid rgba(255,255,255,0.05);">
                                <p class="text-text-muted mb-1" style="font-size:11px; text-transform:uppercase; letter-spacing:0.05em;">To do</p>
                                <p class="text-text-primary font-mono" style="font-size:18px;">{{ stats.todo_tasks }}</p>
                            </div>
                            <div class="rounded-lg px-4 py-3" style="background:#0F1011; border:1px solid rgba(255,255,255,0.05);">
                                <p class="text-text-muted mb-1" style="font-size:11px; text-transform:uppercase; letter-spacing:0.05em;">In progress</p>
                                <p class="text-text-primary font-mono" style="font-size:18px;">{{ stats.in_progress_tasks }}</p>
                            </div>
                            <div class="rounded-lg px-4 py-3" style="background:#0F1011; border:1px solid rgba(255,255,255,0.05);">
                                <p class="text-text-muted mb-1" style="font-size:11px; text-transform:uppercase; letter-spacing:0.05em;">Review</p>
                                <p class="text-text-primary font-mono" style="font-size:18px;">{{ stats.review_tasks }}</p>
                            </div>
                            <div class="rounded-lg px-4 py-3" style="background:#0F1011; border:1px solid rgba(255,255,255,0.05);">
                                <p class="text-text-muted mb-1" style="font-size:11px; text-transform:uppercase; letter-spacing:0.05em;">Done</p>
                                <p class="text-text-primary font-mono" style="font-size:18px;">{{ stats.done_tasks }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-xl p-5" style="background:#191A1B; border:1px solid rgba(255,255,255,0.08);">
                        <div class="mb-5">
                            <h2 class="text-text-primary" style="font-size:16px; font-weight:590;">Team & delivery</h2>
                            <p class="mt-0.5 text-text-tertiary" style="font-size:13px;">Quick summary of people and execution health</p>
                        </div>

                        <div class="space-y-3">
                            <div class="rounded-lg px-4 py-3 flex items-center justify-between" style="background:#0F1011; border:1px solid rgba(255,255,255,0.05);">
                                <span class="text-text-secondary" style="font-size:13px; font-weight:510;">Team members</span>
                                <span class="text-text-primary font-mono" style="font-size:16px;">{{ stats.team_members }}</span>
                            </div>
                            <div class="rounded-lg px-4 py-3 flex items-center justify-between" style="background:#0F1011; border:1px solid rgba(255,255,255,0.05);">
                                <span class="text-text-secondary" style="font-size:13px; font-weight:510;">Admins / PMs</span>
                                <span class="text-text-primary font-mono" style="font-size:16px;">{{ stats.admins }}</span>
                            </div>
                            <div class="rounded-lg px-4 py-3 flex items-center justify-between" style="background:#0F1011; border:1px solid rgba(255,255,255,0.05);">
                                <span class="text-text-secondary" style="font-size:13px; font-weight:510;">Users</span>
                                <span class="text-text-primary font-mono" style="font-size:16px;">{{ stats.users }}</span>
                            </div>
                            <div class="rounded-lg px-4 py-3 flex items-center justify-between" style="background:#0F1011; border:1px solid rgba(255,255,255,0.05);">
                                <span class="text-text-secondary" style="font-size:13px; font-weight:510;">Overdue tasks</span>
                                <span class="font-mono" :style="stats.overdue_tasks > 0 ? 'font-size:16px; color:#DE350B;' : 'font-size:16px; color:#D0D6E0;'">
                                    {{ stats.overdue_tasks }}
                                </span>
                            </div>
                        </div>

                        <div class="mt-5 pt-5" style="border-top:1px solid rgba(255,255,255,0.05);">
                            <p class="text-text-muted mb-2" style="font-size:11px; font-weight:510; text-transform:uppercase; letter-spacing:0.05em;">Delivery progress</p>
                            <div class="h-2 w-full rounded-full overflow-hidden" style="background:rgba(255,255,255,0.06);">
                                <div class="h-full rounded-full transition-all duration-500"
                                     :style="`width:${stats.completion_rate}%; background:#10B981;`"></div>
                            </div>
                            <p class="mt-2 text-text-tertiary" style="font-size:12px;">{{ stats.completion_rate }}% of visible tasks are completed</p>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 xl:grid-cols-2 gap-4">
                    <div class="rounded-xl p-5" style="background:#191A1B; border:1px solid rgba(255,255,255,0.08);">
                        <div class="mb-5">
                            <h2 class="text-text-primary" style="font-size:16px; font-weight:590;">Project breakdown</h2>
                            <p class="mt-0.5 text-text-tertiary" style="font-size:13px;">Current state of visible projects</p>
                        </div>

                        <div class="space-y-3">
                            <div class="rounded-lg px-4 py-3 flex items-center justify-between" style="background:#0F1011; border:1px solid rgba(255,255,255,0.05);">
                                <span class="text-text-secondary" style="font-size:13px; font-weight:510;">Planned projects</span>
                                <span class="text-text-primary font-mono" style="font-size:16px;">{{ stats.planned_projects }}</span>
                            </div>
                            <div class="rounded-lg px-4 py-3 flex items-center justify-between" style="background:#0F1011; border:1px solid rgba(255,255,255,0.05);">
                                <span class="text-text-secondary" style="font-size:13px; font-weight:510;">Active projects</span>
                                <span class="text-text-primary font-mono" style="font-size:16px;">{{ stats.active_projects }}</span>
                            </div>
                            <div class="rounded-lg px-4 py-3 flex items-center justify-between" style="background:#0F1011; border:1px solid rgba(255,255,255,0.05);">
                                <span class="text-text-secondary" style="font-size:13px; font-weight:510;">Completed projects</span>
                                <span class="text-text-primary font-mono" style="font-size:16px;">{{ stats.completed_projects }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-xl p-5" style="background:#191A1B; border:1px solid rgba(255,255,255,0.08);">
                        <div class="mb-5">
                            <h2 class="text-text-primary" style="font-size:16px; font-weight:590;">Recent projects</h2>
                            <p class="mt-0.5 text-text-tertiary" style="font-size:13px;">Latest visible projects in the system</p>
                        </div>

                        <div v-if="!recentProjects || recentProjects.length === 0"
                             class="flex items-center justify-center py-12 text-center rounded-lg"
                             style="border:1px dashed rgba(255,255,255,0.06);">
                            <p class="text-text-muted" style="font-size:13px;">No projects available.</p>
                        </div>

                        <div v-else class="space-y-3">
                            <Link
                                v-for="project in recentProjects"
                                :key="project.id"
                                :href="`/projects/${project.id}`"
                                class="block rounded-lg px-4 py-3 transition-colors duration-150"
                                style="background:#0F1011; border:1px solid rgba(255,255,255,0.05);"
                            >
                                <div class="flex items-center justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="text-text-primary truncate" style="font-size:13px; font-weight:590;">{{ project.name }}</p>
                                        <p class="mt-0.5 text-text-tertiary truncate" style="font-size:12px;">{{ project.owner?.name || 'No owner' }}</p>
                                    </div>
                                    <span class="text-text-muted" style="font-size:12px;">{{ formatDate(project.end_date) }}</span>
                                </div>
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({
    stats: {
        type: Object,
        default: () => ({
            total_projects: 0,
            active_projects: 0,
            completed_projects: 0,
            planned_projects: 0,
            total_sprints: 0,
            total_tasks: 0,
            todo_tasks: 0,
            in_progress_tasks: 0,
            review_tasks: 0,
            done_tasks: 0,
            overdue_tasks: 0,
            team_members: 0,
            admins: 0,
            users: 0,
            completion_rate: 0,
            story_points: 0,
        }),
    },
    recentProjects: {
        type: Array,
        default: () => [],
    },
});

const getPercentage = (value, total) => {
    if (!total || total === 0) return 0;
    return Math.round((value / total) * 100);
};

const formatDate = (d) => d
    ? new Date(d).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' })
    : '—';

const taskStatusCards = computed(() => [
    { key: 'todo', label: 'To Do', value: props.stats.todo_tasks, color: '#8A8F98' },
    { key: 'in_progress', label: 'In Progress', value: props.stats.in_progress_tasks, color: '#5E6AD2' },
    { key: 'review', label: 'Review', value: props.stats.review_tasks, color: '#FF991F' },
    { key: 'done', label: 'Done', value: props.stats.done_tasks, color: '#10B981' },
]);
</script>
