<template>
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-text-primary" style="font-size:24px; font-weight:400;">Archive</h1>
                    <p class="mt-0.5 text-text-tertiary" style="font-size:13px;">
                        Manage soft-deleted items
                    </p>
                </div>
                
                <div class="flex items-center gap-2">
                    <input 
                        type="text" 
                        v-model="searchQuery" 
                        @keyup.enter="performSearch"
                        class="form-input-dark" 
                        placeholder="Search archive..." 
                        style="width: 240px; padding-left: 36px; background-image: url('data:image/svg+xml;utf8,<svg xmlns=\'http://www.w3.org/2000/svg\' fill=\'none\' viewBox=\'0 0 24 24\' stroke=\'rgba(255,255,255,0.4)\'><path stroke-linecap=\'round\' stroke-linejoin=\'round\' stroke-width=\'2\' d=\'M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z\'/></svg>'); background-position: 10px center; background-repeat: no-repeat; background-size: 16px;"
                    />
                    <button @click="performSearch" class="btn-secondary">
                        Search
                    </button>
                </div>
            </div>
        </template>

        <div class="py-8">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                
                <!-- Tabs -->
                <div class="flex border-b border-white/5 mb-6">
                    <button 
                        @click="activeTab = 'projects'"
                        :class="['px-4 py-3 text-sm font-medium border-b-2 transition-colors', activeTab === 'projects' ? 'border-primary text-primary' : 'border-transparent text-text-secondary hover:text-text-primary hover:border-white/10']"
                    >
                        Projects ({{ projects.length }})
                    </button>
                    <button 
                        @click="activeTab = 'sprints'"
                        :class="['px-4 py-3 text-sm font-medium border-b-2 transition-colors', activeTab === 'sprints' ? 'border-primary text-primary' : 'border-transparent text-text-secondary hover:text-text-primary hover:border-white/10']"
                    >
                        Sprints ({{ sprints.length }})
                    </button>
                    <button 
                        @click="activeTab = 'tasks'"
                        :class="['px-4 py-3 text-sm font-medium border-b-2 transition-colors', activeTab === 'tasks' ? 'border-primary text-primary' : 'border-transparent text-text-secondary hover:text-text-primary hover:border-white/10']"
                    >
                        Tasks ({{ tasks.length }})
                    </button>
                </div>

                <!-- Projects Tab -->
                <div v-show="activeTab === 'projects'">
                    <div v-if="projects.length === 0" class="empty-state">
                        <div class="w-10 h-10 mb-4 rounded-md flex items-center justify-center" style="background:rgba(94,106,210,0.12);">
                            <svg class="w-5 h-5" style="color:#5E6AD2;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                            </svg>
                        </div>
                        <p class="text-text-secondary" style="font-size:14px; font-weight:510;">No archived projects</p>
                    </div>
                    <div v-else class="space-y-3">
                        <div v-for="project in projects" :key="project.id" class="flex items-center justify-between p-4 rounded-xl transition-colors duration-150" style="background:#191A1B; border:1px solid rgba(255,255,255,0.08);">
                            <div>
                                <h3 class="text-text-primary text-sm font-semibold">{{ project.name }}</h3>
                                <p class="text-text-tertiary text-xs mt-1">{{ project.description || 'No description' }}</p>
                            </div>
                            <div class="flex gap-2">
                                <button v-if="project.user_can_restore" @click="restore('projects', project.id)" class="btn-secondary text-xs py-1.5 px-3">Restore</button>
                                <button v-if="project.user_can_force_delete" @click="forceDelete('projects', project.id)" class="btn-secondary text-xs py-1.5 px-3 !text-[#DE350B] !border-[#DE350B]/30 hover:!bg-[#DE350B]/10">Delete permanently</button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Sprints Tab -->
                <div v-show="activeTab === 'sprints'">
                    <div v-if="sprints.length === 0" class="empty-state">
                        <div class="w-10 h-10 mb-4 rounded-md flex items-center justify-center" style="background:rgba(94,106,210,0.12);">
                            <svg class="w-5 h-5" style="color:#5E6AD2;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                            </svg>
                        </div>
                        <p class="text-text-secondary" style="font-size:14px; font-weight:510;">No archived sprints</p>
                    </div>
                    <div v-else class="space-y-3">
                        <div v-for="sprint in sprints" :key="sprint.sprint_id" class="flex items-center justify-between p-4 rounded-xl transition-colors duration-150" style="background:#191A1B; border:1px solid rgba(255,255,255,0.08);">
                            <div>
                                <h3 class="text-text-primary text-sm font-semibold">{{ sprint.name }}</h3>
                                <div class="flex items-center gap-3 mt-1.5">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium uppercase tracking-wider bg-white/5 text-text-secondary">
                                        {{ sprint.status }}
                                    </span>
                                    <span class="text-text-tertiary text-xs">
                                        {{ formatDate(sprint.date_start) }} — {{ formatDate(sprint.date_end) }}
                                    </span>
                                </div>
                            </div>
                            <div class="flex gap-2">
                                <button v-if="sprint.user_can_restore" @click="restore('sprints', sprint.sprint_id)" class="btn-secondary text-xs py-1.5 px-3">Restore</button>
                                <button v-if="sprint.user_can_force_delete" @click="forceDelete('sprints', sprint.sprint_id)" class="btn-secondary text-xs py-1.5 px-3 !text-[#DE350B] !border-[#DE350B]/30 hover:!bg-[#DE350B]/10">Delete permanently</button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tasks Tab -->
                <div v-show="activeTab === 'tasks'">
                    <div v-if="tasks.length === 0" class="empty-state">
                        <div class="w-10 h-10 mb-4 rounded-md flex items-center justify-center" style="background:rgba(94,106,210,0.12);">
                            <svg class="w-5 h-5" style="color:#5E6AD2;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                            </svg>
                        </div>
                        <p class="text-text-secondary" style="font-size:14px; font-weight:510;">No archived tasks</p>
                    </div>
                    <div v-else class="space-y-3">
                        <div v-for="task in tasks" :key="task.task_id" class="flex items-center justify-between p-4 rounded-xl transition-colors duration-150" style="background:#191A1B; border:1px solid rgba(255,255,255,0.08);">
                            <div>
                                <h3 class="text-text-primary text-sm font-semibold">{{ task.name }}</h3>
                                <div class="flex items-center gap-3 mt-1.5">
                                    <span :class="['inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium uppercase tracking-wider bg-white/5', priorityColor(task.priority)]">
                                        {{ task.priority }}
                                    </span>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium uppercase tracking-wider bg-white/5 text-text-secondary">
                                        {{ task.status.replace('_', ' ') }}
                                    </span>
                                    <span v-if="task.story_points" class="text-text-tertiary text-xs">
                                        {{ task.story_points }} pts
                                    </span>
                                </div>
                            </div>
                            <div class="flex gap-2">
                                <button v-if="task.user_can_restore" @click="restore('tasks', task.task_id)" class="btn-secondary text-xs py-1.5 px-3">Restore</button>
                                <button v-if="task.user_can_force_delete" @click="forceDelete('tasks', task.task_id)" class="btn-secondary text-xs py-1.5 px-3 !text-[#DE350B] !border-[#DE350B]/30 hover:!bg-[#DE350B]/10">Delete permanently</button>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>

        <!-- Delete Permanently Modal -->
        <Modal :show="showDeleteModal" @close="showDeleteModal = false" max-width="md">
            <div class="px-6 py-5" style="border-bottom:1px solid rgba(255,255,255,0.06);">
                <h3 class="text-text-primary" style="font-size:16px; font-weight:590;">Delete permanently</h3>
            </div>
            <div class="px-6 py-5">
                <p class="text-text-secondary mb-5" style="font-size:14px;">
                    Are you sure you want to permanently delete this item? This action is irreversible and cannot be undone.
                </p>
                <div class="flex items-center justify-end gap-3">
                    <button @click="showDeleteModal = false" class="btn-secondary">Cancel</button>
                    <button @click="confirmForceDelete" class="btn-danger">Delete permanently</button>
                </div>
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>

