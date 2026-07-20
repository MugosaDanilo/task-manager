<template>
    <div>
        <div class="flex items-center justify-between gap-3 mb-1.5">
            <label class="block text-text-secondary" style="font-size:13px; font-weight:510;">
                Assignees <span class="text-text-muted font-normal">(optional)</span>
            </label>
            <span class="px-2 py-0.5 rounded-pill text-text-tertiary font-mono" style="font-size:11px; background:rgba(255,255,255,0.05);">
                {{ selectedUsers.length }}
            </span>
        </div>

        <div class="rounded-xl p-3 space-y-3" style="background:#191A1B; border:1px solid rgba(255,255,255,0.08);">
            <p class="text-text-tertiary" style="font-size:12px; line-height:1.5;">
                Choose who owns this task. Newly assigned teammates will receive the existing assignment notification.
            </p>

            <div v-if="selectedUsers.length" class="flex flex-wrap gap-2">
                <button
                    v-for="user in selectedUsers"
                    :key="`selected-${user.id}`"
                    type="button"
                    class="inline-flex items-center gap-2 px-2.5 py-1 rounded-pill transition-colors"
                    style="background:rgba(94,106,210,0.12); border:1px solid rgba(94,106,210,0.2);"
                    @click="toggleUser(user.id)"
                >
                    <span class="w-5 h-5 rounded-full flex items-center justify-center text-white" style="background:#5E6AD2; font-size:10px; font-weight:590;">
                        {{ userInitials(user.name) }}
                    </span>
                    <span class="text-text-primary" style="font-size:12px; font-weight:510;">{{ user.name }}</span>
                    <span class="text-text-muted" style="font-size:12px;">x</span>
                </button>
            </div>
            <p v-else class="text-text-muted" style="font-size:12px;">
                No one assigned yet.
            </p>

            <div v-if="users.length" class="space-y-2">
                <button
                    v-for="user in users"
                    :key="user.id"
                    type="button"
                    class="w-full text-left rounded-lg px-3 py-2.5 transition-colors duration-150"
                    :style="selectedIdSet.has(user.id)
                        ? 'background:rgba(94,106,210,0.12); border:1px solid rgba(94,106,210,0.24);'
                        : 'background:rgba(255,255,255,0.03); border:1px solid rgba(255,255,255,0.05);'"
                    :data-cy="`task-assignee-option-${user.id}`"
                    @click="toggleUser(user.id)"
                >
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-8 h-8 rounded-full flex items-center justify-center text-white shrink-0" style="background:#5E6AD2; font-size:11px; font-weight:590;">
                                {{ userInitials(user.name) }}
                            </div>
                            <div class="min-w-0">
                                <p class="text-text-primary truncate" style="font-size:13px; font-weight:510;">{{ user.name }}</p>
                                <p class="text-text-tertiary truncate" style="font-size:12px;">{{ user.email }}</p>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-pill text-xs" :style="projectRoleStyle(user.project_role)">
                                {{ user.project_role }}
                            </span>
                            <span
                                class="w-5 h-5 rounded-full flex items-center justify-center transition-colors"
                                :style="selectedIdSet.has(user.id)
                                    ? 'background:#5E6AD2; color:#F7F8F8;'
                                    : 'background:rgba(255,255,255,0.05); color:#8A8F98;'"
                            >
                                {{ selectedIdSet.has(user.id) ? '-' : '+' }}
                            </span>
                        </div>
                    </div>
                </button>
            </div>
            <p v-else class="text-text-muted" style="font-size:12px;">
                No project members are available to assign yet.
            </p>
        </div>

        <p v-if="error" class="mt-1.5 text-xs" style="color:#DE350B;">{{ error }}</p>
    </div>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
    modelValue: { type: Array, default: () => [] },
    users: { type: Array, default: () => [] },
    error: { type: String, default: '' },
});

const emit = defineEmits(['update:modelValue']);

const normalizedSelectedIds = computed(() => props.modelValue.map((id) => Number(id)));
const selectedIdSet = computed(() => new Set(normalizedSelectedIds.value));

const selectedUsers = computed(() =>
    props.users.filter((user) => selectedIdSet.value.has(user.id))
);

const toggleUser = (userId) => {
    const normalizedUserId = Number(userId);
    const nextSelection = selectedIdSet.value.has(normalizedUserId)
        ? normalizedSelectedIds.value.filter((id) => id !== normalizedUserId)
        : [...normalizedSelectedIds.value, normalizedUserId];

    emit('update:modelValue', nextSelection);
};

const userInitials = (name = '') =>
    name
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part.charAt(0))
        .join('')
        .toUpperCase();

const projectRoleStyle = (role) => ({
    Owner: 'font-weight:510; background:rgba(255,153,31,0.12); color:#FF991F; border:1px solid rgba(255,153,31,0.2);',
    'Sprint master': 'font-weight:510; background:rgba(94,106,210,0.12); color:#828FFF; border:1px solid rgba(94,106,210,0.2);',
    Developer: 'font-weight:510; background:rgba(255,255,255,0.05); color:#D0D6E0; border:1px solid rgba(255,255,255,0.08);',
})[role] || 'font-weight:510; background:rgba(255,255,255,0.05); color:#D0D6E0; border:1px solid rgba(255,255,255,0.08);';
</script>
