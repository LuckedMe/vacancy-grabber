<template>
    <app-confirm-dialog
        v-if="dialog"
        v-model:dialog="dialog"
        form
        leave-open
        :title="t('COMPANY.NOTES_TITLE')"
        :subtitle="item.companyName as string"
        :btn-confirm-active="false"
        @canceled="emit('canceled')"
        @keyup.esc="emit('canceled')"
        @keyup.enter.prevent
    >
        <template #text>
            <company-notes-list
                :company-id="item.companyId as string"
                @deleted="emit('deleted')"
            ></company-notes-list>
        </template>
    </app-confirm-dialog>
</template>

<script setup lang="ts">
    import {useI18n} from 'vue-i18n';
    import AppConfirmDialog from '../../../../component/general/app-dialog/AppConfirmDialog.vue';
    import CompanyNotesList from '../../../../component/general/company-notes/CompanyNotesList.vue';
    import VacancyInfo from '../../../../model/vacancy/VacancyInfo';

    const {t} = useI18n();
    defineProps({
        item: {
            type: VacancyInfo,
            required: true,
        },
    });

    const emit = defineEmits(['canceled', 'deleted']);
    const dialog = defineModel('dialog', {type: Boolean, default: false});
</script>
