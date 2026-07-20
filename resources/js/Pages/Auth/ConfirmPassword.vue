<template>
    <GuestLayout>
        <h2 class="text-text-primary mb-2" style="font-size:20px; font-weight:590; letter-spacing:-0.01em;">Confirm password</h2>
        <p class="mb-6 text-text-tertiary" style="font-size:13px;">This is a secure area. Please confirm your password before continuing.</p>

        <form @submit.prevent="submit" class="space-y-4">
            <div>
                <label for="password" class="block mb-1.5 text-text-secondary" style="font-size:13px; font-weight:510;">Password</label>
                <input id="password" type="password" v-model="form.password" required autofocus autocomplete="current-password" class="form-input-dark w-full" />
                <p v-if="form.errors.password" class="mt-1.5 text-xs" style="color:#DE350B;">{{ form.errors.password }}</p>
            </div>

            <button type="submit" :disabled="form.processing" class="btn-primary w-full">
                <span v-if="form.processing" class="opacity-70">Confirming…</span>
                <span v-else>Confirm</span>
            </button>
        </form>
    </GuestLayout>
</template>

<script setup>
import { useForm } from '@inertiajs/vue3';
import GuestLayout from '@/Layouts/GuestLayout.vue';

const form = useForm({ password: '' });
const submit = () => { form.post('/confirm-password', { onFinish: () => form.reset() }); };
</script>
