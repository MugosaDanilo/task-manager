<template>
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-start justify-between">
                <div class="max-w-2xl">
                    <h1 class="text-text-primary" style="font-size:24px; font-weight:400;">{{ project.name }}</h1>
                    <p class="mt-1 text-text-secondary" style="font-size:14px; line-height:1.6;">
                        {{ project.description || 'No description provided.' }}
                    </p>
                    <div class="flex items-center gap-4 mt-3">
                        <div class="flex items-center gap-1.5">
                            <span class="text-text-muted" style="font-size:11px; font-weight:510; text-transform:uppercase; letter-spacing:0.05em;">Start</span>
                            <span class="text-text-secondary" style="font-size:13px;">{{ formatDate(project.start_date) }}</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <span class="text-text-muted" style="font-size:11px; font-weight:510; text-transform:uppercase; letter-spacing:0.05em;">End</span>
                            <span class="text-text-secondary" style="font-size:13px;">{{ formatDate(project.end_date) }}</span>
                        </div>
                    </div>
                </div>
                <div class="flex items-center gap-3 shrink-0 ml-6">
                    <button v-if="isStrictAdmin" @click="showDeleteProjectModal = true" class="btn-secondary !text-[#DE350B] !border-[#DE350B]/30 hover:!bg-[#DE350B]/10">
                        Delete project
                    </button>
                    <button v-if="canManageSprints" @click="openCreateSprint" class="btn-primary" data-cy="new-sprint-btn">
                        New sprint
                    </button>
                    <button v-if="isAdmin" @click="showAddUserModal = true" class="btn-secondary">
                        Add member
                    </button>
                </div>
            </div>
        </template>

        <div class="py-8">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
                <!-- Flash Message -->
                <div v-if="$page.props.flash?.status"
                     class="px-4 py-3 rounded-md text-sm"
                     style="background:rgba(16,185,129,0.1); color:#10B981; border:1px solid rgba(16,185,129,0.2);">
                    {{ $page.props.flash.status }}
                </div>



                <!-- ====================== SPRINTS SECTION ====================== -->

                <!-- Active Sprints -->
                <div>
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-text-primary" style="font-size:16px; font-weight:590;">
                            Active sprints
                            <span v-if="activeSprints.length" class="ml-2 px-2 py-0.5 rounded-pill text-text-tertiary font-mono" style="font-size:11px; background:rgba(255,255,255,0.05);">{{ activeSprints.length }}</span>
                        </h3>
                    </div>

                    <div v-if="activeSprints.length === 0"
                         class="flex flex-col items-center justify-center py-12 rounded-xl text-center"
                         style="border:1px dashed rgba(255,255,255,0.08);">
                        <div class="w-10 h-10 mb-3 rounded-md flex items-center justify-center" style="background:rgba(16,185,129,0.12);">
                            <svg class="w-5 h-5" style="color:#10B981;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                            </svg>
                        </div>
                        <p class="text-text-secondary" style="font-size:14px; font-weight:510;">No active sprints</p>
                        <p class="mt-1 text-text-tertiary" style="font-size:13px;">Create your first sprint to get started.</p>
                    </div>

                    <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                        <SprintCard v-for="s in activeSprints" :key="s.sprint_id" :sprint="s" :can-manage="canManageSprints"
                                    @edit="openEditSprint" @create-task="navigateToSprint" @close-sprint="openCloseSprint" @delete-sprint="openDeleteSprint" @drop-task="handleDropTaskToSprint" />
                    </div>
                </div>

                <!-- Planned Sprints -->
                <div v-if="plannedSprints.length > 0">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-text-primary" style="font-size:16px; font-weight:590;">
                            Planned
                            <span class="ml-2 px-2 py-0.5 rounded-pill text-text-tertiary font-mono" style="font-size:11px; background:rgba(255,255,255,0.05);">{{ plannedSprints.length }}</span>
                        </h3>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                        <SprintCard v-for="s in plannedSprints" :key="s.sprint_id" :sprint="s" :can-manage="canManageSprints"
                                    @edit="openEditSprint" @create-task="navigateToSprint" @close-sprint="openCloseSprint" @delete-sprint="openDeleteSprint" @drop-task="handleDropTaskToSprint" />
                    </div>
                </div>

                <!-- Backlog List -->
                <div>
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-text-primary" style="font-size:16px; font-weight:590;">
                            Backlog
                            <span v-if="backlogTasks.length" class="ml-2 px-2 py-0.5 rounded-pill text-text-tertiary font-mono" style="font-size:11px; background:rgba(255,255,255,0.05);">{{ allBacklogTasks.length }}</span>
                        </h3>
                        <button @click="showCreateTaskModal = true" class="btn-primary" data-cy="new-backlog-task-btn">+ New task</button>
                    </div>

                    <div class="rounded-xl border transition-colors overflow-hidden" style="background:#0F1011; border-color:rgba(255,255,255,0.05);"
                         @dragover.prevent
                         @drop.prevent="handleDropTaskToBacklog">
                        <div v-if="allBacklogTasks.length === 0" class="flex flex-col items-center justify-center py-10 text-center">
                            <p class="text-text-muted" style="font-size:13px;">No tasks in the backlog. Drop tasks here or create a new one.</p>
                        </div>
                        <div v-else class="divide-y divide-white/5">
                            <div v-for="task in allBacklogTasks" :key="task.task_id" 
                                 class="px-4 py-3 hover:bg-[#191A1B] transition-colors flex items-center justify-between group cursor-grab"
                                 draggable="true"
                                 @dragstart="onDragStart($event, task.task_id)">
                                <div class="flex items-center gap-4 flex-1 min-w-0">
                                    <div class="flex-shrink-0 flex items-center justify-center w-6 h-6 rounded bg-white/5 border border-white/10"
                                         title="Drag to move task">
                                        <svg class="w-3.5 h-3.5 text-text-muted cursor-grab" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" /></svg>
                                    </div>
                                    <div class="flex flex-col min-w-0 flex-1">
                                        <div class="flex items-center gap-2 mb-1">
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] uppercase font-mono font-bold tracking-wider" 
                                                  :style="taskPriorityStyle(task.priority)">
                                                {{ task.priority }}
                                            </span>
                                            <span class="text-text-primary text-[14px] font-medium truncate">{{ task.name }}</span>
                                        </div>
                                        <p class="text-text-muted text-[12px] truncate" v-if="task.description">{{ task.description.slice(0, 60) }}{{ task.description.length > 60 ? '...' : '' }}</p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-4 shrink-0 pl-4">
                                    <div class="flex -space-x-1.5">
                                        <div v-for="assignee in (task.assignees || []).slice(0, 3)" :key="assignee.id"
                                             class="w-6 h-6 rounded-full flex items-center justify-center text-white ring-2 ring-[#0F1011]"
                                             style="background:#5E6AD2; font-size:9px; font-weight:590;"
                                             :title="assignee.name">
                                            {{ userInitials(assignee.name) }}
                                        </div>
                                    </div>
                                    <div class="flex items-center opacity-0 group-hover:opacity-100 transition-opacity">
                                        <button @click="openViewTask(task)" class="p-1.5 text-text-tertiary hover:text-text-primary hover:bg-white/5 rounded-md transition-colors" title="View details"><svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg></button>
                                        <button @click="openEditTask(task)" class="p-1.5 text-text-tertiary hover:text-text-primary hover:bg-white/5 rounded-md transition-colors" title="Edit task"><svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg></button>
                                        <button v-if="canArchiveTasksGlobal || task.created_by === page.props.auth.user.id" @click="openRemoveTask(task)" class="p-1.5 text-text-tertiary hover:text-[#DE350B] hover:bg-red-500/10 rounded-md transition-colors" title="Delete task"><svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg></button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Cancelled Tasks List -->
                <div v-if="allCancelledTasks.length > 0">
                    <div class="flex items-center justify-between mb-4 mt-6">
                        <h3 class="text-text-primary" style="font-size:16px; font-weight:590;">
                            Cancelled tasks
                            <span class="ml-2 px-2 py-0.5 rounded-pill text-text-tertiary font-mono" style="font-size:11px; background:rgba(255,255,255,0.05);">{{ allCancelledTasks.length }}</span>
                        </h3>
                    </div>

                    <div class="rounded-xl border transition-colors overflow-hidden" style="background:#0F1011; border-color:rgba(255,255,255,0.05);">
                        <div class="divide-y divide-white/5 opacity-80">
                            <div v-for="task in allCancelledTasks" :key="task.task_id" 
                                 class="px-4 py-3 hover:bg-[#191A1B] transition-colors flex items-center justify-between group cursor-grab"
                                 draggable="true"
                                 @dragstart="onDragStart($event, task.task_id)">
                                <div class="flex items-center gap-4 flex-1 min-w-0">
                                    <div class="flex-shrink-0 flex items-center justify-center w-6 h-6 rounded bg-white/5 border border-white/10"
                                         title="Drag to move task">
                                        <svg class="w-3.5 h-3.5 text-text-muted cursor-grab" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" /></svg>
                                    </div>
                                    <div class="flex flex-col min-w-0 flex-1">
                                        <div class="flex items-center gap-2 mb-1">
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] uppercase font-mono font-bold tracking-wider" 
                                                  style="font-weight:510; background:rgba(222,53,11,0.08); color:#DE350B; border:1px solid rgba(222,53,11,0.2);">
                                                CANCELLED
                                            </span>
                                            <span class="text-text-primary text-[14px] font-medium truncate line-through opacity-70">{{ task.name }}</span>
                                        </div>
                                        <p class="text-text-muted text-[12px] truncate" v-if="task.description">{{ task.description.slice(0, 60) }}{{ task.description.length > 60 ? '...' : '' }}</p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-4 shrink-0 pl-4">
                                    <div class="flex items-center opacity-0 group-hover:opacity-100 transition-opacity">
                                        <button @click="openViewTask(task)" class="p-1.5 text-text-tertiary hover:text-text-primary hover:bg-white/5 rounded-md transition-colors" title="View details"><svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg></button>
                                        <button @click="openEditTask(task)" class="p-1.5 text-text-tertiary hover:text-text-primary hover:bg-white/5 rounded-md transition-colors" title="Edit task"><svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg></button>
                                        <button v-if="canArchiveTasksGlobal || task.created_by === page.props.auth.user.id" @click="openRemoveTask(task)" class="p-1.5 text-text-tertiary hover:text-[#DE350B] hover:bg-red-500/10 rounded-md transition-colors" title="Delete task"><svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg></button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Completed / Cancelled Sprints -->
                <div v-if="pastSprints.length > 0">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-text-primary" style="font-size:16px; font-weight:590;">
                            Past sprints
                            <span class="ml-2 px-2 py-0.5 rounded-pill text-text-tertiary font-mono" style="font-size:11px; background:rgba(255,255,255,0.05);">{{ pastSprints.length }}</span>
                        </h3>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                        <SprintCard v-for="s in pastSprints" :key="s.sprint_id" :sprint="s" :can-manage="canManageSprints"
                                    @edit="openEditSprint" @create-task="navigateToSprint" @close-sprint="openCloseSprint" @delete-sprint="openDeleteSprint" />
                    </div>
                </div>

                <!-- ====================== MEMBERS SECTION ====================== -->

                <div class="rounded-xl overflow-hidden" style="background:#191A1B; border:1px solid rgba(255,255,255,0.08);">
                    <div class="px-6 py-4" style="border-bottom:1px solid rgba(255,255,255,0.05);">
                        <h3 class="text-text-primary" style="font-size:14px; font-weight:590;">
                            Members
                            <span class="ml-2 px-2 py-0.5 rounded-pill text-text-tertiary font-mono" style="font-size:11px; background:rgba(255,255,255,0.05);">{{ project.users?.length ?? 0 }}</span>
                        </h3>
                    </div>

                    <div v-if="!project.users || project.users.length === 0" class="px-6 py-10 text-center text-text-tertiary" style="font-size:14px;">
                        No members assigned yet.
                    </div>

                    <table v-else class="w-full">
                        <thead>
                            <tr style="border-bottom:1px solid rgba(255,255,255,0.05);">
                                <th class="px-6 py-3 text-left text-text-muted" style="font-size:11px; font-weight:510; text-transform:uppercase; letter-spacing:0.05em;">Name</th>
                                <th class="px-6 py-3 text-left text-text-muted" style="font-size:11px; font-weight:510; text-transform:uppercase; letter-spacing:0.05em;">Email</th>
                                <th class="px-6 py-3 text-left text-text-muted" style="font-size:11px; font-weight:510; text-transform:uppercase; letter-spacing:0.05em;">Role</th>
                                <th v-if="isAdmin" class="px-6 py-3 text-right text-text-muted" style="font-size:11px; font-weight:510; text-transform:uppercase; letter-spacing:0.05em;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="user in project.users" :key="user.id"
                                class="transition-colors duration-100"
                                style="border-bottom:1px solid rgba(255,255,255,0.04);"
                                :style="{ background: hoveredRow === user.id ? '#28282C' : 'transparent' }"
                                @mouseover="hoveredRow=user.id" @mouseleave="hoveredRow=null">
                                <td class="px-6 py-3.5 text-text-primary" style="font-size:14px; font-weight:510;">{{ user.name }}</td>
                                <td class="px-6 py-3.5 text-text-secondary font-mono" style="font-size:13px;">{{ user.email }}</td>
                                <td class="px-6 py-3.5">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-pill text-xs font-medium"
                                          :style="user.pivot.role === 'Sprint master'
                                              ? 'background:rgba(255,153,31,0.12); color:#FF991F; border:1px solid rgba(255,153,31,0.2);'
                                              : user.pivot.role === 'Project manager'
                                              ? 'background:rgba(16,185,129,0.12); color:#10B981; border:1px solid rgba(16,185,129,0.2);'
                                              : 'background:rgba(94,106,210,0.12); color:#828FFF; border:1px solid rgba(94,106,210,0.2);'">
                                        {{ user.pivot.role }}
                                    </span>
                                </td>
                                <td v-if="isAdmin" class="px-6 py-3.5 text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <template v-if="user.id !== $page.props.auth.user.id || $page.props.auth.user.role === 'admin' || project.owner?.id === $page.props.auth.user.id">
                                            <button @click="openEditRole(user)" class="btn-secondary px-3 py-1" style="font-size:12px;">Edit role</button>
                                            <button @click="openRemoveUser(user)" class="px-3 py-1 rounded-sm text-xs transition-colors duration-150" style="font-weight:510; color:#DE350B; background:rgba(222,53,11,0.08); border:1px solid rgba(222,53,11,0.2);">Remove</button>
                                        </template>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- ====================== MODALS ====================== -->

        <!-- Create Sprint Modal -->
        <Modal :show="showCreateSprintModal" @close="showCreateSprintModal = false" max-width="lg">
            <div class="px-6 py-5" style="border-bottom:1px solid rgba(255,255,255,0.06);">
                <h3 class="text-text-primary" style="font-size:16px; font-weight:590;">New sprint</h3>
                <p class="mt-0.5 text-text-tertiary" style="font-size:13px;">Sprints must be sequential and cannot overlap.</p>
            </div>
            <form @submit.prevent="submitCreateSprint" class="px-6 py-5 space-y-4">
                <!-- Name -->
                <div>
                    <label class="block mb-1.5 text-text-secondary" style="font-size:13px; font-weight:510;">Sprint name</label>
                    <input type="text" v-model="sprintForm.name" required maxlength="100" class="form-input-dark w-full" placeholder="Sprint 1" data-cy="sprint-name-input" />
                    <p v-if="sprintForm.errors.name" class="mt-1.5 text-xs" style="color:#DE350B;">{{ sprintForm.errors.name }}</p>
                </div>

                <!-- Date range -->
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block mb-1.5 text-text-secondary" style="font-size:13px; font-weight:510;">Start date</label>
                        <input type="date" v-model="sprintForm.date_start" required class="form-input-dark w-full" data-cy="sprint-start-input" />
                        <p v-if="sprintForm.errors.date_start" class="mt-1.5 text-xs" style="color:#DE350B;">{{ sprintForm.errors.date_start }}</p>
                    </div>
                    <div>
                        <label class="block mb-1.5 text-text-secondary" style="font-size:13px; font-weight:510;">End date</label>
                        <input type="date" v-model="sprintForm.date_end" required class="form-input-dark w-full" :min="sprintForm.date_start || undefined" data-cy="sprint-end-input" />
                        <p v-if="sprintForm.errors.date_end" class="mt-1.5 text-xs" style="color:#DE350B;">{{ sprintForm.errors.date_end }}</p>
                    </div>
                </div>

                <!-- Overlap warning -->
                <div v-if="overlapWarning"
                     class="px-3 py-2.5 rounded-md text-sm flex items-start gap-2"
                     style="background:rgba(255,153,31,0.08); color:#FF991F; border:1px solid rgba(255,153,31,0.2);">
                    <svg class="w-4 h-4 shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                    <span>{{ overlapWarning }}</span>
                </div>

                <!-- End date < start date warning -->
                <div v-if="dateOrderError"
                     class="px-3 py-2.5 rounded-md text-sm"
                     style="background:rgba(222,53,11,0.08); color:#DE350B; border:1px solid rgba(222,53,11,0.2);">
                    End date must be on or after start date.
                </div>

                <!-- Status -->
                <div>
                    <label class="block mb-1.5 text-text-secondary" style="font-size:13px; font-weight:510;">Status</label>
                    <select v-model="sprintForm.status" required class="form-input-dark w-full">
                        <option value="planned">Planned</option>
                        <option value="active">Active</option>
                        <option value="completed">Completed</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                </div>

                <!-- Comment -->
                <div>
                    <label class="block mb-1.5 text-text-secondary" style="font-size:13px; font-weight:510;">
                        Comment <span class="text-text-muted font-normal">(optional)</span>
                    </label>
                    <textarea v-model="sprintForm.comment" rows="3" class="form-input-dark w-full resize-none" placeholder="Sprint goal or notes…" />
                </div>

                <!-- Actions -->
                <div class="flex items-center justify-end gap-3 pt-2">
                    <button type="button" @click="showCreateSprintModal = false" class="btn-secondary">Cancel</button>
                    <button type="submit"
                            :disabled="sprintForm.processing || !!overlapWarning || !!dateOrderError"
                            class="btn-primary" data-cy="create-sprint-submit-btn">
                        Create sprint
                    </button>
                </div>
            </form>
        </Modal>

        <!-- Add Member Modal -->
        <Modal :show="showAddUserModal" @close="showAddUserModal = false">
            <div class="px-6 py-5" style="border-bottom:1px solid rgba(255,255,255,0.06);">
                <h3 class="text-text-primary" style="font-size:16px; font-weight:590;">Add member</h3>
            </div>
            <form @submit.prevent="submitAddUser" class="px-6 py-5 space-y-4">
                <div>
                    <label class="block mb-1.5 text-text-secondary" style="font-size:13px; font-weight:510;">User</label>
                    <select v-model="addUserForm.user_id" required class="form-input-dark w-full">
                        <option value="" disabled>Select a user…</option>
                        <option v-for="u in availableUsers" :key="u.id" :value="u.id">{{ u.name }} — {{ u.email }}</option>
                    </select>
                </div>
                <div>
                    <label class="block mb-1.5 text-text-secondary" style="font-size:13px; font-weight:510;">Role</label>
                    <select v-model="addUserForm.role" required class="form-input-dark w-full">
                        <option value="Developer">Developer</option>
                        <option value="Sprint master">Sprint master</option>
                        <option value="Project manager">Project manager</option>
                    </select>
                </div>
                <div class="flex items-center justify-end gap-3 pt-2">
                    <button type="button" @click="showAddUserModal = false" class="btn-secondary">Cancel</button>
                    <button type="submit" :disabled="addUserForm.processing" class="btn-primary">Add member</button>
                </div>
            </form>
        </Modal>

        <!-- Edit Role Modal -->
        <Modal :show="showEditRoleModal" @close="showEditRoleModal = false">
            <div class="px-6 py-5" style="border-bottom:1px solid rgba(255,255,255,0.06);">
                <h3 class="text-text-primary" style="font-size:16px; font-weight:590;">Edit role — {{ editingUser?.name }}</h3>
            </div>
            <form @submit.prevent="submitEditRole" class="px-6 py-5 space-y-4">
                <div>
                    <label class="block mb-1.5 text-text-secondary" style="font-size:13px; font-weight:510;">Role</label>
                    <select v-model="editRoleForm.role" required class="form-input-dark w-full">
                        <option value="Developer">Developer</option>
                        <option value="Sprint master">Sprint master</option>
                        <option value="Project manager">Project manager</option>
                    </select>
                </div>
                <div class="flex items-center justify-end gap-3 pt-2">
                    <button type="button" @click="showEditRoleModal = false" class="btn-secondary">Cancel</button>
                    <button type="submit" :disabled="editRoleForm.processing" class="btn-primary">Save changes</button>
                </div>
            </form>
        </Modal>

        <!-- Remove Member Modal -->
        <Modal :show="showRemoveUserModal" @close="showRemoveUserModal = false">
            <div class="px-6 py-5" style="border-bottom:1px solid rgba(255,255,255,0.06);">
                <h3 class="text-text-primary" style="font-size:16px; font-weight:590;">Remove member</h3>
            </div>
            <div class="px-6 py-5">
                <p class="text-text-secondary mb-5" style="font-size:14px;">
                    Remove <strong class="text-text-primary">{{ removingUser?.name }}</strong> from this project? This action cannot be undone.
                </p>
                <div class="flex items-center justify-end gap-3">
                    <button @click="showRemoveUserModal = false" class="btn-secondary">Cancel</button>
                    <button @click="submitRemoveUser" :disabled="removeUserForm.processing" class="btn-danger">Remove</button>
                </div>
            </div>
        </Modal>

        <!-- Edit Sprint Modal -->
        <Modal :show="showEditSprintModal" @close="showEditSprintModal = false" max-width="lg">
            <div class="px-6 py-5" style="border-bottom:1px solid rgba(255,255,255,0.06);">
                <h3 class="text-text-primary" style="font-size:16px; font-weight:590;">Edit sprint</h3>
            </div>
            <form @submit.prevent="submitEditSprint" class="px-6 py-5 space-y-4">
                <div>
                    <label class="block mb-1.5 text-text-secondary" style="font-size:13px; font-weight:510;">Sprint name</label>
                    <input type="text" v-model="editSprintForm.name" required maxlength="100" class="form-input-dark w-full" />
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block mb-1.5 text-text-secondary" style="font-size:13px; font-weight:510;">Start date</label>
                        <input type="date" v-model="editSprintForm.date_start" required class="form-input-dark w-full" />
                    </div>
                    <div>
                        <label class="block mb-1.5 text-text-secondary" style="font-size:13px; font-weight:510;">End date</label>
                        <input type="date" v-model="editSprintForm.date_end" required class="form-input-dark w-full" :min="editSprintForm.date_start || undefined" />
                    </div>
                </div>
                <div v-if="editDateOrderError" class="px-3 py-2 rounded-md text-sm" style="background:rgba(222,53,11,0.08); color:#DE350B; border:1px solid rgba(222,53,11,0.2);">
                    End date must be on or after start date.
                </div>
                <div v-if="editOverlapWarning" class="px-3 py-2.5 rounded-md text-sm flex items-start gap-2" style="background:rgba(255,153,31,0.08); color:#FF991F; border:1px solid rgba(255,153,31,0.2);">
                    <svg class="w-4 h-4 shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                    <span>{{ editOverlapWarning }}</span>
                </div>
                <div>
                    <label class="block mb-1.5 text-text-secondary" style="font-size:13px; font-weight:510;">Status</label>
                    <select v-model="editSprintForm.status" required class="form-input-dark w-full">
                        <option value="planned">Planned</option>
                        <option value="active">Active</option>
                        <option value="completed">Completed</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                </div>
                <div>
                    <label class="block mb-1.5 text-text-secondary" style="font-size:13px; font-weight:510;">Comment <span class="text-text-muted font-normal">(optional)</span></label>
                    <textarea v-model="editSprintForm.comment" rows="3" class="form-input-dark w-full resize-none" />
                </div>
                <div class="flex items-center justify-end gap-3 pt-2">
                    <button type="button" @click="showEditSprintModal = false" class="btn-secondary">Cancel</button>
                    <button type="submit" :disabled="editSprintForm.processing || editDateOrderError || !!editOverlapWarning" class="btn-primary">Save changes</button>
                </div>
            </form>
        </Modal>

        <!-- Create Task Modal -->
        <Modal :show="showCreateTaskModal" @close="showCreateTaskModal = false" max-width="lg">
            <div class="px-6 py-5" style="border-bottom:1px solid rgba(255,255,255,0.06);">
                <h3 class="text-text-primary" style="font-size:16px; font-weight:590;">New task in Backlog</h3>
            </div>
            <form @submit.prevent="submitCreateTask" class="px-6 py-5 space-y-4">
                <div>
                    <label class="block mb-1.5 text-text-secondary" style="font-size:13px; font-weight:510;">Task name</label>
                    <input type="text" v-model="taskForm.name" required maxlength="150" class="form-input-dark w-full" placeholder="Task name" />
                    <p v-if="taskForm.errors.name" class="mt-1.5 text-xs" style="color:#DE350B;">{{ taskForm.errors.name }}</p>
                </div>
                <div>
                    <label class="block mb-1.5 text-text-secondary" style="font-size:13px; font-weight:510;">Description <span class="text-text-muted font-normal">(optional)</span></label>
                    <textarea v-model="taskForm.description" rows="3" class="form-input-dark w-full resize-none" placeholder="What needs to be done?" />
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block mb-1.5 text-text-secondary" style="font-size:13px; font-weight:510;">Priority</label>
                        <select v-model="taskForm.priority" required class="form-input-dark w-full">
                            <option value="low">Low</option>
                            <option value="medium">Medium</option>
                            <option value="high">High</option>
                            <option value="critical">Critical</option>
                        </select>
                    </div>
                    <div>
                        <label class="block mb-1.5 text-text-secondary" style="font-size:13px; font-weight:510;">Status</label>
                        <select v-model="taskForm.status" required class="form-input-dark w-full">
                            <option value="todo">To Do</option>
                            <option value="in_progress">In Progress</option>
                            <option value="review">Review</option>
                            <option value="done">Done</option>
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block mb-1.5 text-text-secondary" style="font-size:13px; font-weight:510;">Story points</label>
                        <input type="number" v-model.number="taskForm.story_points" min="0" max="100" class="form-input-dark w-full" />
                    </div>
                    <div>
                        <label class="block mb-1.5 text-text-secondary" style="font-size:13px; font-weight:510;">Estimate <span class="text-text-muted font-normal">(hours)</span></label>
                        <input type="number" v-model.number="taskForm.estimated_time" step="0.5" min="0" class="form-input-dark w-full" placeholder="e.g. 8" />
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block mb-1.5 text-text-secondary" style="font-size:13px; font-weight:510;">Deadline <span class="text-text-muted font-normal">(optional)</span></label>
                        <input type="date" v-model="taskForm.deadline" class="form-input-dark w-full" />
                    </div>
                    <div>
                        <label class="block mb-1.5 text-text-secondary" style="font-size:13px; font-weight:510;">Task type <span class="text-text-muted font-normal">(optional)</span></label>
                        <select v-model="taskForm.task_type" class="form-input-dark w-full">
                            <option :value="null">— None —</option>
                            <option value="Feature">Feature</option>
                            <option value="Bug">Bug</option>
                            <option value="Technical Debt">Technical Debt</option>
                        </select>
                    </div>
                </div>
                <TaskAssigneePicker
                    v-model="taskForm.assignees"
                    :users="assignableUsers"
                    :error="taskForm.errors.assignees || taskForm.errors['assignees.0']"
                />
                <div class="flex items-center justify-end gap-3 pt-2">
                    <button type="button" @click="showCreateTaskModal = false" class="btn-secondary">Cancel</button>
                    <button type="submit" :disabled="taskForm.processing || !taskForm.name" class="btn-primary">Create task</button>
                </div>
            </form>
        </Modal>

        <!-- View Task Modal -->
        <Modal :show="showViewTaskModal" @close="closeViewTaskModal()" max-width="xl">
            <div class="px-6 py-5" style="border-bottom:1px solid rgba(255,255,255,0.06);">
                <div class="flex items-center justify-between">
                    <h3 class="text-text-primary" style="font-size:16px; font-weight:590;">{{ viewingTask?.name }}</h3>
                    <span v-if="viewingTask" class="inline-flex items-center px-2 py-0.5 rounded-pill text-xs" :style="taskPriorityStyle(viewingTask.priority)">
                        {{ viewingTask.priority }}
                    </span>
                </div>
                <!-- Tabs -->
                <div class="flex gap-1 mt-4" style="border-bottom: 1px solid rgba(255,255,255,0.06); margin-left:-24px; margin-right:-24px; padding-left:24px; padding-right:24px;">
                    <button @click="activeViewTab = 'details'"
                            class="px-3 py-2 text-sm transition-colors relative"
                            :style="activeViewTab === 'details'
                                ? 'color:#E2E4E9; font-weight:510;'
                                : 'color:#6B7280; font-weight:400;'">
                        Details
                        <div v-if="activeViewTab === 'details'" class="absolute bottom-0 left-0 right-0 h-0.5" style="background:#5E6AD2;"></div>
                    </button>
                    <button @click="activeViewTab = 'activity'"
                            class="px-3 py-2 text-sm transition-colors relative"
                            :style="activeViewTab === 'activity'
                                ? 'color:#E2E4E9; font-weight:510;'
                                : 'color:#6B7280; font-weight:400;'">
                        Activity Log
                        <div v-if="activeViewTab === 'activity'" class="absolute bottom-0 left-0 right-0 h-0.5" style="background:#5E6AD2;"></div>
                    </button>
                    <button @click="activeViewTab = 'timelog'"
                            class="px-3 py-2 text-sm transition-colors relative"
                            :style="activeViewTab === 'timelog'
                                ? 'color:#E2E4E9; font-weight:510;'
                                : 'color:#6B7280; font-weight:400;'">
                        Time Log
                        <div v-if="activeViewTab === 'timelog'" class="absolute bottom-0 left-0 right-0 h-0.5" style="background:#5E6AD2;"></div>
                    </button>
                </div>
            </div>
            <div v-if="viewingTask" class="px-6 py-5 space-y-4 overflow-y-auto" style="max-height: calc(100vh - 220px);">
                <!-- Details Tab -->
                <template v-if="activeViewTab === 'details'">
                    <p v-if="viewingTask.description" class="text-text-secondary" style="font-size:14px; line-height:1.6;">{{ viewingTask.description }}</p>
                    <p v-else class="text-text-muted" style="font-size:14px;">No description.</p>
                    <div class="grid grid-cols-2 gap-4 pt-3" style="border-top:1px solid rgba(255,255,255,0.05);">
                        <div><p class="text-text-muted mb-0.5" style="font-size:11px; font-weight:510; text-transform:uppercase; letter-spacing:0.05em;">Status</p><p class="text-text-secondary" style="font-size:13px;">{{ statusLabels[viewingTask.status] || viewingTask.status }}</p></div>
                        <div><p class="text-text-muted mb-0.5" style="font-size:11px; font-weight:510; text-transform:uppercase; letter-spacing:0.05em;">Priority</p><p class="text-text-secondary" style="font-size:13px;">{{ viewingTask.priority }}</p></div>
                        <div><p class="text-text-muted mb-0.5" style="font-size:11px; font-weight:510; text-transform:uppercase; letter-spacing:0.05em;">Story Points</p><p class="text-text-secondary font-mono" style="font-size:13px;">{{ viewingTask.story_points ?? '—' }}</p></div>
                        <div><p class="text-text-muted mb-0.5" style="font-size:11px; font-weight:510; text-transform:uppercase; letter-spacing:0.05em;">Task Type</p><p class="text-text-secondary" style="font-size:13px;">{{ viewingTask.task_type ?? '—' }}</p></div>
                        <div><p class="text-text-muted mb-0.5" style="font-size:11px; font-weight:510; text-transform:uppercase; letter-spacing:0.05em;">Created</p><p class="text-text-secondary" style="font-size:13px;">{{ formatDateFull(viewingTask.created_at) }}</p></div>
                        <div><p class="text-text-muted mb-0.5" style="font-size:11px; font-weight:510; text-transform:uppercase; letter-spacing:0.05em;">Deadline</p><p class="text-text-secondary" style="font-size:13px;">{{ viewingTask.deadline ? formatDateFull(viewingTask.deadline) : '—' }}</p></div>
                    </div>

                    <div class="pt-3 space-y-3" style="border-top:1px solid rgba(255,255,255,0.05);">
                        <div class="flex items-center justify-between gap-3">
                            <h4 class="text-text-secondary" style="font-size:13px; font-weight:510;">Assignees</h4>
                            <span class="px-2 py-0.5 rounded-pill text-text-tertiary font-mono" style="font-size:11px; background:rgba(255,255,255,0.05);">
                                {{ viewingTask.assignees?.length || 0 }}
                            </span>
                        </div>

                        <div v-if="viewingTask.assignees?.length" class="grid gap-2">
                            <div
                                v-for="assignee in viewingTask.assignees"
                                :key="`view-assignee-${assignee.id}`"
                                class="flex items-center justify-between gap-3 rounded-lg px-3 py-2.5"
                                style="background:rgba(255,255,255,0.03); border:1px solid rgba(255,255,255,0.05);"
                            >
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="w-8 h-8 rounded-full flex items-center justify-center text-white shrink-0" style="background:#5E6AD2; font-size:11px; font-weight:590;">
                                        {{ userInitials(assignee.name) }}
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-text-primary truncate" style="font-size:13px; font-weight:510;">{{ assignee.name }}</p>
                                        <p class="text-text-tertiary truncate" style="font-size:12px;">{{ assignee.email }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <p v-else class="text-text-muted" style="font-size:12px;">
                            No one is assigned to this task yet.
                        </p>
                    </div>
                    
                    <TaskCommentThread
                        :task="viewingTask"
                        :currentUserId="$page.props.auth.user.id"
                        :isAdmin="$page.props.auth.user.role === 'admin'"
                        :highlightedCommentId="highlightedCommentId"
                        @comment-added="onCommentAdded"
                        @comment-updated="onCommentUpdated"
                        @comment-deleted="onCommentDeleted"
                    />
                </template>

                <!-- Activity Log Tab -->
                <template v-if="activeViewTab === 'activity'">
                    <TaskActivityLog :task="viewingTask" />
                </template>

                <!-- Time Log Tab -->
                <template v-if="activeViewTab === 'timelog'">
                    <TaskTimeLog :task="viewingTask" />
                </template>

                <div class="flex items-center justify-end gap-3 pt-3">
                    <button @click="openEditFromView" class="btn-secondary">Edit</button>
                    <button @click="closeViewTaskModal()" class="btn-primary">Close</button>
                </div>
            </div>
        </Modal>

        <!-- Edit Task Modal -->
        <Modal :show="showEditTaskModal" @close="showEditTaskModal = false" max-width="lg">
            <div class="px-6 py-5" style="border-bottom:1px solid rgba(255,255,255,0.06);">
                <h3 class="text-text-primary" style="font-size:16px; font-weight:590;">Edit task</h3>
            </div>
            <form @submit.prevent="submitEditTask" class="px-6 py-5 space-y-4">
                <!-- Overdue lock banner -->
                <div v-if="isEditingDueTask" class="rounded-lg px-4 py-3" style="background: rgba(222,53,11,0.06); border: 1px solid rgba(222,53,11,0.15);">
                    <p class="text-xs" style="color: #DE350B; font-weight: 510;">🔒 This task is overdue. All fields are locked until you extend the deadline and provide a reason.</p>
                </div>
                <div>
                    <label class="block mb-1.5 text-text-secondary" style="font-size:13px; font-weight:510;">Task name</label>
                    <input type="text" v-model="editTaskForm.name" required maxlength="150" class="form-input-dark w-full" :disabled="isEditingDueTask" :style="isEditingDueTask ? 'opacity:0.5; cursor:not-allowed;' : ''" />
                    <p v-if="editTaskForm.errors.name" class="mt-1.5 text-xs" style="color:#DE350B;">{{ editTaskForm.errors.name }}</p>
                </div>
                <div>
                    <label class="block mb-1.5 text-text-secondary" style="font-size:13px; font-weight:510;">Description</label>
                    <textarea v-model="editTaskForm.description" rows="3" class="form-input-dark w-full resize-none" :disabled="isEditingDueTask" :style="isEditingDueTask ? 'opacity:0.5; cursor:not-allowed;' : ''" />
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block mb-1.5 text-text-secondary" style="font-size:13px; font-weight:510;">Priority</label>
                        <select v-model="editTaskForm.priority" required class="form-input-dark w-full" :disabled="isEditingDueTask" :style="isEditingDueTask ? 'opacity:0.5; cursor:not-allowed;' : ''">
                            <option value="low">Low</option>
                            <option value="medium">Medium</option>
                            <option value="high">High</option>
                            <option value="critical">Critical</option>
                        </select>
                    </div>
                    <div>
                        <label class="block mb-1.5 text-text-secondary" style="font-size:13px; font-weight:510;">Status</label>
                        <select v-model="editTaskForm.status" required class="form-input-dark w-full" :disabled="isEditingDueTask" :style="isEditingDueTask ? 'opacity:0.5; cursor:not-allowed;' : ''">
                            <option value="todo">To Do</option>
                            <option value="in_progress">In Progress</option>
                            <option value="review">Review</option>
                            <option value="done">Done</option>
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block mb-1.5 text-text-secondary" style="font-size:13px; font-weight:510;">Story points</label>
                        <input type="number" v-model.number="editTaskForm.story_points" min="0" max="100" class="form-input-dark w-full" :disabled="isEditingDueTask" :style="isEditingDueTask ? 'opacity:0.5; cursor:not-allowed;' : ''" />
                    </div>
                    <div>
                        <label class="block mb-1.5 text-text-secondary" style="font-size:13px; font-weight:510;">Estimate <span class="text-text-muted font-normal">(hours)</span></label>
                        <input type="number" v-model.number="editTaskForm.estimated_time" step="0.5" min="0" class="form-input-dark w-full" placeholder="e.g. 8" :disabled="isEditingDueTask" :style="isEditingDueTask ? 'opacity:0.5; cursor:not-allowed;' : ''" />
                        <p v-if="editTaskForm.errors.estimated_time" class="mt-1.5 text-xs" style="color:#DE350B;">{{ editTaskForm.errors.estimated_time }}</p>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block mb-1.5 text-text-secondary" style="font-size:13px; font-weight:510;">Sprint</label>
                        <select v-model="editTaskForm.sprint_id" required class="form-input-dark w-full" :disabled="isEditingDueTask" :style="isEditingDueTask ? 'opacity:0.5; cursor:not-allowed;' : ''">
                            <option :value="null">None (Backlog)</option>
                            <option v-for="s in sprints" :key="s.sprint_id" :value="s.sprint_id">{{ s.name }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block mb-1.5 text-text-secondary" style="font-size:13px; font-weight:510;">Deadline</label>
                        <input type="date" v-model="editTaskForm.deadline" class="form-input-dark w-full" />
                        <p v-if="editTaskForm.errors.deadline" class="mt-1.5 text-xs" style="color:#DE350B;">{{ editTaskForm.errors.deadline }}</p>
                    </div>
                    <!-- Deadline extension reason (required when task is due and deadline changes) -->
                    <div v-if="showDeadlineReasonField" class="col-span-2">
                        <div class="rounded-lg px-3 py-2.5 mb-2" style="background: rgba(222,53,11,0.06); border: 1px solid rgba(222,53,11,0.15);">
                            <p class="text-xs" style="color: #DE350B; font-weight: 510;">⚠ This task is overdue. Please provide a reason for extending the deadline.</p>
                        </div>
                        <label class="block mb-1.5 text-text-secondary" style="font-size:13px; font-weight:510;">Reason for extension <span style="color:#DE350B;">*</span></label>
                        <textarea v-model="editTaskForm.deadline_extension_reason" rows="2" maxlength="500" required
                                  class="form-input-dark w-full" placeholder="e.g. Waiting for API review, scope was clarified late..."
                                  style="resize: vertical; min-height: 56px;"></textarea>
                        <p v-if="editTaskForm.errors.deadline_extension_reason" class="mt-1.5 text-xs" style="color:#DE350B;">{{ editTaskForm.errors.deadline_extension_reason }}</p>
                    </div>
                </div>
                <div>
                    <label class="block mb-1.5 text-text-secondary" style="font-size:13px; font-weight:510;">Task type <span class="text-text-muted font-normal">(optional)</span></label>
                    <select v-model="editTaskForm.task_type" class="form-input-dark w-full">
                        <option :value="null">— None —</option>
                        <option value="Feature">Feature</option>
                        <option value="Bug">Bug</option>
                        <option value="Technical Debt">Technical Debt</option>
                    </select>
                </div>
                <TaskAssigneePicker
                    v-model="editTaskForm.assignees"
                    :users="assignableUsers"
                    :error="editTaskForm.errors.assignees || editTaskForm.errors['assignees.0']"
                    :disabled="isEditingDueTask"
                />
                <div class="flex items-center justify-between pt-2">
                    <button v-if="canManageSprints" type="button" @click="openCancelTask" class="px-3 py-1.5 rounded-sm text-xs transition-colors duration-150" style="font-weight:510; color:#DE350B; background:rgba(222,53,11,0.08); border:1px solid rgba(222,53,11,0.2);">Cancel task</button>
                    <div v-else></div>
                    <div class="flex items-center gap-3">
                        <button type="button" @click="showEditTaskModal = false" class="btn-secondary">Cancel</button>
                        <button type="submit" :disabled="editTaskForm.processing || !editTaskForm.name || isEditingDueTask" class="btn-primary">Save changes</button>
                    </div>
                </div>
            </form>
        </Modal>

        <Modal :show="showCancelTaskModal" @close="showCancelTaskModal = false" max-width="md">
            <div class="px-6 py-5" style="border-bottom:1px solid rgba(255,255,255,0.06);">
                <h3 class="text-text-primary" style="font-size:16px; font-weight:590;">Cancel task</h3>
                <p class="mt-0.5 text-text-tertiary" style="font-size:13px;">{{ editingTask?.name }}</p>
            </div>
            <form @submit.prevent="submitCancelTask" class="px-6 py-5 space-y-4">
                <div class="rounded-lg px-4 py-3" style="background: rgba(222,53,11,0.06); border: 1px solid rgba(222,53,11,0.15);">
                    <p class="text-xs" style="color: #DE350B; font-weight: 510;">⚠ This will move the task to the Cancelled tasks list.</p>
                </div>
                <div>
                    <label class="block mb-1.5 text-text-secondary" style="font-size:13px; font-weight:510;">Cancellation reason <span style="color:#DE350B;">*</span></label>
                    <textarea v-model="cancelTaskForm.cancellation_reason" rows="3" required class="form-input-dark w-full resize-none" placeholder="Why is this task being cancelled?" />
                    <p v-if="cancelTaskForm.errors.cancellation_reason" class="mt-1.5 text-xs" style="color:#DE350B;">{{ cancelTaskForm.errors.cancellation_reason }}</p>
                </div>
                <div class="flex items-center justify-end gap-3 pt-2">
                    <button type="button" @click="showCancelTaskModal = false" class="btn-secondary">Back</button>
                    <button type="submit" :disabled="cancelTaskForm.processing || !cancelTaskForm.cancellation_reason" class="btn-danger">Confirm cancellation</button>
                </div>
            </form>
        </Modal>

        <!-- Remove Task Modal -->
        <Modal :show="showRemoveTaskModal" @close="showRemoveTaskModal = false">
            <div class="px-6 py-5" style="border-bottom:1px solid rgba(255,255,255,0.06);">
                <h3 class="text-text-primary" style="font-size:16px; font-weight:590;">Remove task</h3>
            </div>
            <div class="px-6 py-5">
                <p class="text-text-secondary mb-5" style="font-size:14px;">
                    Remove <strong class="text-text-primary">{{ removingTask?.name }}</strong> from this project?
                </p>
                <div class="flex items-center justify-end gap-3">
                    <button @click="showRemoveTaskModal = false" class="btn-secondary">Cancel</button>
                    <button @click="confirmRemoveTask" class="btn-danger">Remove</button>
                </div>
            </div>
        </Modal>

        <!-- Log Time Modal -->
        <Modal :show="showLogTimeModal" @close="showLogTimeModal = false" max-width="sm">
            <div class="px-6 py-5" style="border-bottom:1px solid rgba(255,255,255,0.06);">
                <h3 class="text-text-primary" style="font-size:16px; font-weight:590;">Log time</h3>
                <p class="mt-0.5 text-text-tertiary" style="font-size:13px;">{{ loggingTask?.name }}</p>
            </div>
            <form @submit.prevent="submitLogTime" class="px-6 py-5 space-y-4">
                <div>
                    <label class="block mb-1.5 text-text-secondary" style="font-size:13px; font-weight:510;">Hours</label>
                    <input type="number" v-model.number="logTimeForm.hours" step="0.25" min="0.25" required
                           class="form-input-dark w-full" placeholder="e.g. 1.5" />
                    <p v-if="logTimeForm.errors.hours" class="mt-1.5 text-xs" style="color:#DE350B;">{{ logTimeForm.errors.hours }}</p>
                </div>
                <div>
                    <label class="block mb-1.5 text-text-secondary" style="font-size:13px; font-weight:510;">Comment <span class="text-text-muted font-normal">(optional)</span></label>
                    <textarea v-model="logTimeForm.comment" rows="2" class="form-input-dark w-full resize-none" placeholder="What did you work on?" />
                    <p v-if="logTimeForm.errors.comment" class="mt-1.5 text-xs" style="color:#DE350B;">{{ logTimeForm.errors.comment }}</p>
                </div>
                <div class="flex items-center justify-end gap-3 pt-2">
                    <button type="button" @click="showLogTimeModal = false" class="btn-secondary">Cancel</button>
                    <button type="submit" :disabled="logTimeForm.processing || !logTimeForm.hours" class="btn-primary">Log time</button>
                </div>
            </form>
        </Modal>

        <!-- Close Sprint Modal -->
        <Modal :show="showCloseSprintModal" @close="showCloseSprintModal = false">
            <div class="px-6 py-5" style="border-bottom:1px solid rgba(255,255,255,0.06);">
                <h3 class="text-text-primary" style="font-size:16px; font-weight:590;">Close sprint</h3>
            </div>
            <div class="px-6 py-5 space-y-4">
                <p class="text-text-secondary" style="font-size:14px;">
                    Close <strong class="text-text-primary">{{ closingSprint?.name }}</strong>? Unfinished tasks will remain in their current status and must be manually reassigned.
                </p>
                <div class="flex items-center justify-end gap-3 pt-2">
                    <button @click="showCloseSprintModal = false" class="btn-secondary">Cancel</button>
                    <button @click="confirmCloseSprint" :disabled="closeSprintForm.processing"
                            class="px-4 py-2 rounded-sm text-sm text-white transition-colors" style="font-weight:510; background:#FF991F;">
                        Close sprint
                    </button>
                </div>
            </div>
        </Modal>

        <!-- Delete Project Modal -->
        <Modal :show="showDeleteProjectModal" @close="showDeleteProjectModal = false">
            <div class="px-6 py-5" style="border-bottom:1px solid rgba(255,255,255,0.06);">
                <h3 class="text-text-primary" style="font-size:16px; font-weight:590;">Delete project</h3>
            </div>
            <div class="px-6 py-5">
                <p class="text-text-secondary mb-5" style="font-size:14px;">
                    Are you sure you want to delete <strong class="text-text-primary">{{ project.name }}</strong>? It will be moved to the Archive.
                </p>
                <div class="flex items-center justify-end gap-3">
                    <button @click="showDeleteProjectModal = false" class="btn-secondary">Cancel</button>
                    <button @click="confirmDeleteProject" :disabled="deleteProjectForm.processing" class="px-3 py-1.5 rounded-sm text-xs transition-colors duration-150" style="font-weight:510; color:#DE350B; background:rgba(222,53,11,0.08); border:1px solid rgba(222,53,11,0.2);">Delete project</button>
                </div>
            </div>
        </Modal>

        <!-- Delete Sprint Modal -->
        <Modal :show="showDeleteSprintModal" @close="showDeleteSprintModal = false">
            <div class="px-6 py-5" style="border-bottom:1px solid rgba(255,255,255,0.06);">
                <h3 class="text-text-primary" style="font-size:16px; font-weight:590;">Delete sprint</h3>
            </div>
            <div class="px-6 py-5">
                <p class="text-text-secondary mb-5" style="font-size:14px;">
                    Are you sure you want to delete <strong class="text-text-primary">{{ deletingSprint?.name }}</strong>? It will be moved to the Archive.
                </p>
                <div class="flex items-center justify-end gap-3">
                    <button @click="showDeleteSprintModal = false" class="btn-secondary">Cancel</button>
                    <button @click="confirmDeleteSprint" :disabled="deleteSprintForm.processing" class="px-3 py-1.5 rounded-sm text-xs transition-colors duration-150" style="font-weight:510; color:#DE350B; background:rgba(222,53,11,0.08); border:1px solid rgba(222,53,11,0.2);">Delete sprint</button>
                </div>
            </div>
        </Modal>

        <!-- Toast Notification -->
        <transition name="toast">
            <div v-if="toastMessage" class="fixed bottom-6 right-6 z-50 flex items-center gap-3 px-4 py-3 rounded-lg shadow-lg border transition-all"
                 style="background: #191A1B; border-color: rgba(222,53,11,0.2); max-width: 380px;">
                <div class="flex-shrink-0 flex items-center justify-center w-8 h-8 rounded-full"
                     style="background: rgba(222,53,11,0.08);">
                    <svg class="w-4 h-4" style="color: #DE350B;" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>
                <p class="text-text-primary" style="font-size: 13px; font-weight: 510; line-height: 1.4;">
                    {{ toastMessage }}
                </p>
            </div>
        </transition>
    </AuthenticatedLayout>
</template>

<style scoped>
.toast-enter-active,
.toast-leave-active {
  transition: all 0.3s ease;
}
.toast-enter-from,
.toast-leave-to {
  opacity: 0;
  transform: translateY(20px) scale(0.95);
}
</style>

<script setup>
import { ref, computed } from 'vue';
import { useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Modal from '@/Components/Modal.vue';
import SprintCard from '@/Components/SprintCard.vue';
import KanbanTaskCard from '@/Components/KanbanTaskCard.vue';
import TaskAssigneePicker from '@/Components/TaskAssigneePicker.vue';
import TaskCommentThread from '@/Components/TaskCommentThread.vue';
import TaskActivityLog from '@/Components/TaskActivityLog.vue';
import TaskTimeLog from '@/Components/TaskTimeLog.vue';
import { provide, reactive } from 'vue';

const props = defineProps({
    project: Object,
    availableUsers: { type: Array, default: () => [] },
    assignableUsers: { type: Array, default: () => [] },
    sprints: { type: Array, default: () => [] },
    backlogTasks: { type: Array, default: () => [] },
    cancelledTasks: { type: Array, default: () => [] },
});

const page = usePage();

const statusLabels = {
    todo: 'To Do',
    in_progress: 'In Progress',
    review: 'Review',
    done: 'Done',
    due: 'Due',
};

const formatDateFull = (dateStr) => {
    if (!dateStr) return '—';
    return new Date(dateStr).toLocaleDateString('en-GB', { day: 'numeric', month: 'long', year: 'numeric' });
};

const hoveredRow = ref(null);
const formatDate = (d) => d ? new Date(d).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' }) : '—';

// Permissions
const userProjectRole = computed(() => {
    const u = props.project?.users?.find(u => u.id === usePage().props.auth.user.id);
    return u?.pivot?.role;
});
const isAdmin = computed(() => 
    props.project?.owner?.id === parseInt(usePage().props.auth.user.id) || 
    usePage().props.auth.user.role === 'admin' ||
    userProjectRole.value === 'Project manager'
);
// Only role === 'admin' — used to guard irreversible destructive actions like project deletion
const isStrictAdmin = computed(() => usePage().props.auth.user.role === 'admin');
const canManageSprints = computed(() => isAdmin.value || userProjectRole.value === 'Sprint master');
// Archive (soft delete): Admin, PM, SM on project, or the task creator
const canArchiveTasksGlobal = computed(() => isStrictAdmin.value || ['Project manager', 'Sprint master'].includes(userProjectRole.value));

// Sprint categories
const activeSprints = computed(() => (props.sprints || []).filter(s => s.status === 'active'));
const plannedSprints = computed(() => (props.sprints || []).filter(s => s.status === 'planned'));
const pastSprints = computed(() => (props.sprints || []).filter(s => s.status === 'completed' || s.status === 'cancelled'));

const userInitials = (name = '') =>
    name
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part.charAt(0))
        .join('')
        .toUpperCase();

const taskPriorityStyle = (p) => ({
    critical: 'font-weight:510; background:rgba(222,53,11,0.12); color:#DE350B; border:1px solid rgba(222,53,11,0.2);',
    high: 'font-weight:510; background:rgba(255,153,31,0.12); color:#FF991F; border:1px solid rgba(255,153,31,0.2);',
    medium: 'font-weight:510; background:rgba(94,106,210,0.12); color:#828FFF; border:1px solid rgba(94,106,210,0.2);',
    low: 'font-weight:510; background:rgba(255,255,255,0.05); color:#D0D6E0; border:1px solid rgba(255,255,255,0.08);',
})[p] || '';

// ========== Sprint Creation ==========
const showCreateSprintModal = ref(false);
const sprintForm = useForm({
    name: '',
    date_start: '',
    date_end: '',
    status: 'planned',
    project_id: '',
    comment: '',
});

const openCreateSprint = () => {
    sprintForm.reset();
    sprintForm.project_id = props.project.id;
    showCreateSprintModal.value = true;
};

// Frontend overlap detection
const overlapWarning = computed(() => {
    if (!sprintForm.date_start || !sprintForm.date_end) return null;
    const newStart = new Date(sprintForm.date_start);
    const newEnd = new Date(sprintForm.date_end);
    if (newEnd < newStart) return null; // handled by dateOrderError

    for (const sprint of (props.sprints || [])) {
        if (sprint.status === 'cancelled') continue;
        const existStart = new Date(sprint.date_start);
        const existEnd = new Date(sprint.date_end);
        // Overlap: newStart <= existEnd AND newEnd >= existStart
        if (newStart <= existEnd && newEnd >= existStart) {
            return `Dates overlap with "${sprint.name}" (${formatDate(sprint.date_start)} – ${formatDate(sprint.date_end)}).`;
        }
    }
    return null;
});

const dateOrderError = computed(() => {
    if (!sprintForm.date_start || !sprintForm.date_end) return false;
    return new Date(sprintForm.date_end) < new Date(sprintForm.date_start);
});

const submitCreateSprint = () => {
    if (overlapWarning.value || dateOrderError.value) return;
    sprintForm.post('/sprints', {
        onSuccess: () => { showCreateSprintModal.value = false; sprintForm.reset(); },
    });
};

// ========== Edit Sprint ==========
const showEditSprintModal = ref(false);
const editingSprintId = ref(null);
const editSprintForm = useForm({ name: '', date_start: '', date_end: '', status: 'planned', comment: '' });

const openEditSprint = (sprint) => {
    editingSprintId.value = sprint.sprint_id;
    editSprintForm.name = sprint.name;
    editSprintForm.date_start = sprint.date_start;
    editSprintForm.date_end = sprint.date_end;
    editSprintForm.status = sprint.status;
    editSprintForm.comment = sprint.comment || '';
    showEditSprintModal.value = true;
};

const editDateOrderError = computed(() => {
    if (!editSprintForm.date_start || !editSprintForm.date_end) return false;
    return new Date(editSprintForm.date_end) < new Date(editSprintForm.date_start);
});

const editOverlapWarning = computed(() => {
    if (!editSprintForm.date_start || !editSprintForm.date_end) return null;
    const newStart = new Date(editSprintForm.date_start);
    const newEnd = new Date(editSprintForm.date_end);
    if (newEnd < newStart) return null;
    for (const s of (props.sprints || [])) {
        if (s.sprint_id === editingSprintId.value || s.status === 'cancelled') continue;
        const eS = new Date(s.date_start), eE = new Date(s.date_end);
        if (newStart <= eE && newEnd >= eS) return `Dates overlap with "${s.name}" (${formatDate(s.date_start)} – ${formatDate(s.date_end)}).`;
    }
    return null;
});

const submitEditSprint = () => {
    if (editDateOrderError.value || editOverlapWarning.value) return;
    editSprintForm.put(`/sprints/${editingSprintId.value}`, { onSuccess: () => { showEditSprintModal.value = false; } });
};

// Navigate to sprint page (for create-task action from card)
const navigateToSprint = (sprint) => { window.location.href = `/sprints/${sprint.sprint_id}`; };

// ========== Close Sprint ==========
const showCloseSprintModal = ref(false);
const closingSprint = ref(null);
const closeSprintForm = useForm({ status: 'completed' });
const openCloseSprint = (sprint) => { closingSprint.value = sprint; showCloseSprintModal.value = true; };
const confirmCloseSprint = () => {
    if (!closingSprint.value) return;
    closeSprintForm.put(`/sprints/${closingSprint.value.sprint_id}`, { onSuccess: () => { showCloseSprintModal.value = false; } });
};

// ========== Delete Sprint ==========
const showDeleteSprintModal = ref(false);
const deletingSprint = ref(null);
const deleteSprintForm = useForm({});
const openDeleteSprint = (sprint) => { deletingSprint.value = sprint; showDeleteSprintModal.value = true; };
const confirmDeleteSprint = () => {
    if (!deletingSprint.value) return;
    deleteSprintForm.delete(`/sprints/${deletingSprint.value.sprint_id}`, { onSuccess: () => { showDeleteSprintModal.value = false; } });
};

// ========== Delete Project ==========
const showDeleteProjectModal = ref(false);
const deleteProjectForm = useForm({});
const confirmDeleteProject = () => {
    deleteProjectForm.delete(`/projects/${props.project.id}`, { onSuccess: () => { showDeleteProjectModal.value = false; } });
};

// ========== Member Management ==========
const showAddUserModal = ref(false);
const addUserForm = useForm({ user_id: '', role: 'Developer' });
const submitAddUser = () => addUserForm.post(`/projects/${props.project.id}/users`, { onSuccess: () => { showAddUserModal.value = false; addUserForm.reset(); } });

const showEditRoleModal = ref(false);
const editingUser = ref(null);
const editRoleForm = useForm({ role: 'Developer' });
const openEditRole = (user) => { editingUser.value = user; editRoleForm.role = user.pivot.role; showEditRoleModal.value = true; };
const submitEditRole = () => editRoleForm.put(`/projects/${props.project.id}/users/${editingUser.value.id}`, { onSuccess: () => { showEditRoleModal.value = false; } });

const showRemoveUserModal = ref(false);
const removingUser = ref(null);
const removeUserForm = useForm({});
const openRemoveUser = (user) => { removingUser.value = user; showRemoveUserModal.value = true; };
const submitRemoveUser = () => removeUserForm.delete(`/projects/${props.project.id}/users/${removingUser.value.id}`, { onSuccess: () => { showRemoveUserModal.value = false; } });

import { usePage, router } from '@inertiajs/vue3';

// ========== Backlog Kanban Logic ==========
const allBacklogTasks = reactive(props.backlogTasks ? [...props.backlogTasks] : []);
const allCancelledTasks = reactive(props.cancelledTasks ? [...props.cancelledTasks] : []);

const dragOverColumn = ref(null);
const draggingTaskId = ref(null);

const toastMessage = ref('');
let toastTimeout = null;

const showToast = (message) => {
    toastMessage.value = message;
    if (toastTimeout) clearTimeout(toastTimeout);
    toastTimeout = setTimeout(() => {
        toastMessage.value = '';
    }, 3000);
};

provide('setDraggingTask', (id) => {
    draggingTaskId.value = id;
});

const onDragStart = (e, taskId) => {
    draggingTaskId.value = taskId;
    if (e.dataTransfer) {
        e.dataTransfer.effectAllowed = 'move';
        e.dataTransfer.setData('text/plain', String(taskId));
    }
};

const handleDropTaskToSprint = ({ taskId, sprintId }) => {
    if (!taskId || !sprintId) return;
    
    if (!canManageSprints.value) {
        showToast('Only Project Managers and Sprint Masters can move tasks between sprints.');
        draggingTaskId.value = null;
        return;
    }
    
    // Optimistic UI update: remove task from backlog array immediately
    let index = allBacklogTasks.findIndex(t => String(t.task_id) === String(taskId));
    if (index !== -1) {
        allBacklogTasks.splice(index, 1);
    }
    let cancelledIndex = allCancelledTasks.findIndex(t => String(t.task_id) === String(taskId));
    if (cancelledIndex !== -1) {
        allCancelledTasks.splice(cancelledIndex, 1);
    }

    router.patch(`/tasks/${taskId}/sprint`, {
        sprint_id: sprintId,
    }, {
        preserveScroll: true,
        preserveState: false,
    });
};

const handleDropTaskToBacklog = (e) => {
    if (draggingTaskId.value === null) return;
    
    if (!canManageSprints.value) {
        showToast('Only Project Managers and Sprint Masters can move tasks between sprints.');
        draggingTaskId.value = null;
        return;
    }
    
    const taskId = draggingTaskId.value;
    
    // We only care if it came from cancelled list
    let cancelledIndex = allCancelledTasks.findIndex(t => String(t.task_id) === String(taskId));
    if (cancelledIndex !== -1) {
        allCancelledTasks.splice(cancelledIndex, 1);
        
        router.patch(`/tasks/${taskId}/sprint`, {
            sprint_id: null,
        }, {
            preserveScroll: true,
            preserveState: false,
        });
    }
    
    draggingTaskId.value = null;
};

// Modals for tasks in Project view
const showCreateTaskModal = ref(false);
const taskForm = useForm({
    name: '',
    description: '',
    priority: 'medium',
    status: 'todo',
    task_type: null,
    story_points: null,
    estimated_time: null,
    deadline: '',
    assignees: [],
});

const submitCreateTask = () => {
    taskForm.transform((data) => ({
        ...data,
        deadline: data.deadline || null,
        story_points: data.story_points === '' ? null : data.story_points,
        estimated_time: data.estimated_time === '' ? null : data.estimated_time,
        assignees: (data.assignees || []).map((id) => Number(id)),
    })).post(`/projects/${props.project.id}/tasks`, {
        preserveScroll: true,
        preserveState: false,
        onSuccess: () => {
            taskForm.reset();
            taskForm.priority = 'medium';
            taskForm.status = 'todo';
            showCreateTaskModal.value = false;
        },
    });
};

const showViewTaskModal = ref(false);
const viewingTask = ref(null);
const highlightedCommentId = ref(null);
const activeViewTab = ref('details');

const openViewTask = (task, options = {}) => {
    viewingTask.value = task;
    highlightedCommentId.value = options.commentId ?? null;
    activeViewTab.value = 'details';
    showViewTaskModal.value = true;
};

const closeViewTaskModal = () => {
    showViewTaskModal.value = false;
    viewingTask.value = null;
    highlightedCommentId.value = null;
};

const openEditFromView = () => {
    if (!viewingTask.value) return;
    const task = viewingTask.value;
    closeViewTaskModal();
    openEditTask(task);
};

const onCommentAdded = (comment) => {
    if (viewingTask.value) {
        if (!viewingTask.value.comments) viewingTask.value.comments = [];
        viewingTask.value.comments.push(comment);
    }
};

const onCommentUpdated = (updatedComment) => {
    if (viewingTask.value && viewingTask.value.comments) {
        const idx = viewingTask.value.comments.findIndex(c => c.id === updatedComment.id);
        if (idx !== -1) {
            viewingTask.value.comments[idx] = updatedComment;
        }
    }
};

const onCommentDeleted = (commentId) => {
    if (viewingTask.value && viewingTask.value.comments) {
        viewingTask.value.comments = viewingTask.value.comments.filter(c => c.id !== commentId);
    }
};

const showEditTaskModal = ref(false);
const editingTask = ref(null);
const editTaskForm = useForm({
    name: '',
    description: '',
    priority: 'medium',
    status: 'todo',
    task_type: null,
    story_points: null,
    estimated_time: null,
    deadline: '',
    sprint_id: null,
    assignees: [],
    deadline_extension_reason: '',
});

const openEditTask = (task) => {
    editingTask.value = task;
    editTaskForm.name = task.name;
    editTaskForm.description = task.description || '';
    editTaskForm.priority = task.priority;
    editTaskForm.status = task.status;
    editTaskForm.task_type = task.task_type || null;
    editTaskForm.story_points = task.story_points;
    editTaskForm.estimated_time = task.estimated_time;
    editTaskForm.deadline = task.deadline || '';
    editTaskForm.sprint_id = task.sprint_id;
    editTaskForm.assignees = (task.assignees || []).map((assignee) => assignee.id);
    editTaskForm.deadline_extension_reason = '';
    showEditTaskModal.value = true;
};

const showCancelTaskModal = ref(false);
const cancelTaskForm = useForm({
    cancellation_reason: '',
});

const openCancelTask = () => {
    cancelTaskForm.cancellation_reason = '';
    showCancelTaskModal.value = true;
};

const submitCancelTask = () => {
    if (!editingTask.value) return;

    cancelTaskForm.transform((data) => ({
        status: 'cancelled',
        cancellation_reason: data.cancellation_reason,
    })).patch(`/tasks/${editingTask.value.task_id}/status`, {
        preserveScroll: true,
        preserveState: false,
        onSuccess: () => {
            showCancelTaskModal.value = false;
            showEditTaskModal.value = false;
        },
    });
};

const showDeadlineReasonField = computed(() => {
    if (!editingTask.value) return false;
    if (!editingTask.value.is_due) return false;
    const original = editingTask.value.deadline || '';
    const current = editTaskForm.deadline || '';
    return original !== current;
});

const isEditingDueTask = computed(() => {
    if (!editingTask.value) return false;
    if (!editingTask.value.is_due) return false;
    const original = editingTask.value.deadline || '';
    const current = editTaskForm.deadline || '';
    return original === current;
});

const submitEditTask = () => {
    if (!editingTask.value) return;

    editTaskForm.transform((data) => ({
        ...data,
        deadline: data.deadline || null,
        story_points: data.story_points === '' ? null : data.story_points,
        estimated_time: data.estimated_time === '' ? null : data.estimated_time,
        assignees: (data.assignees || []).map((id) => Number(id)),
        deadline_extension_reason: data.deadline_extension_reason || null,
    })).put(`/tasks/${editingTask.value.task_id}`, {
        preserveScroll: true,
        preserveState: false,
        onSuccess: () => {
            showEditTaskModal.value = false;
        },
    });
};

const showRemoveTaskModal = ref(false);
const removingTask = ref(null);
const removeTaskForm = useForm({});

const openRemoveTask = (task) => {
    removingTask.value = task;
    showRemoveTaskModal.value = true;
};

const confirmRemoveTask = () => {
    if (!removingTask.value) return;

    removeTaskForm.delete(`/tasks/${removingTask.value.task_id}`, {
        preserveScroll: true,
        preserveState: false,
        onSuccess: () => {
            showRemoveTaskModal.value = false;
            removingTask.value = null;
        },
    });
};

const showLogTimeModal = ref(false);
const loggingTask = ref(null);
const logTimeForm = useForm({
    hours: null,
    comment: '',
});

const openLogTimeModal = (task) => {
    loggingTask.value = task;
    logTimeForm.reset();
    logTimeForm.clearErrors();
    showLogTimeModal.value = true;
};

const submitLogTime = () => {
    if (!loggingTask.value) return;

    logTimeForm.post(`/tasks/${loggingTask.value.task_id}/log-time`, {
        preserveScroll: true,
        preserveState: false,
        onSuccess: () => {
            showLogTimeModal.value = false;
            loggingTask.value = null;
        },
    });
};

</script>
