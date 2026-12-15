<template>
    <app-confirm-dialog
        v-if="dialog"
        v-model:dialog="dialog"
        :title="t('VACANCY.DELETE_TITLE')"
        :text="t('VACANCY.DELETE_TEXT')"
        leave-open
        delete
        @confirmed="onConfirmed"
        @canceled="onCanceled"
        @keyup.esc="onCanceled"
        @keyup.enter="onConfirmed"
    ></app-confirm-dialog>
</template>

<script setup lang="ts">
    import {useI18n} from 'vue-i18n';
    import {useVacancyPageStore} from '../../store';
    import AppConfirmDialog from '../../../../component/general/app-dialog/AppConfirmDialog.vue';
    import VacancyInfo from '../../../../model/vacancy/VacancyInfo';
    import {useFlashStore} from '../../../../component/general/app-flash/store';
    import ErrorValidation from '../../../../model/transport-response/ErrorValidation';
    import handleApiResponse from '../../../../module/HandleApiResponse';

    const props = defineProps({
        item: {
            type: VacancyInfo,
            required: true,
        },
    });

    const {t} = useI18n();
    const flashStore = useFlashStore();
    const vacancyPageStore = useVacancyPageStore();
    const emit = defineEmits(['confirmed', 'canceled']);
    const dialog = defineModel('dialog', { type: Boolean, default: false });

    const onConfirmed = async () => {
        const errors = new ErrorValidation();
        const result = await handleApiResponse(vacancyPageStore.deleteItem(props.item?.id as string), errors);

        if (!result || errors.message) {
            flashStore.addError({text: errors.message ?? t('VACANCY.DELETE_FAILED')});
            emit('canceled');
            return;
        }

        flashStore.addSuccess({text: t('VACANCY.DELETED')});
        emit('confirmed');
    };

    const onCanceled = () => {
        emit('canceled');
    };
</script>
