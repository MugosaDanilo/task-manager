<template>
    <AuthenticatedLayout>
        <template #header>
            <h1 class="text-text-primary" style="font-size:24px; font-weight:400;">Profile</h1>
        </template>

        <div class="py-8">
            <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

                <!-- Update Profile Info -->
                <div class="rounded-xl" style="background:#191A1B; border:1px solid rgba(255,255,255,0.08);">
                    <div class="px-6 py-5" style="border-bottom:1px solid rgba(255,255,255,0.05);">
                        <h3 class="text-text-primary" style="font-size:14px; font-weight:590;">Profile information</h3>
                        <p class="mt-0.5 text-text-tertiary" style="font-size:13px;">Update your display name and email address.</p>
                    </div>
                    <form @submit.prevent="submitProfile" class="px-6 py-5 space-y-4">
                        <div>
                            <label class="block mb-1.5 text-text-secondary" style="font-size:13px; font-weight:510;">Name</label>
                            <input type="text" v-model="profileForm.name" required class="form-input-dark w-full" />
                            <p v-if="profileForm.errors.name" class="mt-1.5 text-xs" style="color:#DE350B;">{{ profileForm.errors.name }}</p>
                        </div>
                        <div>
                            <label class="block mb-1.5 text-text-secondary" style="font-size:13px; font-weight:510;">Email</label>
                            <input type="email" v-model="profileForm.email" required class="form-input-dark w-full" />
                            <p v-if="profileForm.errors.email" class="mt-1.5 text-xs" style="color:#DE350B;">{{ profileForm.errors.email }}</p>
                        </div>
                        <div class="flex items-center gap-4 pt-1">
                            <button type="submit" :disabled="profileForm.processing" class="btn-primary">Save changes</button>
                            <Transition enter-active-class="transition ease-out duration-200" enter-from-class="opacity-0" enter-to-class="opacity-100" leave-active-class="transition ease-in duration-150" leave-from-class="opacity-100" leave-to-class="opacity-0">
                                <span v-if="profileForm.recentlySuccessful" class="text-xs" style="color:#10B981;">Saved.</span>
                            </Transition>
                        </div>
                    </form>
                </div>

                <!-- Update Password -->
                <div class="rounded-xl" style="background:#191A1B; border:1px solid rgba(255,255,255,0.08);">
                    <div class="px-6 py-5" style="border-bottom:1px solid rgba(255,255,255,0.05);">
                        <h3 class="text-text-primary" style="font-size:14px; font-weight:590;">Password</h3>
                        <p class="mt-0.5 text-text-tertiary" style="font-size:13px;">Use a strong, unique password to keep your account secure.</p>
                    </div>
                    <form @submit.prevent="submitPassword" class="px-6 py-5 space-y-4">
                        <div>
                            <label class="block mb-1.5 text-text-secondary" style="font-size:13px; font-weight:510;">Current password</label>
                            <input type="password" v-model="passwordForm.current_password" required class="form-input-dark w-full" autocomplete="current-password" />
                            <p v-if="passwordForm.errors.current_password" class="mt-1.5 text-xs" style="color:#DE350B;">{{ passwordForm.errors.current_password }}</p>
                        </div>
                        <div>
                            <label class="block mb-1.5 text-text-secondary" style="font-size:13px; font-weight:510;">New password</label>
                            <input type="password" v-model="passwordForm.password" required class="form-input-dark w-full" autocomplete="new-password" />
                            <p v-if="passwordForm.errors.password" class="mt-1.5 text-xs" style="color:#DE350B;">{{ passwordForm.errors.password }}</p>
                        </div>
                        <div>
                            <label class="block mb-1.5 text-text-secondary" style="font-size:13px; font-weight:510;">Confirm new password</label>
                            <input type="password" v-model="passwordForm.password_confirmation" required class="form-input-dark w-full" autocomplete="new-password" />
                        </div>
                        <div class="flex items-center gap-4 pt-1">
                            <button type="submit" :disabled="passwordForm.processing" class="btn-primary">Update password</button>
                            <Transition enter-active-class="transition ease-out duration-200" enter-from-class="opacity-0" enter-to-class="opacity-100" leave-active-class="transition ease-in duration-150" leave-from-class="opacity-100" leave-to-class="opacity-0">
                                <span v-if="passwordForm.recentlySuccessful" class="text-xs" style="color:#10B981;">Saved.</span>
                            </Transition>
                        </div>
                    </form>
                </div>

                <!-- Danger Zone: Delete Account -->
                <div class="rounded-xl" style="background:#191A1B; border:1px solid rgba(222,53,11,0.2);">
                    <div class="px-6 py-5" style="border-bottom:1px solid rgba(255,255,255,0.05);">
                        <h3 style="font-size:14px; font-weight:590; color:#DE350B;">Danger zone</h3>
                        <p class="mt-0.5 text-text-tertiary" style="font-size:13px;">Once deleted, your account and all associated data are permanently removed.</p>
                    </div>
                    <div class="px-6 py-5">
                        <button @click="showDeleteModal = true" class="btn-danger">Delete account</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Delete Account Modal -->
        <Modal :show="showDeleteModal" @close="showDeleteModal = false">
            <div class="px-6 py-5" style="border-bottom:1px solid rgba(255,255,255,0.06);">
                <h3 class="text-text-primary" style="font-size:16px; font-weight:590;">Delete account</h3>
            </div>
            <form @submit.prevent="submitDeleteAccount" class="px-6 py-5 space-y-4">
                <p class="text-text-secondary" style="font-size:14px;">This action is permanent and cannot be undone. Please confirm your password to continue.</p>
                <div>
                    <label class="block mb-1.5 text-text-secondary" style="font-size:13px; font-weight:510;">Password</label>
                    <input type="password" v-model="deleteForm.password" required class="form-input-dark w-full" />
                    <p v-if="deleteForm.errors.password" class="mt-1.5 text-xs" style="color:#DE350B;">{{ deleteForm.errors.password }}</p>
                </div>
                <div class="flex items-center justify-end gap-3 pt-2">
                    <button type="button" @click="showDeleteModal = false" class="btn-secondary">Cancel</button>
                    <button type="submit" :disabled="deleteForm.processing" class="btn-danger">Delete my account</button>
                </div>
            </form>
        </Modal>
    </AuthenticatedLayout>
</template>

<script setup>
import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Modal from '@/Components/Modal.vue';

const props = defineProps({ user: { type: Object, default: () => ({}) } });

const profileForm = useForm({ name: props.user?.name ?? '', email: props.user?.email ?? '' });
const submitProfile = () => profileForm.patch('/profile');

const passwordForm = useForm({ current_password: '', password: '', password_confirmation: '' });
const submitPassword = () => passwordForm.put('/password', { onSuccess: () => passwordForm.reset() });

const showDeleteModal = ref(false);
const deleteForm = useForm({ password: '' });
const submitDeleteAccount = () => deleteForm.delete('/profile', { onSuccess: () => { showDeleteModal.value = false; } });
</script>
