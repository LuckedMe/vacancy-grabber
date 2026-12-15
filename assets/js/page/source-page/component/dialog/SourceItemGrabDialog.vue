<template>
    <app-confirm-dialog
        v-if="dialog"
        v-model:dialog="dialog"
        :loading="loading"
        leave-open
        :title="t('SOURCE.GRAB_TITLE', {name: item?.name})"
        @confirmed="onConfirmed"
        @canceled="onCanceled"
        @keyup.esc="onCanceled"
        @keyup.enter="onConfirmed"
    >
        <template #text>
            {{ t('SOURCE.GRAB_TEXT', {name: item.name}) }}
        </template>
    </app-confirm-dialog>
</template>

<script setup lang="ts">
    import {useI18n} from 'vue-i18n';
    import {computed} from 'vue';
    import {useSourcePageStore} from '../../store';
    import AppConfirmDialog from '../../../../component/general/app-dialog/AppConfirmDialog.vue';
    import SourceInfo from '../../../../model/source/SourceInfo';
    import {useFlashStore} from '../../../../component/general/app-flash/store';
    import ErrorValidation from '../../../../model/transport-response/ErrorValidation';
    import handleApiResponse from '../../../../module/HandleApiResponse';
    import RouteGenerator from '../../../../module/RouteGenerator';
    import {camelizeArrayKeys} from '../../../../utils/ArrayUtils';
    import {filterUrlParams} from '../../../../utils/UrlUtils';

    const props = defineProps({
        item: {
            type: SourceInfo,
            required: true,
        },
    });

    const {t} = useI18n();
    const flashStore = useFlashStore();
    const sourcePageStore = useSourcePageStore();
    const loading = computed(() => sourcePageStore.loading);
    const emit = defineEmits(['confirmed', 'canceled']);
    const dialog = defineModel('dialog', { type: Boolean, default: false });

    const onConfirmed = async () => {
        const errors = new ErrorValidation();
        const result = await handleApiResponse(sourcePageStore.grab(props.item?.id as string), errors);

        if (!result || errors.message) {
            flashStore.addError({text: errors.message ?? t('SOURCE.GRAB_FAILED')});
            emit('canceled');
            return;
        }

        const {counterVacancyCreated, counterVacancyUpdated} = camelizeArrayKeys(result.data) as {counterVacancyCreated: number, counterVacancyUpdated: number};

        if (counterVacancyCreated > 0 || counterVacancyUpdated > 0) {
            flashStore.addSuccess({
                text: [
                    t('SOURCE.GRABBED', {name: props.item?.name}),
                    t('SOURCE.GRABBED_CREATED', counterVacancyCreated),
                    t('SOURCE.GRABBED_UPDATED', counterVacancyUpdated),
                ].join('<br>'),
            });
            emit('confirmed');

            const params = filterUrlParams({viewed: 0});
            setTimeout(() => window.location.href = RouteGenerator.generate('web.grab-log', params), 1700);
            return;
        }

        flashStore.addWarning({text: t('SOURCE.GRABBED_NO_CHANGES', {name: props.item?.name})});
        emit('confirmed');
    };

    const onCanceled = () => {
        emit('canceled');
    };
</script>
