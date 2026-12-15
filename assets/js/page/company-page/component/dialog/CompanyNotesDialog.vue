<template>
    <app-confirm-dialog
        v-if="dialog"
        v-model:dialog="dialog"
        form
        leave-open
        title="Company Notes"
        :subtitle="item.name"
        :btn-confirm-active="false"
        @canceled="emit('canceled')"
        @keyup.esc="emit('canceled')"
        @keyup.enter.prevent
    >
        <template #text>
            <template v-if="item.notesCount > 0">
                <h3 class="mb-2">
                    Company Notes: {{ item.notesCount }}
                </h3>
                <company-notes-list
                    :company-id="item.id"
                    @deleted="emit('deleted')"
                ></company-notes-list>
            </template>
            <p v-else>
                No company notes.
            </p>
        </template>
    </app-confirm-dialog>
</template>

<script setup lang="ts">
    import {PropType} from 'vue';
    import AppConfirmDialog from '../../../../component/general/app-dialog/AppConfirmDialog.vue';
    import CompanyNotesList from '../../../../component/general/company-notes/CompanyNotesList.vue';
    import CompanyInfo from '../../../../model/company/CompanyInfo';

    defineProps({
        item: {
            type: Object as PropType<CompanyInfo>,
            required: true,
        },
    });

    const emit = defineEmits(['canceled', 'deleted']);
    const dialog = defineModel('dialog', {type: Boolean, default: false});
</script>
