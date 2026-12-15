<template>
    <app-confirm-dialog
        v-if="dialog"
        v-model:dialog="dialog"
        leave-open
        :title="(item?.active ? t('SOURCE.DEACTIVATE') : t('SOURCE.ACTIVATE')) + ': ' + item?.name"
        @confirmed="onConfirmed"
        @canceled="onCanceled"
        @keyup.esc="onCanceled"
        @keyup.enter="onConfirmed"
    ></app-confirm-dialog>
</template>

<script setup lang="ts">
    import {useI18n} from 'vue-i18n';
    import {useSourcePageStore} from '../../store';
    import AppConfirmDialog from '../../../../component/general/app-dialog/AppConfirmDialog.vue';
    import SourceInfo from '../../../../model/source/SourceInfo';
    import {useFlashStore} from '../../../../component/general/app-flash/store';
    import handleApiResponse from '../../../../module/HandleApiResponse';
    import ErrorValidation from '../../../../model/transport-response/ErrorValidation';

    const props = defineProps({
        item: {
            type: SourceInfo,
            required: true,
        },
    });

    const {t} = useI18n();
    const flashStore = useFlashStore();
    const sourcePageStore = useSourcePageStore();
    const emit = defineEmits(['confirmed', 'canceled']);
    const dialog = defineModel('dialog', { type: Boolean, default: false });

    const onConfirmed = async () => {
        const active = !(props.item?.active); // convert to boolean, then set the opposite as was before
        const errors = new ErrorValidation();
        const data = {properties: ['active'], active};
        const result = await handleApiResponse(sourcePageStore.patch(props.item?.id as string, data), errors);

        if (!result || errors.message) {
            flashStore.addError({text: errors.message ?? t('SOURCE.UPDATE_FAILED')});
            emit('canceled');
            return;
        }

        const message = active ? t('SOURCE.ACTIVATED') : t('SOURCE.DEACTIVATED');
        flashStore.addSuccess({text: message});
        emit('confirmed');
    };

    const onCanceled = () => {
        emit('canceled');
    };
</script>
