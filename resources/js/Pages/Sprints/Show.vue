<template>
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-start justify-between">
                <div>
                    <Link :href="`/projects/${sprint.project_id}`"
                          class="text-text-tertiary hover:text-text-primary transition-colors duration-150 mb-1 inline-block"
                          style="font-size:13px; font-weight:510;">
                        ← Back to project
                    </Link>
                    <h1 class="text-text-primary" style="font-size:24px; font-weight:400;">{{ sprint.name }}</h1>
                    <div class="flex items-center gap-3 mt-1">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-pill text-xs" :style="sprintStatusStyle(sprint.status)">
                            {{ statusLabels[sprint.status] }}
                        </span>
                        <span class="text-text-tertiary" style="font-size:13px;">
                            {{ formatDateFull(sprint.date_start) }} → {{ formatDateFull(sprint.date_end) }}
                        </span>
                        <span v-if="sprint.comment" class="text-text-muted hidden lg:inline" style="font-size:13px;">
                            · {{ sprint.comment.length > 60 ? sprint.comment.slice(0, 60) + '…' : sprint.comment }}
                        </span>
                    </div>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <button @click="showCreateTaskModal = true" class="btn-primary" data-cy="new-task-btn">+ New task</button>
                    <button v-if="canManageSprints" @click="openSprintSettings" class="btn-secondary">Settings</button>
                    <button v-if="canManageSprints && sprint.status === 'active'" @click="showCloseSprintModal = true"
                            class="px-3 py-2 rounded-sm text-sm transition-colors"
                            style="font-weight:510; color:#FF991F; background:rgba(255,153,31,0.08); border:1px solid rgba(255,153,31,0.2);">
                        Close sprint
                    </button>
                </div>
            </div>
        </template>

        <div class="py-6 px-4 sm:px-6 lg:px-8">
            <div v-if="$page.props.flash?.status" class="max-w-7xl mx-auto mb-4 px-4 py-3 rounded-md text-sm"
                 style="background:rgba(16,185,129,0.1); color:#10B981; border:1px solid rgba(16,185,129,0.2);">
                {{ $page.props.flash.status }}
            </div>

            <div class="max-w-7xl mx-auto mb-6 grid grid-cols-2 sm:grid-cols-4 gap-4">
                <div class="rounded-xl px-5 py-4" style="background:#191A1B; border:1px solid rgba(255,255,255,0.08);">
                    <p class="text-text-muted mb-0.5" style="font-size:11px; font-weight:510; text-transform:uppercase; letter-spacing:0.05em;">Total tasks</p>
                    <p class="text-text-primary font-mono" style="font-size:22px; font-weight:400;">{{ allTasks.length }}</p>
                </div>
                <div class="rounded-xl px-5 py-4" style="background:#191A1B; border:1px solid rgba(255,255,255,0.08);">
                    <p class="text-text-muted mb-0.5" style="font-size:11px; font-weight:510; text-transform:uppercase; letter-spacing:0.05em;">Done</p>
                    <p class="font-mono" style="font-size:22px; font-weight:400; color:#10B981;">{{ doneTasks }}</p>
                </div>
                <div class="rounded-xl px-5 py-4" style="background:#191A1B; border:1px solid rgba(255,255,255,0.08);">
                    <p class="text-text-muted mb-0.5" style="font-size:11px; font-weight:510; text-transform:uppercase; letter-spacing:0.05em;">Unfinished</p>
                    <p class="text-text-primary font-mono" style="font-size:22px; font-weight:400;">{{ allTasks.length - doneTasks }}</p>
                </div>
                <div class="rounded-xl px-5 py-4" style="background:#191A1B; border:1px solid rgba(255,255,255,0.08);">
                    <p class="text-text-muted mb-0.5" style="font-size:11px; font-weight:510; text-transform:uppercase; letter-spacing:0.05em;">Story points</p>
                    <p class="text-text-primary font-mono" style="font-size:22px; font-weight:400;">{{ totalPoints }}</p>
                </div>
            </div>

            <div class="max-w-7xl mx-auto mb-6">
                <div class="h-1.5 w-full rounded-full overflow-hidden" style="background:rgba(255,255,255,0.06);">
                    <div class="h-full rounded-full transition-all duration-500"
                         :style="`width:${progressPercent}%; background:#10B981;`"></div>
                </div>
                <p class="mt-1.5 text-text-muted text-right" style="font-size:11px;">{{ progressPercent }}% complete</p>
            </div>

            <!-- Backlog Drop Zone -->
            <div class="max-w-7xl mx-auto mb-4 transition-all duration-200"
                 :class="{ 'opacity-100 h-24': draggingTaskId, 'opacity-0 h-0 overflow-hidden': !draggingTaskId }">
                <div class="h-full w-full rounded-xl flex items-center justify-center border-2 border-dashed transition-colors"
                     :class="dragOverBacklog ? 'border-indigo-500/50 bg-indigo-500/10' : 'border-white/10 bg-[#191A1B]'"
                     @dragover.prevent="dragOverBacklog = true"
                     @dragleave="dragOverBacklog = false"
                     @drop.prevent="onDropToBacklog">
                    <p class="text-text-secondary" style="font-size: 14px; font-weight: 510;">
                        <span class="mr-2 opacity-70"></span> Drop here to return task to Backlog
                    </p>
                </div>
            </div>

            <div class="max-w-7xl mx-auto">
                <div class="flex gap-4 overflow-x-auto pb-4" style="min-height:calc(100vh - 380px);">
                    <div v-for="col in columns" :key="col.key"
                         class="flex-shrink-0 flex flex-col rounded-xl transition-colors duration-100"
                         :data-cy="`kanban-col-${col.key}`"
                         :style="dragOverColumn === col.key
                             ? 'width:300px; background:#191A1B; border:2px dashed rgba(113,112,255,0.4);'
                             : 'width:300px; background:#0F1011; border:1px solid rgba(255,255,255,0.05);'"
                         @dragover.prevent="onDragOver(col.key)"
                         @dragleave="onDragLeave"
                         @drop.prevent="onDrop(col.key)">

                        <div class="px-4 py-3 flex items-center justify-between"
                             style="border-bottom:1px solid rgba(255,255,255,0.05);">
                            <div class="flex items-center gap-2">
                                <div class="w-2 h-2 rounded-full" :style="`background:${col.color};`"></div>
                                <span class="text-text-secondary" style="font-size:13px; font-weight:510;">{{ col.label }}</span>
                                <span class="px-1.5 py-0.5 rounded text-text-muted font-mono"
                                      style="font-size:10px; background:rgba(255,255,255,0.05);">
                                    {{ getTasksForColumn(col.key).length }}
                                </span>
                            </div>
                        </div>

                        <div class="flex-1 p-3 space-y-3 overflow-y-auto">
                            <KanbanTaskCard
                                v-for="task in getTasksForColumn(col.key)"
                                :key="task.task_id"
                                :task="task"
                                :can-delete="canArchiveTasks || task.created_by === page.props.auth.user.id"
                                @view="openViewTask"
                                @edit="openEditTask"
                                @remove="openRemoveTask"
                                @log-time="openLogTimeModal"
                            />
                            <div v-if="getTasksForColumn(col.key).length === 0"
                                 class="flex flex-col items-center justify-center py-10 text-center rounded-lg"
                                 style="border:1px dashed rgba(255,255,255,0.06);">
                                <p class="text-text-muted" style="font-size:12px;">Drop tasks here</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <Modal :show="showSettingsModal" @close="showSettingsModal = false" max-width="lg">
            <div class="px-6 py-5" style="border-bottom:1px solid rgba(255,255,255,0.06);">
                <h3 class="text-text-primary" style="font-size:16px; font-weight:590;">Sprint settings</h3>
                <p class="mt-0.5 text-text-tertiary" style="font-size:13px;">Edit details for "{{ settingsForm.name }}"</p>
            </div>
            <form @submit.prevent="submitSettings" class="px-6 py-5 space-y-4">
                <div>
                    <label class="block mb-1.5 text-text-secondary" style="font-size:13px; font-weight:510;">Sprint name</label>
                    <input type="text" v-model="settingsForm.name" required maxlength="100" class="form-input-dark w-full" />
                    <p v-if="settingsForm.errors.name" class="mt-1.5 text-xs" style="color:#DE350B;">{{ settingsForm.errors.name }}</p>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block mb-1.5 text-text-secondary" style="font-size:13px; font-weight:510;">Start date</label>
                        <input type="date" v-model="settingsForm.date_start" required class="form-input-dark w-full" />
                    </div>
                    <div>
                        <label class="block mb-1.5 text-text-secondary" style="font-size:13px; font-weight:510;">End date</label>
                        <input type="date" v-model="settingsForm.date_end" required class="form-input-dark w-full" :min="settingsForm.date_start || undefined" />
                    </div>
                </div>
                <div v-if="settingsDateOrderError" class="px-3 py-2 rounded-md text-sm" style="background:rgba(222,53,11,0.08); color:#DE350B; border:1px solid rgba(222,53,11,0.2);">
                    End date must be on or after start date.
                </div>
                <div>
                    <label class="block mb-1.5 text-text-secondary" style="font-size:13px; font-weight:510;">Status</label>
                    <select v-model="settingsForm.status" required class="form-input-dark w-full">
                        <option value="planned">Planned</option>
                        <option value="active">Active</option>
                        <option value="completed">Completed</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                </div>
                <div>
                    <label class="block mb-1.5 text-text-secondary" style="font-size:13px; font-weight:510;">Comment <span class="text-text-muted font-normal">(optional)</span></label>
                    <textarea v-model="settingsForm.comment" rows="3" class="form-input-dark w-full resize-none" />
                </div>
                <div class="flex items-center justify-end gap-3 pt-2">
                    <button type="button" @click="showSettingsModal = false" class="btn-secondary">Cancel</button>
                    <button type="submit" :disabled="settingsForm.processing || settingsDateOrderError" class="btn-primary">Save changes</button>
                </div>
            </form>
        </Modal>

        <Modal :show="showCreateTaskModal" @close="showCreateTaskModal = false" max-width="lg">
            <div class="px-6 py-5" style="border-bottom:1px solid rgba(255,255,255,0.06);">
                <h3 class="text-text-primary" style="font-size:16px; font-weight:590;">New task</h3>
            </div>
            <form @submit.prevent="submitCreateTask" class="px-6 py-5 space-y-4">
                <div>
                    <label class="block mb-1.5 text-text-secondary" style="font-size:13px; font-weight:510;">Task name</label>
                    <input type="text" v-model="taskForm.name" required maxlength="150" class="form-input-dark w-full" placeholder="Task name" data-cy="task-name-input" />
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
                        <p v-if="taskForm.errors.status" class="mt-1.5 text-xs" style="color:#DE350B;">{{ taskForm.errors.status }}</p>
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
                        <p v-if="taskForm.errors.estimated_time" class="mt-1.5 text-xs" style="color:#DE350B;">{{ taskForm.errors.estimated_time }}</p>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block mb-1.5 text-text-secondary" style="font-size:13px; font-weight:510;">Deadline <span class="text-text-muted font-normal">(optional)</span></label>
                        <input type="date" v-model="taskForm.deadline" class="form-input-dark w-full" />
                        <p v-if="taskForm.errors.deadline" class="mt-1.5 text-xs" style="color:#DE350B;">{{ taskForm.errors.deadline }}</p>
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
                    <button type="submit" :disabled="taskForm.processing || !taskForm.name" class="btn-primary" data-cy="create-task-submit-btn">Create task</button>
                </div>
            </form>
        </Modal>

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
                                <span class="inline-flex items-center px-2 py-0.5 rounded-pill text-xs shrink-0" :style="assigneeRoleStyle(assignee)">
                                    {{ assigneeProjectRole(assignee) }}
                                </span>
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
                            <option :value="sprint.sprint_id">{{ sprint.name }}</option>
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
                    <button v-if="canCancelTasks" type="button" @click="openCancelTask" class="px-3 py-1.5 rounded-sm text-xs transition-colors duration-150" style="font-weight:510; color:#DE350B; background:rgba(222,53,11,0.08); border:1px solid rgba(222,53,11,0.2);">Cancel task</button>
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
                    <p class="text-xs" style="color: #DE350B; font-weight: 510;">⚠ This will remove the task from the sprint and move it to the Cancelled tasks list.</p>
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

        <Modal :show="showRemoveTaskModal" @close="showRemoveTaskModal = false">
            <div class="px-6 py-5" style="border-bottom:1px solid rgba(255,255,255,0.06);">
                <h3 class="text-text-primary" style="font-size:16px; font-weight:590;">Remove task</h3>
            </div>
            <div class="px-6 py-5">
                <p class="text-text-secondary mb-5" style="font-size:14px;">
                    Remove <strong class="text-text-primary">{{ removingTask?.name }}</strong> from this sprint?
                </p>
                <div class="flex items-center justify-end gap-3">
                    <button @click="showRemoveTaskModal = false" class="btn-secondary">Cancel</button>
                    <button @click="confirmRemoveTask" class="btn-danger">Remove</button>
                </div>
            </div>
        </Modal>

        <Modal :show="showCloseSprintModal" @close="showCloseSprintModal = false">
            <div class="px-6 py-5" style="border-bottom:1px solid rgba(255,255,255,0.06);">
                <h3 class="text-text-primary" style="font-size:16px; font-weight:590;">Close sprint</h3>
            </div>
            <div class="px-6 py-5 space-y-4">
                <p class="text-text-secondary" style="font-size:14px;">
                    You are about to close <strong class="text-text-primary">{{ sprint.name }}</strong>.
                </p>
                <div v-if="unfinishedCount > 0"
                     class="px-3 py-2.5 rounded-md text-sm flex items-start gap-2"
                     style="background:rgba(255,153,31,0.08); color:#FF991F; border:1px solid rgba(255,153,31,0.2);">
                    <svg class="w-4 h-4 shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                    <span>There {{ unfinishedCount === 1 ? 'is' : 'are' }} <strong>{{ unfinishedCount }}</strong> unfinished task{{ unfinishedCount !== 1 ? 's' : '' }}. They will remain in their current status and must be manually reassigned to a new sprint or backlog.</span>
                </div>
                <div class="flex items-center justify-end gap-3 pt-2">
                    <button @click="showCloseSprintModal = false" class="btn-secondary">Cancel</button>
                    <button @click="confirmCloseSprint" class="px-4 py-2 rounded-sm text-sm text-white transition-colors"
                            style="font-weight:510; background:#FF991F;">
                        Close sprint
                    </button>
                </div>
            </div>
        </Modal>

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
import { ref, reactive, computed, provide, onMounted, watch } from 'vue';
import { Link, useForm, router, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Modal from '@/Components/Modal.vue';
import KanbanTaskCard from '@/Components/KanbanTaskCard.vue';
import TaskAssigneePicker from '@/Components/TaskAssigneePicker.vue';
import TaskCommentThread from '@/Components/TaskCommentThread.vue';
import TaskActivityLog from '@/Components/TaskActivityLog.vue';
import TaskTimeLog from '@/Components/TaskTimeLog.vue';

const props = defineProps({
    sprint: { type: Object, required: true },
    tasks: { type: Array, default: () => [] },
    assignableUsers: { type: Array, default: () => [] },
});
const page = usePage();

const isAdmin = computed(() => {
    return props.sprint.project?.owner_id === parseInt(page.props.auth.user.id) || page.props.auth.user.role === 'admin';
});

// Strictly role-based admin (for task delete button visibility)
const isStrictAdmin = computed(() => page.props.auth.user.role === 'admin');

const userProjectRole = computed(() => {
    const u = props.sprint.project?.users?.find(u => u.id === page.props.auth.user.id);
    return u?.pivot?.role;
});

const canManageSprints = computed(() => isAdmin.value || userProjectRole.value === 'Sprint master');

const canCancelTasks = computed(() => {
    return isAdmin.value || ['Sprint master', 'Project manager'].includes(userProjectRole.value);
});

// Archive (soft delete): Admin, PM, SM on project, or the task creator (creator check is per-task in template)
const canArchiveTasks = computed(() => {
    return isStrictAdmin.value || ['Sprint master', 'Project manager'].includes(userProjectRole.value);
});

const formatDateFull = (d) => d ? new Date(d).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' }) : '—';
const userInitials = (name = '') =>
    name
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part.charAt(0))
        .join('')
        .toUpperCase();

