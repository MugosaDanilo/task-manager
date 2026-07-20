<template>
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-text-primary" style="font-size:24px; font-weight:400;">Projects</h1>
                    <p class="mt-0.5 text-text-tertiary" style="font-size:13px;">
                        {{ $page.props.auth.user.role === 'admin' ? 'All projects' : 'Your assigned projects' }}
                    </p>
                </div>

                <div class="flex items-center gap-2">

                <button v-if="$page.props.auth.user.role === 'admin'" @click="showModal = true" class="btn-primary">
                    New project
                </button>
            </div>
            </div>
        </template>

        <div class="py-8">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">



                <!-- Empty State -->
                <div v-if="!projects || projects.length === 0"
                     class="flex flex-col items-center justify-center py-24 text-center rounded-xl"
                     style="border:1px dashed rgba(255,255,255,0.08);">
                    <div class="w-10 h-10 mb-4 rounded-md flex items-center justify-center" style="background:rgba(94,106,210,0.12);">
                        <svg class="w-5 h-5" style="color:#5E6AD2;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 7a2 2 0 012-2h4l2 2h8a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V7z"/>
                        </svg>
                    </div>
                    <p class="text-text-secondary" style="font-size:14px; font-weight:510;">No projects yet</p>
                    <p class="mt-1 text-text-tertiary" style="font-size:13px;">Create your first project to get started.</p>
                </div>

                <!-- Projects Grid -->
                <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
                    <Link v-for="project in projects" :key="project.id" :href="`/projects/${project.id}`"
                          class="group block rounded-xl p-5 transition-colors duration-150"
                          style="background:#191A1B; border:1px solid rgba(255,255,255,0.08);"
                          @mouseover="hovered=project.id" @mouseleave="hovered=null"
                          :style="hovered===project.id ? 'background:#28282C; border-color:rgba(255,255,255,0.12);' : 'background:#191A1B; border:1px solid rgba(255,255,255,0.08);'">

                        <!-- Project name -->
                        <h3 class="text-text-primary mb-1.5 truncate" style="font-size:14px; font-weight:590;">
                            {{ project.name }}
                        </h3>

                        <!-- Description -->
                        <p class="text-text-tertiary mb-4 line-clamp-2" style="font-size:13px; line-height:1.5;">
                            {{ project.description || 'No description.' }}
                        </p>

                        <!-- Footer meta -->
                        <div style="border-top:1px solid rgba(255,255,255,0.05); padding-top:12px;" class="flex items-center justify-between">
                            <span class="text-text-muted" style="font-size:11px; font-weight:510; text-transform:uppercase; letter-spacing:0.05em;">
                                {{ project.owner?.name }}
                            </span>
                            <span class="text-text-muted" style="font-size:11px;">
                                {{ formatDate(project.end_date) }}
                            </span>
                        </div>
                    </Link>
                </div>
            </div>
        </div>

        <!-- Create Project Modal -->
        <Modal :show="showModal" @close="showModal = false">
            <div class="px-6 py-5" style="border-bottom:1px solid rgba(255,255,255,0.06);">
                <h3 class="text-text-primary" style="font-size:16px; font-weight:590;">New project</h3>
            </div>
            <form @submit.prevent="submitProject" class="px-6 py-5 space-y-4">
                <div>
                    <label class="block mb-1.5 text-text-secondary" style="font-size:13px; font-weight:510;">Name</label>
                    <input type="text" v-model="form.name" required class="form-input-dark w-full" placeholder="Project name" />
                    <p v-if="form.errors.name" class="mt-1.5 text-xs" style="color:#DE350B;">{{ form.errors.name }}</p>
                </div>
                <div>
                    <label class="block mb-1.5 text-text-secondary" style="font-size:13px; font-weight:510;">Description <span class="text-text-muted font-normal">(optional)</span></label>
                    <textarea v-model="form.description" rows="3" class="form-input-dark w-full resize-none" placeholder="Brief description…" />
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block mb-1.5 text-text-secondary" style="font-size:13px; font-weight:510;">Start date</label>
                        <input type="date" v-model="form.start_date" required class="form-input-dark w-full" />
                    </div>
                    <div>
                        <label class="block mb-1.5 text-text-secondary" style="font-size:13px; font-weight:510;">End date</label>
                        <input type="date" v-model="form.end_date" required class="form-input-dark w-full" />
                    </div>
                </div>
                <div class="flex items-center justify-end gap-3 pt-2">
                    <button type="button" @click="showModal = false" class="btn-secondary">Cancel</button>
                    <button type="submit" :disabled="form.processing" class="btn-primary">Create project</button>
                </div>
            </form>
        </Modal>
    </AuthenticatedLayout>
</template>

<script setup>
import { ref } from 'vue';
import { useForm, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Modal from '@/Components/Modal.vue';

const props = defineProps({
    projects: { type: Array, default: () => [] },
});

const showModal = ref(false);
const hovered = ref(null);

const form = useForm({ name: '', description: '', start_date: '', end_date: '' });

const formatDate = (d) => d ? new Date(d).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' }) : '—';



const submitProject = () => {
    form.post('/projects', {
        onSuccess: () => { showModal.value = false; form.reset(); },
    });
};
</script>

