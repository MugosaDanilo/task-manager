<template>
    <div ref="root" class="relative">
        <button
            type="button"
            class="relative flex items-center justify-center w-10 h-10 rounded-sm text-text-secondary hover:text-text-primary transition-colors duration-150"
            style="border:1px solid rgba(255,255,255,0.08); background:rgba(255,255,255,0.02);"
            aria-label="Notifications"
            @click="toggleDropdown"
        >
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
            </svg>
            <span
                v-if="hasUnread"
                class="absolute top-2 right-2 w-2.5 h-2.5 rounded-full"
                style="background:#DE350B; box-shadow:0 0 0 2px #0F1011;"
            ></span>
        </button>

        <Transition
            enter-active-class="transition ease-out duration-100"
            enter-from-class="opacity-0 scale-95"
            enter-to-class="opacity-100 scale-100"
            leave-active-class="transition ease-in duration-75"
            leave-from-class="opacity-100 scale-100"
            leave-to-class="opacity-0 scale-95"
        >
            <div
                v-show="showingDropdown"
                class="absolute right-0 mt-2 w-[22rem] rounded-xl overflow-hidden z-50 origin-top-right"
                style="background:#191A1B; border:1px solid rgba(255,255,255,0.08);"
            >
                <div class="px-4 py-3 flex items-center justify-between" style="border-bottom:1px solid rgba(255,255,255,0.05);">
                    <div>
                        <h3 class="text-text-primary" style="font-size:13px; font-weight:590;">Notifications</h3>
                        <p class="text-text-tertiary" style="font-size:12px;">Recent task activity for you</p>
                    </div>
                    <span class="px-2 py-0.5 rounded-pill text-text-tertiary font-mono" style="font-size:11px; background:rgba(255,255,255,0.05);">
                        {{ notifications.length }}
                    </span>
                </div>

                <div v-if="isLoading" class="px-4 py-8 text-center text-text-tertiary" style="font-size:12px;">
                    Loading notifications...
                </div>

                <div v-else-if="error" class="px-4 py-8 text-center">
                    <p class="text-text-secondary" style="font-size:12px;">Could not load notifications.</p>
                    <button
                        type="button"
                        class="mt-3 px-3 py-1.5 rounded-sm text-xs text-text-primary transition-colors"
                        style="font-weight:510; background:rgba(255,255,255,0.05); border:1px solid rgba(255,255,255,0.08);"
                        @click="fetchNotifications"
                    >
                        Try again
                    </button>
                </div>

                <div v-else-if="notifications.length === 0" class="px-4 py-8 text-center">
                    <div class="w-10 h-10 mx-auto mb-3 rounded-full flex items-center justify-center" style="background:rgba(255,255,255,0.04);">
                        <svg class="w-5 h-5 text-text-muted" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                        </svg>
                    </div>
                    <p class="text-text-secondary" style="font-size:13px; font-weight:510;">No new notifications</p>
                    <p class="mt-1 text-text-tertiary" style="font-size:12px;">Assignments and comments will show up here.</p>
                </div>

                <div v-else class="max-h-[24rem] overflow-y-auto">
                    <button
                        v-for="notification in notifications"
                        :key="notification.id"
                        type="button"
                        class="w-full px-4 py-3 text-left transition-colors duration-100"
                        style="border-bottom:1px solid rgba(255,255,255,0.05);"
                        @click="openNotification(notification)"
                    >
                        <div class="flex items-start gap-3">
                            <div
                                class="w-8 h-8 rounded-full flex items-center justify-center shrink-0"
                                :style="notificationAccentStyle(notification.kind)"
                            >
                                <svg v-if="notification.kind === 'task_comment'" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h8m-8 4h5m7 6l-3.5-3.5H6a2 2 0 01-2-2V6a2 2 0 012-2h12a2 2 0 012 2v8.5a2 2 0 01-2 2H15.5L12 20z" />
                                </svg>
                                <svg v-else class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>

                            <div class="min-w-0 flex-1">
                                <div class="flex items-center justify-between gap-3">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-pill text-xs shrink-0" :style="notificationPillStyle(notification.kind)">
                                        {{ notification.kind === 'task_comment' ? 'Comment' : 'Assignment' }}
                                    </span>
                                    <span class="text-text-muted shrink-0" style="font-size:11px;">
                                        {{ formatTimestamp(notification.created_at) }}
                                    </span>
                                </div>
                                <p class="mt-1 text-text-secondary" style="font-size:13px; line-height:1.5;">
                                    {{ notification.message }}
                                </p>
                            </div>
                        </div>
                    </button>
                </div>
            </div>
        </Transition>
    </div>
</template>

<script setup>
import axios from 'axios';
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { router } from '@inertiajs/vue3';

const root = ref(null);
const showingDropdown = ref(false);
const notifications = ref([]);
const isLoading = ref(false);
const error = ref(false);

const hasUnread = computed(() => notifications.value.length > 0);

const fetchNotifications = async () => {
    isLoading.value = true;
    error.value = false;

    try {
        const response = await axios.get('/api/notifications');
        notifications.value = response.data.notifications || [];
    } catch (err) {
        error.value = true;
    } finally {
        isLoading.value = false;
    }
};

const toggleDropdown = () => {
    showingDropdown.value = !showingDropdown.value;
};

const closeDropdown = () => {
    showingDropdown.value = false;
};

const openNotification = (notification) => {
    notifications.value = notifications.value.filter((item) => item.id !== notification.id);
    closeDropdown();

    void axios.delete(`/api/notifications/${notification.id}`).catch(() => {
        void fetchNotifications();
    });

    router.visit(notification.destination_url || '/', {
        preserveScroll: false,
        preserveState: false,
    });
};

const formatTimestamp = (timestamp) => {
    if (!timestamp) return '';

    const date = new Date(timestamp);
    const diffInMinutes = Math.round((Date.now() - date.getTime()) / 60000);

    if (diffInMinutes < 1) return 'Just now';
    if (diffInMinutes < 60) return `${diffInMinutes}m ago`;

    const diffInHours = Math.round(diffInMinutes / 60);
    if (diffInHours < 24) return `${diffInHours}h ago`;

    return date.toLocaleDateString('en-GB', { day: 'numeric', month: 'short' });
};

const notificationAccentStyle = (kind) => ({
    task_comment: 'background:rgba(255,153,31,0.12); color:#FF991F; border:1px solid rgba(255,153,31,0.2);',
    task_assigned: 'background:rgba(94,106,210,0.12); color:#828FFF; border:1px solid rgba(94,106,210,0.2);',
})[kind] || 'background:rgba(255,255,255,0.05); color:#D0D6E0; border:1px solid rgba(255,255,255,0.08);';

const notificationPillStyle = (kind) => ({
    task_comment: 'font-weight:510; background:rgba(255,153,31,0.12); color:#FF991F; border:1px solid rgba(255,153,31,0.2);',
    task_assigned: 'font-weight:510; background:rgba(94,106,210,0.12); color:#828FFF; border:1px solid rgba(94,106,210,0.2);',
})[kind] || 'font-weight:510; background:rgba(255,255,255,0.05); color:#D0D6E0; border:1px solid rgba(255,255,255,0.08);';

const handleDocumentClick = (event) => {
    if (!showingDropdown.value || !root.value) return;
    if (!root.value.contains(event.target)) {
        closeDropdown();
    }
};

onMounted(() => {
    void fetchNotifications();
    document.addEventListener('click', handleDocumentClick);
});

onUnmounted(() => {
    document.removeEventListener('click', handleDocumentClick);
});
</script>