const assigneeProjectRole = (assignee) => {
    const matchingUser = props.assignableUsers.find((user) => user.id === assignee.id);
    return matchingUser?.project_role || 'Assigned';
};

const assigneeRoleStyle = (assignee) => ({
    Owner: 'font-weight:510; background:rgba(255,153,31,0.12); color:#FF991F; border:1px solid rgba(255,153,31,0.2);',
    'Sprint master': 'font-weight:510; background:rgba(94,106,210,0.12); color:#828FFF; border:1px solid rgba(94,106,210,0.2);',
    Developer: 'font-weight:510; background:rgba(255,255,255,0.05); color:#D0D6E0; border:1px solid rgba(255,255,255,0.08);',
    Assigned: 'font-weight:510; background:rgba(255,255,255,0.05); color:#D0D6E0; border:1px solid rgba(255,255,255,0.08);',
})[assigneeProjectRole(assignee)] || 'font-weight:510; background:rgba(255,255,255,0.05); color:#D0D6E0; border:1px solid rgba(255,255,255,0.08);';

const statusLabels = {
    planned: 'Planned',
    active: 'Active',
    completed: 'Completed',
    cancelled: 'Cancelled',
    todo: 'To Do',
    in_progress: 'In Progress',
    review: 'Review',
    done: 'Done',
};

