<template>
    <app-confirm-dialog
        v-if="dialog"
        v-model:dialog="dialog"
        form
        leave-open
        :title="t('COMPANY.NOTES_TITLE')"
        :subtitle="item.name"
        :btn-confirm-active="false"
        @canceled="emit('canceled')"
        @keyup.esc="emit('canceled')"
        @keyup.enter.prevent
    >
        <template #text>
            <template v-if="item.notesCount > 0">
                <h3 class="mb-2">
                    {{ t('VACANCY.COMPANY_NOTES_COUNT', {count: item.notesCount}) }}
                </h3>
                <company-notes-list
                    :company-id="item.id"
                    @deleted="emit('deleted')"
                ></company-notes-list>
            </template>
            <p v-else>
                {{ t('COMPANY.NO_NOTES') }}
            </p>
        </template>
    </app-confirm-dialog>
</template>

<script setup lang="ts">
    import {useI18n} from 'vue-i18n';
    import {PropType} from 'vue';
    import AppConfirmDialog from '../../../../component/general/app-dialog/AppConfirmDialog.vue';
    import CompanyNotesList from '../../../../component/general/company-notes/CompanyNotesList.vue';
    import CompanyInfo from '../../../../model/company/CompanyInfo';

    const {t} = useI18n();
    defineProps({
        item: {
            type: Object as PropType<CompanyInfo>,
            required: true,
        },
    });

    const emit = defineEmits(['canceled', 'deleted']);
    const dialog = defineModel('dialog', {type: Boolean, default: false});
</script>
