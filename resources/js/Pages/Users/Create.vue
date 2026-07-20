<template>
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-text-primary" style="font-size:24px; font-weight:400;">User management</h1>
                    <p class="mt-0.5 text-text-tertiary" style="font-size:13px;">Create and manage team members</p>
                </div>
                <button @click="openCreate" class="btn-primary">New user</button>
            </div>
        </template>

        <div class="py-8">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <!-- Flash -->
                <div v-if="$page.props.flash?.status"
                     class="mb-6 px-4 py-3 rounded-md text-sm"
                     style="background:rgba(16,185,129,0.1); color:#10B981; border:1px solid rgba(16,185,129,0.2);">
                    {{ $page.props.flash.status }}
                </div>

                <!-- Users Table -->
                <div class="rounded-xl overflow-hidden" style="background:#191A1B; border:1px solid rgba(255,255,255,0.08);">
                    <table class="w-full">
                        <thead>
                            <tr style="border-bottom:1px solid rgba(255,255,255,0.06);">
                                <th class="px-6 py-3.5 text-left text-text-muted" style="font-size:11px; font-weight:510; text-transform:uppercase; letter-spacing:0.05em;">Name</th>
                                <th class="px-6 py-3.5 text-left text-text-muted" style="font-size:11px; font-weight:510; text-transform:uppercase; letter-spacing:0.05em;">Email</th>
                                <th class="px-6 py-3.5 text-left text-text-muted" style="font-size:11px; font-weight:510; text-transform:uppercase; letter-spacing:0.05em;">Role</th>
                                <th class="px-6 py-3.5 text-right text-text-muted" style="font-size:11px; font-weight:510; text-transform:uppercase; letter-spacing:0.05em;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-if="!users || users.length === 0">
                                <td colspan="4" class="px-6 py-10 text-center text-text-tertiary" style="font-size:14px;">No users found.</td>
                            </tr>
                            <tr v-for="user in users" :key="user.id"
                                class="transition-colors duration-100"
                                style="border-top:1px solid rgba(255,255,255,0.04);"
                                :style="{ background: hoveredRow === user.id ? '#28282C' : 'transparent' }"
                                @mouseover="hoveredRow=user.id" @mouseleave="hoveredRow=null">
                                <td class="px-6 py-3.5 text-text-primary" style="font-size:14px; font-weight:510;">{{ user.name }}</td>
                                <td class="px-6 py-3.5 text-text-secondary font-mono" style="font-size:13px;">{{ user.email }}</td>
                                <td class="px-6 py-3.5">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-pill text-xs"
                                          :style="user.role === 'admin'
                                              ? 'font-weight:510; background:rgba(113,112,255,0.12); color:#828FFF; border:1px solid rgba(113,112,255,0.2);'
                                              : 'font-weight:510; background:rgba(255,255,255,0.05); color:#D0D6E0; border:1px solid rgba(255,255,255,0.08);'">
                                        {{ user.role === 'admin' ? 'Admin' : 'User' }}
                                    </span>
                                </td>
                                <td class="px-6 py-3.5 text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <button @click="openEdit(user)" class="btn-secondary px-3 py-1" style="font-size:12px;">Edit</button>
                                        <button @click="openDelete(user)" class="px-3 py-1 rounded-sm text-xs transition-colors duration-150" style="font-weight:510; color:#DE350B; background:rgba(222,53,11,0.08); border:1px solid rgba(222,53,11,0.2);">Delete</button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Create User Modal -->
        <Modal :show="showCreateModal" @close="showCreateModal = false">
            <div class="px-6 py-5" style="border-bottom:1px solid rgba(255,255,255,0.06);">
                <h3 class="text-text-primary" style="font-size:16px; font-weight:590;">New user</h3>
            </div>
            <form @submit.prevent="submitCreate" class="px-6 py-5 space-y-4">
                <div v-if="Object.keys(createForm.errors).length"
                     class="px-4 py-3 rounded-md text-sm"
                     style="background:rgba(222,53,11,0.1); color:#FF7452; border:1px solid rgba(222,53,11,0.25);">
                    Please fix the errors below before creating the user.
                </div>
                <div>
                    <label class="block mb-1.5 text-text-secondary" style="font-size:13px; font-weight:510;">Name</label>
                    <input type="text" v-model="createForm.name" class="form-input-dark w-full" />
                    <p v-if="createForm.errors.name" class="mt-1 text-xs" style="color:#FF7452;">{{ createForm.errors.name }}</p>
                </div>
                <div>
                    <label class="block mb-1.5 text-text-secondary" style="font-size:13px; font-weight:510;">Email</label>
                    <input type="email" v-model="createForm.email" class="form-input-dark w-full" />
                    <p v-if="createForm.errors.email" class="mt-1 text-xs" style="color:#FF7452;">{{ createForm.errors.email }}</p>
                </div>
                <div>
                    <label class="block mb-1.5 text-text-secondary" style="font-size:13px; font-weight:510;">Role</label>
                    <select v-model="createForm.role" class="form-input-dark w-full">
                        <option value="user">User</option>
                        <option value="admin">Admin</option>
                    </select>
                    <p v-if="createForm.errors.role" class="mt-1 text-xs" style="color:#FF7452;">{{ createForm.errors.role }}</p>
                </div>
                <div>
                    <label class="block mb-1.5 text-text-secondary" style="font-size:13px; font-weight:510;">Password</label>
                    <input type="password" v-model="createForm.password" class="form-input-dark w-full" />
                    <p v-if="createForm.errors.password" class="mt-1 text-xs" style="color:#FF7452;">{{ createForm.errors.password }}</p>
                </div>
                <div>
                    <label class="block mb-1.5 text-text-secondary" style="font-size:13px; font-weight:510;">Confirm password</label>
                    <input type="password" v-model="createForm.password_confirmation" class="form-input-dark w-full" />
                </div>
                <div class="flex items-center justify-end gap-3 pt-2">
                    <button type="button" @click="showCreateModal = false" class="btn-secondary">Cancel</button>
                    <button type="submit" :disabled="createForm.processing" class="btn-primary">Create user</button>
                </div>
            </form>
        </Modal>

        <!-- Edit User Modal -->
        <Modal :show="showEditModal" @close="showEditModal = false">
            <div class="px-6 py-5" style="border-bottom:1px solid rgba(255,255,255,0.06);">
                <h3 class="text-text-primary" style="font-size:16px; font-weight:590;">Edit user — {{ editingUser?.name }}</h3>
            </div>
            <form @submit.prevent="submitEdit" class="px-6 py-5 space-y-4">
                <div v-if="Object.keys(editForm.errors).length"
                     class="px-4 py-3 rounded-md text-sm"
                     style="background:rgba(222,53,11,0.1); color:#FF7452; border:1px solid rgba(222,53,11,0.25);">
                    Please fix the errors below before saving.
                </div>
                <div>
                    <label class="block mb-1.5 text-text-secondary" style="font-size:13px; font-weight:510;">Name</label>
                    <input type="text" v-model="editForm.name" class="form-input-dark w-full" />
                    <p v-if="editForm.errors.name" class="mt-1 text-xs" style="color:#FF7452;">{{ editForm.errors.name }}</p>
                </div>
                <div>
                    <label class="block mb-1.5 text-text-secondary" style="font-size:13px; font-weight:510;">Email</label>
                    <input type="email" v-model="editForm.email" class="form-input-dark w-full" />
                    <p v-if="editForm.errors.email" class="mt-1 text-xs" style="color:#FF7452;">{{ editForm.errors.email }}</p>
                </div>
                <div>
                    <label class="block mb-1.5 text-text-secondary" style="font-size:13px; font-weight:510;">Role</label>
                    <select v-model="editForm.role" class="form-input-dark w-full">
                        <option value="user">User</option>
                        <option value="admin">Admin</option>
                    </select>
                    <p v-if="editForm.errors.role" class="mt-1 text-xs" style="color:#FF7452;">{{ editForm.errors.role }}</p>
                </div>
                <div class="flex items-center justify-end gap-3 pt-2">
                    <button type="button" @click="showEditModal = false" class="btn-secondary">Cancel</button>
                    <button type="submit" :disabled="editForm.processing" class="btn-primary">Save changes</button>
                </div>
            </form>
        </Modal>

        <!-- Delete Modal -->
        <Modal :show="showDeleteModal" @close="showDeleteModal = false">
            <div class="px-6 py-5" style="border-bottom:1px solid rgba(255,255,255,0.06);">
                <h3 class="text-text-primary" style="font-size:16px; font-weight:590;">Delete user</h3>
            </div>
            <div class="px-6 py-5">
                <div v-if="deleteForm.errors.error"
                     class="mb-5 px-4 py-3 rounded-md text-sm"
                     style="background:rgba(222,53,11,0.1); color:#FF7452; border:1px solid rgba(222,53,11,0.25);">
                    {{ deleteForm.errors.error }}
                </div>
                <p class="text-text-secondary mb-5" style="font-size:14px;">
                    Permanently delete <strong class="text-text-primary">{{ deletingUser?.name }}</strong>? All their data will be removed and this cannot be undone.
                </p>
                <div class="flex items-center justify-end gap-3">
                    <button @click="showDeleteModal = false" class="btn-secondary">Cancel</button>
                    <button @click="submitDelete" :disabled="deleteForm.processing" class="btn-danger">Delete user</button>
                </div>
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>

