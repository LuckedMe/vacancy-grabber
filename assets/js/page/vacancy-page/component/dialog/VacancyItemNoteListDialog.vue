<template>
    <app-confirm-dialog
        v-if="dialog"
        v-model:dialog="dialog"
        form
        leave-open
        :title="t('VACANCY_NOTE.LIST_TITLE')"
        :btn-confirm-active="btnConfirmActive"
        @confirmed="onCanceled"
        @canceled="onCanceled"
        @keyup.esc="onCanceled"
        @keyup.enter.prevent
    >
        <template #text>
            <template v-if="(item.companyNotesCount ?? 0) > 0">
                <h3 class="mb-2">
                    {{ t('VACANCY.COMPANY_NOTES_COUNT', {count: item.companyNotesCount}) }}
                </h3>
                <company-notes-list
                    :company-id="item.companyId as string"
                    @deleted="emit('deleted')"
                ></company-notes-list>
            </template>

            <template v-if="(item.notesCount ?? 0) > 0">
                <h3 class="mb-2">
                    {{ t('VACANCY.VACANCY_NOTES_COUNT', {count: item.notesCount}) }}
                </h3>
                <vacancy-item-vacancy-notes-list
                    :item="item"
                    @deleted="emit('deleted')"
                ></vacancy-item-vacancy-notes-list>
            </template>
        </template>
    </app-confirm-dialog>
</template>

<script setup lang="ts">
    import {useI18n} from 'vue-i18n';
    import {ref} from 'vue';
    import AppConfirmDialog from '../../../../component/general/app-dialog/AppConfirmDialog.vue';
    import VacancyInfo from '../../../../model/vacancy/VacancyInfo';
    import VacancyItemVacancyNotesList from '../vacancy-item-notes/VacancyItemVacancyNotesList.vue';
    import CompanyNotesList from '../../../../component/general/company-notes/CompanyNotesList.vue';

    const {t} = useI18n();
    defineProps({
        item: {
            type: VacancyInfo,
            required: true,
        },
    });

    const emit = defineEmits(['confirmed', 'canceled', 'deleted']);
    const dialog = defineModel('dialog', {type: Boolean, default: false});
    const btnConfirmActive = ref(false);

    const onCanceled = () => {
        emit('canceled');
    };

</script>