const sprintStatusStyle = (s) => ({
    planned: 'font-weight:510; background:rgba(94,106,210,0.12); color:#828FFF; border:1px solid rgba(94,106,210,0.2);',
    active: 'font-weight:510; background:rgba(16,185,129,0.12); color:#10B981; border:1px solid rgba(16,185,129,0.2);',
    completed: 'font-weight:510; background:rgba(255,255,255,0.05); color:#D0D6E0; border:1px solid rgba(255,255,255,0.08);',
    cancelled: 'font-weight:510; background:rgba(222,53,11,0.08); color:#DE350B; border:1px solid rgba(222,53,11,0.2);',
})[s] || '';

const taskPriorityStyle = (p) => ({
    critical: 'font-weight:510; background:rgba(222,53,11,0.12); color:#DE350B; border:1px solid rgba(222,53,11,0.2);',
    high: 'font-weight:510; background:rgba(255,153,31,0.12); color:#FF991F; border:1px solid rgba(255,153,31,0.2);',
    medium: 'font-weight:510; background:rgba(94,106,210,0.12); color:#828FFF; border:1px solid rgba(94,106,210,0.2);',
    low: 'font-weight:510; background:rgba(255,255,255,0.05); color:#D0D6E0; border:1px solid rgba(255,255,255,0.08);',
})[p] || '';

