<template>
    <AuthenticatedLayout>
        <template #header>
            <div>
                <h1 class="text-text-primary" style="font-size:24px; font-weight:400;">Home</h1>
                <p class="mt-0.5 text-text-tertiary" style="font-size:13px;">Welcome to your developer dashboard</p>
            </div>
        </template>

        <div class="py-8">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
                <!-- Hero Section -->
                <div class="relative overflow-hidden rounded-2xl p-8 flex items-center justify-between" style="background: linear-gradient(135deg, rgba(94,106,210,0.15) 0%, rgba(255,255,255,0.02) 100%); border: 1px solid rgba(94,106,210,0.2);">
                    <div class="absolute inset-0" style="background: radial-gradient(circle at top right, rgba(94,106,210,0.1) 0%, transparent 60%);"></div>
                    <div class="relative z-10">
                        <h2 class="text-white mb-2" style="font-size: 28px; font-weight: 600; letter-spacing: -0.02em;">
                            Welcome back, {{ $page.props.auth.user.name.split(' ')[0] }}!
                        </h2>
                        <p class="text-text-secondary" style="font-size: 15px;">
                            You have <strong class="text-accent-blue">{{ myTasks.length }} tasks</strong> to finish across your projects.
                        </p>
                    </div>
                    <div class="hidden sm:flex relative z-10 w-16 h-16 rounded-full items-center justify-center" style="background: rgba(94,106,210,0.2); backdrop-filter: blur(8px);">
                        <svg class="w-8 h-8 text-accent-blue" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                    </div>
                </div>

                <!-- My Tasks Grid -->
                <div>
                    <div class="flex items-center justify-between mb-4 mt-6">
                        <h2 class="text-white" style="font-size: 18px; font-weight: 590;">Tasks to finish</h2>
                        <span class="text-text-muted" style="font-size: 13px;">Sorted by deadline</span>
                    </div>

                    <div v-if="myTasks.length === 0" class="flex flex-col items-center justify-center py-16 text-center rounded-2xl" style="background: rgba(25,26,27,0.5); border:1px dashed rgba(255,255,255,0.06);">
                        <div class="w-12 h-12 mb-3 rounded-full flex items-center justify-center" style="background: rgba(16,185,129,0.1);">
                            <svg class="w-6 h-6 text-accent-green" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M5 13l4 4L19 7"/></svg>
                        </div>
                        <p class="text-white" style="font-size: 15px; font-weight: 510;">You're all caught up!</p>
                        <p class="mt-1 text-text-tertiary" style="font-size: 13px;">No pending tasks assigned to you right now.</p>
                    </div>

                    <div v-else class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                        <div v-for="t in myTasks" :key="t.task_id" class="group relative rounded-xl p-5 transition-all duration-300 hover:-translate-y-1 hover:shadow-lg" style="background: #191A1B; border: 1px solid rgba(255,255,255,0.06); cursor: default;">
                            <div class="absolute inset-0 rounded-xl opacity-0 group-hover:opacity-100 transition-opacity duration-300 pointer-events-none" style="box-shadow: inset 0 0 0 1px rgba(94,106,210,0.3);"></div>
                            
                            <div class="flex items-start justify-between mb-3 gap-3">
                                <div class="flex-1 min-w-0">
                                    <p class="text-text-tertiary uppercase tracking-wider mb-1 truncate" style="font-size: 10px; font-weight: 600;">
                                        {{ t.project_name }}
                                    </p>
                                    <h3 class="text-white truncate" style="font-size: 15px; font-weight: 590;" :title="t.name">
                                        {{ t.name }}
                                    </h3>
                                </div>
                                <span class="flex-shrink-0 text-xs font-mono px-2 py-0.5 rounded-md" :style="priorityStyle(t.priority)">
                                    {{ t.priority }}
                                </span>
                            </div>

                            <div class="flex items-center gap-2 mb-5">
                                <span class="text-xs font-mono px-2 py-0.5 rounded-full inline-block" :style="statusStyle(t.status)">
                                    {{ statusLabel(t.status) }}
                                </span>
                                <span v-if="t.story_points" class="text-text-muted" style="font-size: 12px; font-weight: 510;">
                                    {{ t.story_points }} pt
                                </span>
                            </div>

                            <div class="flex items-center justify-between pt-4" style="border-top: 1px solid rgba(255,255,255,0.04);">
                                <div class="flex items-center gap-1.5 text-text-muted" style="font-size: 12px;">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                    <span :class="{'text-accent-red': isOverdue(t.deadline)}">{{ t.deadline ? formatDate(t.deadline) : 'No deadline' }}</span>
                                </div>
                                <Link :href="`/projects/${t.project_id}`" class="text-accent-blue hover:text-white transition-colors" style="font-size: 12px; font-weight: 510;">
                                    View Project →
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Latest Updates Section -->
                <div class="mt-8 pt-8" style="border-top: 1px solid rgba(255,255,255,0.05);">
                    <div class="flex items-center justify-between mb-6">
                        <h2 class="text-white" style="font-size: 18px; font-weight: 590;">Follow the latest updates</h2>
                        <span class="text-text-muted" style="font-size: 13px;">Activity across your projects</span>
                    </div>

                    <div v-if="updates.length === 0" class="flex flex-col items-center justify-center py-12 text-center rounded-xl" style="border:1px dashed rgba(255,255,255,0.06);">
                        <p class="text-text-muted" style="font-size: 13px;">No recent activity to show.</p>
                    </div>

                    <div v-else class="space-y-4">
                        <div v-for="update in updates" :key="update.id" class="flex items-start gap-4 p-4 rounded-xl transition-colors duration-200" style="background: rgba(25,26,27,0.4); border: 1px solid rgba(255,255,255,0.04);">
                            <div class="w-10 h-10 rounded-full flex items-center justify-center flex-shrink-0" style="background: rgba(94,106,210,0.15);">
                                <span class="text-accent-blue font-semibold" style="font-size: 14px;">{{ update.user_name.charAt(0) }}</span>
                            </div>
                            <div class="flex-1 min-w-0 pt-1">
                                <p class="text-text-primary" style="font-size: 14px;">
                                    <strong class="font-medium text-white">{{ update.user_name }}</strong>
                                    {{ getUpdateActionText(update) }}
                                    <strong class="font-medium text-white">{{ update.task_name }}</strong>
                                </p>
                                <div class="flex items-center gap-3 mt-1.5">
                                    <span class="text-text-tertiary uppercase tracking-wider" style="font-size: 10px; font-weight: 600;">
                                        {{ update.project_name }}
                                    </span>
                                    <span class="text-text-muted" style="font-size: 12px;">{{ update.created_at }}</span>
                                </div>
                            </div>
                            <Link v-if="update.project_id" :href="`/projects/${update.project_id}`" class="btn-secondary flex-shrink-0 mt-1" style="padding: 4px 10px; font-size: 12px;">
                                View
                            </Link>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({
    myTasks: { type: Array, default: () => [] },
    updates: { type: Array, default: () => [] },
});

const isOverdue = (deadline) => {
    if (!deadline) return false;
    return new Date(deadline) < new Date(new Date().setHours(0,0,0,0));
};

const formatDate = (d) => {
    if (!d) return '—';
    return new Date(d).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' });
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

const getUpdateActionText = (update) => {
    if (update.action_type === 'status_change') {
        return `moved task to ${statusLabel(update.new_value)}:`;
    } else if (update.action_type === 'field_update') {
        return `updated the ${update.field_name} of`;
    } else if (update.action_type === 'task_closed') {
        return `completed the task`;
    } else if (update.action_type === 'comment_added') {
        return `commented on`;
    } else if (update.action_type === 'assignee_added') {
        return `assigned someone to`;
    }
    return `updated`;
};
</script>

<style scoped>
.text-accent-blue { color: #8B93DB; }
.text-accent-green { color: #34D399; }
.text-accent-yellow { color: #FF991F; }
.text-accent-red { color: #FF6B4A; }
</style>
