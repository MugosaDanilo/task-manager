<template>
    <div class="min-h-screen bg-app-bg flex flex-col items-center justify-center px-4 py-12">
        <!-- Logo / Wordmark -->
        <Link href="/" class="mb-8 select-none">
            <span class="text-text-primary font-semibold tracking-tight" style="font-size:20px; font-weight:590;">
                Task Manager
            </span>
        </Link>

        <!-- Card -->
        <div class="w-full max-w-sm rounded-xl" style="background:#191A1B; border:1px solid rgba(255,255,255,0.08);">
            <div class="px-8 py-8">
                <slot />
            </div>
        </div>
    </div>
</template>

<script setup>
import { Link } from '@inertiajs/vue3';
</script>