<script setup>
import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Modal from '@/Components/Modal.vue';

defineProps({ users: Array });
const hoveredRow = ref(null);

// Create
const showCreateModal = ref(false);
const createForm = useForm({ name: '', email: '', role: 'user', password: '', password_confirmation: '' });
const openCreate = () => { createForm.reset(); createForm.clearErrors(); showCreateModal.value = true; };
const submitCreate = () => createForm.post('/users', { preserveScroll: true, onSuccess: () => { showCreateModal.value = false; createForm.reset(); } });

// Edit
const showEditModal = ref(false);
const editingUser = ref(null);
const editForm = useForm({ name: '', email: '', role: 'user' });
const openEdit = (user) => { editingUser.value = user; editForm.clearErrors(); editForm.name = user.name; editForm.email = user.email; editForm.role = user.role; showEditModal.value = true; };
const submitEdit = () => editForm.put(`/users/${editingUser.value.id}`, { preserveScroll: true, onSuccess: () => { showEditModal.value = false; } });

// Delete
const showDeleteModal = ref(false);
const deletingUser = ref(null);
const deleteForm = useForm({});
const openDelete = (user) => { deletingUser.value = user; deleteForm.clearErrors(); showDeleteModal.value = true; };
const submitDelete = () => deleteForm.delete(`/users/${deletingUser.value.id}`, { preserveScroll: true, onSuccess: () => { showDeleteModal.value = false; } });
</script>
