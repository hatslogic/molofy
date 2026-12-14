<script setup lang="ts">
import { ref, onUnmounted } from 'vue';

const props = defineProps<{
    booking: {
        reference: string;
    };
}>();

const note = ref('');
const error = ref('');
const showSuccess = ref(false);

const savedNotes = ref<
    {
        id: number;
        content: string;
        createdAt: string;
    }[]
>([]);

let successTimer: ReturnType<typeof setTimeout> | undefined;

function saveNote() {
    const trimmedNote = note.value.trim();

    if (!trimmedNote) {
        error.value = 'Please enter an internal note.';
        return;
    }

    savedNotes.value.unshift({
        id: Date.now(),
        content: trimmedNote,
        createdAt: new Date().toLocaleString(),
    });

    note.value = '';
    error.value = '';
    showSuccess.value = true;

    if (successTimer) {
        clearTimeout(successTimer);
    }

    successTimer = setTimeout(() => {
        showSuccess.value = false;
    }, 3000);
}

function resetNote() {
    note.value = '';
    error.value = '';
}

onUnmounted(() => {
    if (successTimer) {
        clearTimeout(successTimer);
    }
});
</script>

<template>
    <div class="booking-notes-form">
        <!-- Form heading -->
        <div class="mb-3">
            <h6 class="mb-1">Add internal notes</h6>
            <p class="text-muted mb-0">
                {{ props.booking.reference }}
            </p>
        </div>

        <!-- Note input -->
        <div class="mb-3">
            <label for="internal-note" class="form-label">
                Internal note <span class="text-danger">*</span>
            </label>

            <textarea
                id="internal-note"
                v-model="note"
                class="form-control"
                rows="5"
                placeholder="Enter your internal note..."
                :aria-invalid="!!error"
                :aria-describedby="error ? 'internal-note-error' : undefined"
                @input="error = ''"
            ></textarea>

            <div
                v-if="error"
                id="internal-note-error"
                class="text-danger small mt-1"
                role="alert"
            >
                {{ error }}
            </div>
        </div>

        <!-- Form actions -->
        <div
            class="d-flex justify-content-end gap-2 border-top border-dashed pt-3"
        >
            <button type="button" class="btn btn-default" @click="resetNote">
                Reset
            </button>

            <button type="button" class="btn btn-primary" @click="saveNote">
                Save note
            </button>
        </div>

        <!-- Success notification -->
        <div
            v-if="showSuccess"
            class="alert alert-success alert-bordered border-start border-success mt-3 mb-0"
            role="status"
            aria-live="polite"
        >
            Internal note added successfully.
        </div>

        <!-- Saved notes -->
        <div v-if="savedNotes.length" class="mt-4">
            <h6 class="mb-3">Previous notes</h6>

            <div
                v-for="savedNote in savedNotes"
                :key="savedNote.id"
                class="border rounded p-3 mb-2"
            >
                <p class="mb-2">{{ savedNote.content }}</p>

                <small class="text-muted">
                    {{ savedNote.createdAt }}
                </small>
            </div>
        </div>
    </div>
</template>
