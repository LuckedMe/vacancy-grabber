<template>
    <app-confirm-dialog
        v-if="dialog"
        v-model:dialog="dialog"
        leave-open
        :title="(item?.viewed ? t('VACANCY.MARK_NOT_VIEWED_TITLE') : t('VACANCY.MARK_VIEWED_TITLE'))"
        @confirmed="onConfirmed"
        @canceled="onCanceled"
        @keyup.esc="onCanceled"
        @keyup.enter="onConfirmed"
    >
        <template #text>
            <div v-if="item?.title" class="mb-5">{{ item?.title }}</div>
            {{ item?.viewed ? t('VACANCY.MARK_NOT_VIEWED_ASK') : t('VACANCY.MARK_VIEWED_ASK') }}
        </template>
    </app-confirm-dialog>
</template>

<script setup lang="ts">
    import {useI18n} from 'vue-i18n';
    import {useVacancyPageStore} from '../../store';
    import AppConfirmDialog from '../../../../component/general/app-dialog/AppConfirmDialog.vue';
    import VacancyInfo from '../../../../model/vacancy/VacancyInfo';
    import {useFlashStore} from '../../../../component/general/app-flash/store';
    import handleApiResponse from '../../../../module/HandleApiResponse';
    import ErrorValidation from '../../../../model/transport-response/ErrorValidation';

    const props = defineProps({
        item: {
            type: VacancyInfo,
            required: true,
        },
    });

    const flashStore = useFlashStore();
    const {t} = useI18n();
    const vacancyPageStore = useVacancyPageStore();
    const emit = defineEmits(['confirmed', 'canceled']);
    const dialog = defineModel('dialog', { type: Boolean, default: false });

    const onConfirmed = async () => {
        const viewed = !(props.item?.viewed); // convert to boolean, then set the opposite as was before
        const errors = new ErrorValidation();
        const data = {properties: ['viewed'], viewed};
        const result = await handleApiResponse(vacancyPageStore.patch(props.item?.id as string, data), errors);

        if (!result || errors.message) {
            flashStore.addError({text: errors.message ?? t('VACANCY.UPDATE_FAILED')});
            emit('canceled');
            return;
        }

        const message = viewed ? t('VACANCY.MARKED_VIEWED') : t('VACANCY.MARKED_NOT_VIEWED');
        flashStore.addSuccess({text: message});
        emit('confirmed');
    };

    const onCanceled = () => {
        emit('canceled');
    };
</script>