const allTasks = reactive(props.tasks ? [...props.tasks] : []);
const highlightedCommentId = ref(null);

const columns = [
    { key: 'todo', label: 'To Do', color: '#8A8F98' },
    { key: 'in_progress', label: 'In Progress', color: '#5E6AD2' },
    { key: 'review', label: 'Review', color: '#FF991F' },
    { key: 'done', label: 'Done', color: '#10B981' },
];

const getTasksForColumn = (status) => allTasks.filter(t => t.status === status);
const doneTasks = computed(() => allTasks.filter(t => t.status === 'done').length);
const unfinishedCount = computed(() => allTasks.filter(t => t.status !== 'done').length);
const totalPoints = computed(() => allTasks.reduce((sum, task) => sum + (task.story_points || 0), 0));
const progressPercent = computed(() => allTasks.length === 0 ? 0 : Math.round((doneTasks.value / allTasks.length) * 100));

const dragOverColumn = ref(null);
const draggingTaskId = ref(null);
const dragOverBacklog = ref(false);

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

const onDragOver = (colKey) => {
    dragOverColumn.value = colKey;
};

const onDragLeave = () => {
    dragOverColumn.value = null;
};

const onDrop = (colKey) => {
    dragOverColumn.value = null;

    if (draggingTaskId.value === null) return;

    const task = allTasks.find(t => t.task_id === draggingTaskId.value);

    if (!task || task.status === colKey) {
        draggingTaskId.value = null;
        return;
    }

    const oldStatus = task.status;
    task.status = colKey;

    router.patch(`/tasks/${task.task_id}/status`, {
        status: colKey,
    }, {
        preserveScroll: true,
        preserveState: false,
        onError: () => {
            task.status = oldStatus;
        },
    });

    draggingTaskId.value = null;
};

