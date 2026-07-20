<template>
    <div ref="threadRoot" class="mt-6 pt-6" style="border-top:1px solid rgba(255,255,255,0.05);" data-cy="task-comment-thread">
        <h3 class="text-text-primary mb-4 flex items-center gap-2" style="font-size:14px; font-weight:590;">
            Discussion
            <span class="px-2 py-0.5 rounded-pill text-text-tertiary font-mono" style="font-size:11px; background:rgba(255,255,255,0.05);">{{ comments.length }}</span>
        </h3>

        <!-- Error Message -->
        <div v-if="error" class="mb-4 px-4 py-3 rounded-md text-sm" style="background:rgba(222,53,11,0.08); color:#DE350B; border:1px solid rgba(222,53,11,0.2);">
            {{ error }}
        </div>

        <!-- Composer -->
        <div class="mb-6">
            <textarea
                ref="composerInput"
                v-model="newCommentText"
                rows="3"
                class="form-input-dark w-full resize-none mb-2"
                placeholder="Write a comment... (use @name to reply)"
                :disabled="isSubmitting"
                @keydown.ctrl.enter="submitComment"
                @keydown.meta.enter="submitComment"
                data-cy="comment-composer-input"
            ></textarea>
            <div class="flex items-center justify-between">
                <span class="text-text-muted" style="font-size:11px;">Ctrl + Enter to send</span>
                <button
                    @click="submitComment"
                    :disabled="isSubmitting || !newCommentText.trim()"
                    class="btn-primary py-1.5 px-3"
                    style="font-size:13px;"
                    data-cy="comment-post-btn"
                >
                    {{ isSubmitting ? 'Posting...' : 'Post comment' }}
                </button>
            </div>
        </div>

        <!-- Empty State -->
        <div v-if="comments.length === 0" class="py-8 text-center rounded-xl" style="border:1px dashed rgba(255,255,255,0.08);" data-cy="comment-empty-state">
            <p class="text-text-secondary" style="font-size:13px; font-weight:510;">No comments yet.</p>
            <p class="text-text-tertiary mt-1" style="font-size:12px;">Start the discussion above.</p>
        </div>

        <!-- Thread -->
        <div class="space-y-4">
            <div
                v-for="comment in comments"
                :key="comment.id"
                class="p-4 rounded-xl transition-colors duration-150 group"
                :style="commentCardStyle(comment)"
                :data-comment-id="comment.id"
                data-cy="task-comment-item"
            >
                <div class="flex items-start justify-between mb-2">
                    <div class="flex items-center gap-2">
                        <div class="w-6 h-6 rounded-full flex items-center justify-center text-white" style="background:#5E6AD2; font-size:10px; font-weight:590;">
                            {{ comment.user?.name?.charAt(0).toUpperCase() }}
                        </div>
                        <span class="text-text-primary" style="font-size:13px; font-weight:590;">{{ comment.user?.name }}</span>
                        <span class="text-text-muted" style="font-size:11px;">{{ formatDate(comment.created_at) }}</span>
                        <span v-if="comment.created_at !== comment.updated_at" class="text-text-muted italic" style="font-size:11px;">(edited)</span>
                    </div>

                    <!-- Actions -->
                    <div class="flex items-center gap-1 opacity-0 group-hover:opacity-100 transition-opacity duration-150">
                        <button
                            @click="replyTo(comment)"
                            class="px-2 py-1 rounded text-xs text-text-tertiary hover:text-text-primary transition-colors"
                            style="font-weight:510; background:rgba(255,255,255,0.04);"
                            data-cy="comment-reply-btn"
                        >
                            Reply
                        </button>
                        <button
                            v-if="canModify(comment)"
                            @click="startEdit(comment)"
                            class="px-2 py-1 rounded text-xs text-text-tertiary hover:text-text-primary transition-colors"
                            style="font-weight:510; background:rgba(255,255,255,0.04);"
                            data-cy="comment-edit-btn"
                        >
                            Edit
                        </button>
                        <button
                            v-if="canModify(comment)"
                            @click="handleDelete(comment.id)"
                            class="px-2 py-1 rounded text-xs transition-colors"
                            :style="confirmDeleteId === comment.id
                                ? 'font-weight:510; color:#fff; background:#DE350B;'
                                : 'font-weight:510; color:#DE350B; background:rgba(222,53,11,0.06);'"
                            :disabled="isDeleting === comment.id"
                            data-cy="comment-delete-btn"
                        >
                            {{ isDeleting === comment.id ? 'Deleting...' : (confirmDeleteId === comment.id ? 'Confirm?' : 'Delete') }}
                        </button>
                    </div>
                </div>

                <!-- Content / Edit Mode -->
                <div v-if="editingCommentId === comment.id" class="mt-2">
                    <textarea
                        v-model="editCommentText"
                        rows="2"
                        class="form-input-dark w-full resize-none mb-2"
                        :disabled="isEditing"
                        @keydown.ctrl.enter="submitEdit"
                        @keydown.meta.enter="submitEdit"
                        data-cy="comment-edit-textarea"
                    ></textarea>
                    <div class="flex items-center justify-end gap-2">
                        <button @click="cancelEdit" class="btn-secondary py-1 px-3" style="font-size:12px;" :disabled="isEditing">Cancel</button>
                        <button @click="submitEdit" class="btn-primary py-1 px-3" style="font-size:12px;" :disabled="isEditing || !editCommentText.trim()" data-cy="comment-save-btn">
                            {{ isEditing ? 'Saving...' : 'Save' }}
                        </button>
                    </div>
                </div>
                <div v-else class="text-text-secondary" style="font-size:13px; line-height:1.6; white-space: pre-wrap;" data-cy="comment-content">{{ comment.content }}</div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, watch, onMounted, nextTick } from 'vue';
