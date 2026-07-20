<template>
    <GuestLayout>
        <h2 class="text-text-primary mb-2" style="font-size:20px; font-weight:590; letter-spacing:-0.01em;">Reset password</h2>
        <p class="mb-6 text-text-tertiary" style="font-size:13px;">Enter your email and we'll send you a reset link.</p>

        <div v-if="status" class="mb-4 text-sm rounded-sm px-3 py-2" style="background:rgba(16,185,129,0.1); color:#10B981; border:1px solid rgba(16,185,129,0.2);">
            {{ status }}
        </div>

        <form @submit.prevent="submit" class="space-y-4">
            <div>
                <label for="email" class="block mb-1.5 text-text-secondary" style="font-size:13px; font-weight:510;">Email address</label>
                <input id="email" type="email" v-model="form.email" required autofocus class="form-input-dark w-full" placeholder="you@company.com" />
                <p v-if="form.errors.email" class="mt-1.5 text-xs" style="color:#DE350B;">{{ form.errors.email }}</p>
            </div>

            <button type="submit" :disabled="form.processing" class="btn-primary w-full">
                <span v-if="form.processing" class="opacity-70">Sending…</span>
                <span v-else>Send reset link</span>
            </button>

            <div class="text-center">
                <Link href="/login" class="text-xs transition-colors text-text-tertiary hover:text-text-primary">Back to sign in</Link>
            </div>
        </form>
    </GuestLayout>
</template>

<script setup>
import { useForm, Link } from '@inertiajs/vue3';
import GuestLayout from '@/Layouts/GuestLayout.vue';

defineProps({ status: String });
const form = useForm({ email: '' });
const submit = () => { form.post('/forgot-password'); };
</script>
