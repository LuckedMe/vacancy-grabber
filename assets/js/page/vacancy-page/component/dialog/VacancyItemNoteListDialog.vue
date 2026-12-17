<template>
    <app-confirm-dialog
        v-if="dialog"
        v-model:dialog="dialog"
        form
        leave-open
        :title="t('VACANCY_NOTE.LIST_TITLE')"
        :btn-confirm-active="btnConfirmActive"
        @canceled="onCanceled"
        @keyup.esc="onCanceled"
        @keyup.enter.prevent
    >
        <template #text>
            <vacancy-item-vacancy-notes-list
                :item="item"
                @deleted="emit('deleted')"
            ></vacancy-item-vacancy-notes-list>
        </template>
    </app-confirm-dialog>
</template>

<script setup lang="ts">
    import {useI18n} from 'vue-i18n';
    import {ref} from 'vue';
    import AppConfirmDialog from '../../../../component/general/app-dialog/AppConfirmDialog.vue';
    import VacancyInfo from '../../../../model/vacancy/VacancyInfo';
    import VacancyItemVacancyNotesList from '../vacancy-item-notes/VacancyItemVacancyNotesList.vue';

    const {t} = useI18n();
    defineProps({
        item: {
            type: VacancyInfo,
            required: true,
        },
    });

    const emit = defineEmits(['canceled', 'deleted']);
    const dialog = defineModel('dialog', {type: Boolean, default: false});
    const btnConfirmActive = ref(false);

    const onCanceled = () => {
        emit('canceled');
    };

</script>
