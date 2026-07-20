<template>
    <GuestLayout>
        <h2 class="text-text-primary mb-6" style="font-size:20px; font-weight:590; letter-spacing:-0.01em;">Sign in</h2>

        <!-- Session Status -->
        <div v-if="status" class="mb-4 text-sm rounded-sm px-3 py-2" style="background:rgba(16,185,129,0.1); color:#10B981; border:1px solid rgba(16,185,129,0.2);">
            {{ status }}
        </div>

        <form @submit.prevent="submit" class="space-y-4">
            <!-- Email -->
            <div>
                <label for="email" class="block mb-1.5 text-text-secondary" style="font-size:13px; font-weight:510;">Email address</label>
                <input id="email" type="email" v-model="form.email" required autofocus autocomplete="username" class="form-input-dark w-full" placeholder="you@company.com" />
                <p v-if="form.errors.email" class="mt-1.5 text-xs" style="color:#DE350B;">{{ form.errors.email }}</p>
            </div>

            <!-- Password -->
            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label for="password" class="text-text-secondary" style="font-size:13px; font-weight:510;">Password</label>
                    <Link v-if="canResetPassword" href="/forgot-password" class="text-xs hover:text-text-primary transition-colors" style="color:#8A8F98;">
                        Forgot password?
                    </Link>
                </div>
                <input id="password" type="password" v-model="form.password" required autocomplete="current-password" class="form-input-dark w-full" />
                <p v-if="form.errors.password" class="mt-1.5 text-xs" style="color:#DE350B;">{{ form.errors.password }}</p>
            </div>

            <!-- Remember Me -->
            <div class="flex items-center gap-2">
                <input id="remember_me" type="checkbox" v-model="form.remember" class="rounded-sm" style="accent-color:#5E6AD2; width:14px; height:14px;" />
                <label for="remember_me" class="text-text-secondary" style="font-size:13px;">Remember me</label>
            </div>

            <!-- Submit -->
            <button type="submit" :disabled="form.processing" class="btn-primary w-full mt-2">
                <span v-if="form.processing" class="opacity-70">Signing in…</span>
                <span v-else>Sign in</span>
            </button>
        </form>
    </GuestLayout>
</template>

<script setup>
import { useForm, Link } from '@inertiajs/vue3';
import GuestLayout from '@/Layouts/GuestLayout.vue';

defineProps({ canResetPassword: Boolean, status: String });

const form = useForm({ email: '', password: '', remember: false });
const submit = () => { form.post('/login', { onFinish: () => form.reset('password') }); };
</script>