const onDropToBacklog = () => {
    dragOverBacklog.value = false;
    
    if (draggingTaskId.value === null) return;
    
    if (!canManageSprints.value) {
        showToast('Only Project Managers and Sprint Masters can move tasks between sprints.');
        draggingTaskId.value = null;
        return;
    }
    
    const task = allTasks.find(t => t.task_id === draggingTaskId.value);
    if (!task) return;

    router.patch(`/tasks/${task.task_id}/sprint`, {
        sprint_id: null,
    }, {
        preserveScroll: true,
        preserveState: false,
    });
    
    draggingTaskId.value = null;
};

const showSettingsModal = ref(false);
const settingsForm = useForm({
    name: '',
    date_start: '',
    date_end: '',
    status: '',
    comment: '',
});

const openSprintSettings = () => {
    settingsForm.name = props.sprint.name;
    settingsForm.date_start = props.sprint.date_start;
    settingsForm.date_end = props.sprint.date_end;
    settingsForm.status = props.sprint.status;
    settingsForm.comment = props.sprint.comment || '';
    showSettingsModal.value = true;
};

const settingsDateOrderError = computed(() => {
    if (!settingsForm.date_start || !settingsForm.date_end) return false;
    return new Date(settingsForm.date_end) < new Date(settingsForm.date_start);
});

