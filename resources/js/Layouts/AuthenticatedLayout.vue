<template>
    <div class="min-h-screen bg-app-bg">
        <!-- Top Bar — fixed, panel-bg, subtle bottom border -->
        <nav class="sticky top-0 z-40" style="background-color:#0F1011; border-bottom:1px solid rgba(255,255,255,0.05);">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex justify-between items-center h-14">

                    <!-- Left: Logo + Nav Links -->
                    <div class="flex items-center gap-8">
                        <Link href="/" class="flex items-center gap-2 select-none">
                            <span class="text-text-primary font-semibold tracking-tight" style="font-size:15px; font-weight:590;">
                                Task Manager
                            </span>
                        </Link>

                        <div class="hidden sm:flex items-center gap-1">
                            <!-- Admin links order: Dashboard -> Projects -> Users -->
                            <template v-if="$page.props.auth.user.role === 'admin'">
                                <Link
                                    href="/statistics"
                                    :class="[
                                        'nav-link px-3 py-1.5 rounded-sm',
                                        $page.url.startsWith('/statistics') ? 'active text-text-primary bg-surface-elevated' : ''
                                    ]"
                                >
                                    Dashboard
                                </Link>

                                <Link href="/projects"
                                      :class="['nav-link px-3 py-1.5 rounded-sm', $page.url.startsWith('/projects') ? 'active text-text-primary bg-surface-elevated' : '']">
                                    Projects
                                </Link>

                                <Link
                                      href="/users/create"
                                      :class="['nav-link px-3 py-1.5 rounded-sm', $page.url.startsWith('/users') ? 'active text-text-primary bg-surface-elevated' : '']">
                                    Users
                                </Link>
                            </template>

                            <!-- Non-admin links order: Home -> Projects -> Statistics -->
                            <template v-else>
                                <Link
                                      href="/"
                                      :class="['nav-link px-3 py-1.5 rounded-sm', $page.url === '/' ? 'active text-text-primary bg-surface-elevated' : '']">
                                    Home
                                </Link>

                                <Link href="/projects"
                                      :class="['nav-link px-3 py-1.5 rounded-sm', $page.url.startsWith('/projects') ? 'active text-text-primary bg-surface-elevated' : '']">
                                    Projects
                                </Link>

                                <Link
                                    href="/statistics"
                                    :class="[
                                        'nav-link px-3 py-1.5 rounded-sm',
                                        $page.url.startsWith('/statistics') ? 'active text-text-primary bg-surface-elevated' : ''
                                    ]"
                                >
                                    Statistics
                                </Link>
                            </template>
                        </div>
                    </div>

                    <!-- Right: User Menu -->
                    <div class="flex items-center gap-3">
                        <NotificationBell />

                        <div ref="userMenuRoot" class="relative">
                            <button
                                @click="showingDropdown = !showingDropdown"
                                class="flex items-center gap-2 px-3 py-1.5 rounded-sm text-text-secondary hover:text-text-primary transition-colors duration-150"
                                style="font-size:13px; font-weight:510; border:1px solid rgba(255,255,255,0.08); background:rgba(255,255,255,0.02);"
                            >
                                <span>{{ $page.props.auth.user.name }}</span>
                                <svg class="w-3.5 h-3.5 opacity-60" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </button>

                            <!-- Dropdown -->
                            <Transition
                                enter-active-class="transition ease-out duration-100"
                                enter-from-class="opacity-0 scale-95"
                                enter-to-class="opacity-100 scale-100"
                                leave-active-class="transition ease-in duration-75"
                                leave-from-class="opacity-100 scale-100"
                                leave-to-class="opacity-0 scale-95"
                            >
                                <div v-show="showingDropdown"
                                     class="absolute right-0 mt-1.5 w-44 rounded-md overflow-hidden z-50"
                                     style="background:#191A1B; border:1px solid rgba(255,255,255,0.08);">
                                    <Link href="/profile"
                                          class="block px-3 py-2 text-sm text-text-secondary hover:text-text-primary hover:bg-surface-elevated transition-colors duration-100"
                                          style="font-weight:510;"
                                          @click="showingDropdown = false">
                                        Profile
                                    </Link>
                                    <Link href="/archived"
                                          class="block px-3 py-2 text-sm text-text-secondary hover:text-text-primary hover:bg-surface-elevated transition-colors duration-100"
                                          style="font-weight:510;"
                                          @click="showingDropdown = false">
                                        Archive
                                    </Link>
                                    <div style="height:1px; background:rgba(255,255,255,0.05);"></div>
                                    <Link href="/logout" method="post" as="button"
                                          class="block w-full text-left px-3 py-2 text-sm text-text-secondary hover:text-text-primary hover:bg-surface-elevated transition-colors duration-100"
                                          style="font-weight:510;"
                                          @click="showingDropdown = false">
                                        Log out
                                    </Link>
                                </div>
                            </Transition>
                        </div>
                    </div>
                </div>
            </div>
        </nav>

        <!-- Page Heading (optional slot) -->
        <header v-if="$slots.header" style="border-bottom:1px solid rgba(255,255,255,0.05);">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-5">
                <slot name="header" />
            </div>
        </header>

        <!-- Page Content -->
        <main>
            <slot />
        </main>
    </div>
</template>

<script setup>
import { onMounted, onUnmounted, ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import NotificationBell from '@/Components/NotificationBell.vue';

const showingDropdown = ref(false);
const userMenuRoot = ref(null);

const handleDocumentClick = (event) => {
    if (!showingDropdown.value || !userMenuRoot.value) return;
    if (!userMenuRoot.value.contains(event.target)) {
        showingDropdown.value = false;
    }
};

onMounted(() => {
    document.addEventListener('click', handleDocumentClick);
});

onUnmounted(() => {
    document.removeEventListener('click', handleDocumentClick);
});
</script>
