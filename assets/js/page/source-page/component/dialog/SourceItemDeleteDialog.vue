<template>
    <app-confirm-dialog
        v-if="dialog"
        v-model:dialog="dialog"
        leave-open
        :title="t('SOURCE.DELETE_TITLE', {name: item?.name})"
        :text="t('SOURCE.DELETE_TEXT', {name: item?.name})"
        delete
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
    import ErrorValidation from '../../../../model/transport-response/ErrorValidation';
    import handleApiResponse from '../../../../module/HandleApiResponse';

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
        const errors = new ErrorValidation();
        const result = await handleApiResponse(sourcePageStore.deleteItem(props.item?.id as string), errors);

        if (!result || errors.message) {
            flashStore.addError({text: errors.message ?? t('SOURCE.DELETE_FAILED')});
            emit('canceled');
            return;
        }

        flashStore.addSuccess({text: t('SOURCE.DELETED')});
        emit('confirmed');
    };

    const onCanceled = () => {
        emit('canceled');
    };
</script>