const submitSettings = () => {
    if (settingsDateOrderError.value) return;

    settingsForm.put(`/sprints/${props.sprint.sprint_id}`, {
        onSuccess: () => {
            showSettingsModal.value = false;
        },
    });
};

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
    })).post(`/sprints/${props.sprint.sprint_id}/tasks`, {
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
const activeViewTab = ref('details');

const clearTaskQueryParams = () => {
    if (typeof window === 'undefined') return;

    const url = new URL(window.location.href);
    if (!url.searchParams.has('task') && !url.searchParams.has('comment')) return;

    url.searchParams.delete('task');
    url.searchParams.delete('comment');
    window.history.replaceState({}, '', `${url.pathname}${url.search}${url.hash}`);
};

const openViewTask = (task, options = {}) => {
    viewingTask.value = task;
    highlightedCommentId.value = options.commentId ?? null;
    activeViewTab.value = 'details';
    showViewTaskModal.value = true;
};

const closeViewTaskModal = (options = {}) => {
    showViewTaskModal.value = false;
    viewingTask.value = null;
    highlightedCommentId.value = null;

    if (options.clearQuery !== false) {
        clearTaskQueryParams();
    }
};

const syncViewTaskFromQuery = () => {
    if (typeof window === 'undefined') return;

    const url = new URL(window.location.href);
    const taskId = Number(url.searchParams.get('task'));
    const commentIdParam = url.searchParams.get('comment');
    const commentId = commentIdParam ? Number(commentIdParam) : null;

    if (!taskId || Number.isNaN(taskId)) return;

    const task = allTasks.find((candidate) => Number(candidate.task_id) === taskId);
    if (!task) return;

    openViewTask(task, {
        commentId: commentId && !Number.isNaN(commentId) ? commentId : null,
    });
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
    // Show if deadline was changed from the original
    const original = editingTask.value.deadline || '';
    const current = editTaskForm.deadline || '';
    return original !== current;
});

const isEditingDueTask = computed(() => {
    if (!editingTask.value) return false;
    if (!editingTask.value.is_due) return false;
    // Locked until deadline is changed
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

const showCloseSprintModal = ref(false);
const closeSprintForm = useForm({ status: 'completed' });

const confirmCloseSprint = () => {
    closeSprintForm.put(`/sprints/${props.sprint.sprint_id}`, {
        onSuccess: () => {
            showCloseSprintModal.value = false;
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

onMounted(() => {
    syncViewTaskFromQuery();
});

watch(() => page.url, () => {
    syncViewTaskFromQuery();
});
</script>