import axios from 'axios';

const props = defineProps({
    task: { type: Object, required: true },
    currentUserId: { type: Number, required: true },
    isAdmin: { type: Boolean, required: true },
    highlightedCommentId: { type: Number, default: null },
});

const emit = defineEmits(['commentAdded', 'commentUpdated', 'commentDeleted']);

const threadRoot = ref(null);
const comments = ref([]);
const newCommentText = ref('');
const isSubmitting = ref(false);
const error = ref(null);
const composerInput = ref(null);

const editingCommentId = ref(null);
const editCommentText = ref('');
const isEditing = ref(false);

const confirmDeleteId = ref(null);
const isDeleting = ref(null);

const loadComments = () => {
    if (props.task && props.task.comments) {
        comments.value = [...props.task.comments];
    } else {
        comments.value = [];
    }
};

onMounted(() => {
    loadComments();
    scrollToHighlightedComment();
});

watch(() => props.task, () => {
    loadComments();
    newCommentText.value = '';
    editingCommentId.value = null;
    confirmDeleteId.value = null;
    scrollToHighlightedComment();
}, { deep: true });

watch(() => props.highlightedCommentId, () => {
    scrollToHighlightedComment();
});

const formatDate = (dateString) => {
    const d = new Date(dateString);
    return d.toLocaleDateString('en-GB', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' });
};

const canModify = (comment) => {
    return props.isAdmin || comment.user_id === props.currentUserId;
};

const commentCardStyle = (comment) => {
    if (comment.id === props.highlightedCommentId) {
        return 'background:#1D2030; border:1px solid rgba(94,106,210,0.45); box-shadow:inset 0 0 0 1px rgba(94,106,210,0.12);';
    }

    return 'background:#191A1B; border:1px solid rgba(255,255,255,0.05);';
};

const scrollToHighlightedComment = () => {
    if (!props.highlightedCommentId || !threadRoot.value) return;

    nextTick(() => {
        const commentElement = threadRoot.value?.querySelector(`[data-comment-id="${props.highlightedCommentId}"]`);
        commentElement?.scrollIntoView({ behavior: 'smooth', block: 'center' });
    });
};

const submitComment = async () => {
    if (!newCommentText.value.trim() || isSubmitting.value) return;

    isSubmitting.value = true;
    error.value = null;

    try {
        const response = await axios.post(`/tasks/${props.task.task_id}/comments`, {
            content: newCommentText.value,
            parent_id: null
        });

        if (response.data.comment) {
            comments.value.push(response.data.comment);
            emit('commentAdded', response.data.comment);
            newCommentText.value = '';
        }
    } catch (err) {
        error.value = err.response?.data?.message || 'Failed to post comment.';
    } finally {
        isSubmitting.value = false;
    }
};

const replyTo = (comment) => {
    const mention = `@${comment.user.name} `;
    if (!newCommentText.value.includes(mention)) {
        newCommentText.value = mention + newCommentText.value;
    }
    nextTick(() => {
        if (composerInput.value) {
            composerInput.value.focus();
            // Optional: Move cursor to end
            const length = newCommentText.value.length;
            composerInput.value.setSelectionRange(length, length);
        }
    });
};

const startEdit = (comment) => {
    editingCommentId.value = comment.id;
    editCommentText.value = comment.content;
    confirmDeleteId.value = null;
};

const cancelEdit = () => {
    editingCommentId.value = null;
    editCommentText.value = '';
};

const submitEdit = async () => {
    if (!editCommentText.value.trim() || isEditing.value) return;

    isEditing.value = true;
    error.value = null;

    try {
        const response = await axios.put(`/comments/${editingCommentId.value}`, {
            content: editCommentText.value
        });

        if (response.data.comment) {
            const idx = comments.value.findIndex(c => c.id === editingCommentId.value);
            if (idx !== -1) {
                comments.value[idx] = response.data.comment;
                emit('commentUpdated', response.data.comment);
            }
            cancelEdit();
        }
    } catch (err) {
        error.value = err.response?.data?.message || 'Failed to update comment.';
    } finally {
        isEditing.value = false;
    }
};

const handleDelete = async (commentId) => {
    if (confirmDeleteId.value !== commentId) {
        confirmDeleteId.value = commentId;
        // reset edit state if open
        if (editingCommentId.value === commentId) cancelEdit();
        return;
    }

    isDeleting.value = commentId;
    error.value = null;

    try {
        await axios.delete(`/comments/${commentId}`);
        comments.value = comments.value.filter(c => c.id !== commentId);
        emit('commentDeleted', commentId);
        confirmDeleteId.value = null;
    } catch (err) {
        error.value = err.response?.data?.message || 'Failed to delete comment.';
        confirmDeleteId.value = null;
    } finally {
        isDeleting.value = null;
    }
};
</script>
