<template>
    <GuestLayout>
        <h2 class="text-text-primary mb-2" style="font-size:20px; font-weight:590; letter-spacing:-0.01em;">Verify your email</h2>
        <p class="mb-6 text-text-tertiary" style="font-size:13px;">
            Thanks for signing up! Before getting started, please verify your email address by clicking the link we sent you.
        </p>

        <div v-if="status === 'verification-link-sent'"
             class="mb-4 px-3 py-2 rounded-sm text-sm"
             style="background:rgba(16,185,129,0.1); color:#10B981; border:1px solid rgba(16,185,129,0.2);">
            A new verification link has been sent to your email address.
        </div>

        <div class="flex items-center justify-between gap-4">
            <form @submit.prevent="submit">
                <button type="submit" :disabled="form.processing" class="btn-primary">
                    <span v-if="form.processing" class="opacity-70">Sending…</span>
                    <span v-else>Resend verification email</span>
                </button>
            </form>

            <Link href="/logout" method="post" as="button"
                  class="text-sm text-text-tertiary hover:text-text-primary transition-colors duration-150">
                Log out
            </Link>
        </div>
    </GuestLayout>
</template>

<script setup>
import { useForm, Link } from '@inertiajs/vue3';
import GuestLayout from '@/Layouts/GuestLayout.vue';

defineProps({ status: String });
const form = useForm({});
const submit = () => { form.post('/email/verification-notification'); };
</script>
