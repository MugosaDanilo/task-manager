<template>
    <GuestLayout>
        <h2 class="text-text-primary mb-6" style="font-size:20px; font-weight:590; letter-spacing:-0.01em;">Choose new password</h2>

        <form @submit.prevent="submit" class="space-y-4">
            <input type="hidden" v-model="form.token" />

            <div>
                <label for="email" class="block mb-1.5 text-text-secondary" style="font-size:13px; font-weight:510;">Email address</label>
                <input id="email" type="email" v-model="form.email" required autofocus autocomplete="username" class="form-input-dark w-full" />
                <p v-if="form.errors.email" class="mt-1.5 text-xs" style="color:#DE350B;">{{ form.errors.email }}</p>
            </div>

            <div>
                <label for="password" class="block mb-1.5 text-text-secondary" style="font-size:13px; font-weight:510;">New password</label>
                <input id="password" type="password" v-model="form.password" required autocomplete="new-password" class="form-input-dark w-full" />
                <p v-if="form.errors.password" class="mt-1.5 text-xs" style="color:#DE350B;">{{ form.errors.password }}</p>
            </div>

            <div>
                <label for="password_confirmation" class="block mb-1.5 text-text-secondary" style="font-size:13px; font-weight:510;">Confirm password</label>
                <input id="password_confirmation" type="password" v-model="form.password_confirmation" required autocomplete="new-password" class="form-input-dark w-full" />
            </div>

            <button type="submit" :disabled="form.processing" class="btn-primary w-full">
                <span v-if="form.processing" class="opacity-70">Resetting…</span>
                <span v-else>Reset password</span>
            </button>
        </form>
    </GuestLayout>
</template>

<script setup>
import { useForm } from '@inertiajs/vue3';
import GuestLayout from '@/Layouts/GuestLayout.vue';

const props = defineProps({ email: String, token: String });
const form = useForm({ token: props.token, email: props.email, password: '', password_confirmation: '' });
const submit = () => { form.post('/reset-password', { onFinish: () => form.reset('password', 'password_confirmation') }); };
</script>