<script setup>
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Modal from '@/Components/Modal.vue';

const props = defineProps({
    tasks: { type: Array, default: () => [] },
    projects: { type: Array, default: () => [] },
    sprints: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) }
});

const activeTab = ref('projects');
const searchQuery = ref(props.filters.search || '');
const showDeleteModal = ref(false);
const deleteTarget = ref({ type: null, id: null });

const formatDate = (d) => d ? new Date(d).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' }) : '—';

const priorityColor = (priority) => {
    switch (priority) {
        case 'critical': return 'text-[#DE350B]';
        case 'high': return 'text-[#FF991F]';
        case 'medium': return 'text-[#5E6AD2]';
        default: return 'text-text-secondary';
    }
};

const performSearch = () => {
    router.get('/archived', { search: searchQuery.value }, { preserveState: true, replace: true });
};

const restore = (type, id) => {
    router.patch(`/archive/${type}/${id}/restore`, {}, {
        preserveScroll: true,
    });
};

const forceDelete = (type, id) => {
    deleteTarget.value = { type, id };
    showDeleteModal.value = true;
};

const confirmForceDelete = () => {
    const { type, id } = deleteTarget.value;
    if (!type || !id) return;

    router.delete(`/archive/${type}/${id}`, {
        preserveScroll: true,
        onSuccess: () => {
            showDeleteModal.value = false;
            deleteTarget.value = { type: null, id: null };
        },
    });
};
</script>

<style scoped>
.empty-state {
    @apply flex flex-col items-center justify-center py-24 text-center rounded-xl;
    border: 1px dashed rgba(255,255,255,0.08);
}
.border-primary {
    border-color: #5E6AD2;
}
.text-primary {
    color: #5E6AD2;
}
</style>
