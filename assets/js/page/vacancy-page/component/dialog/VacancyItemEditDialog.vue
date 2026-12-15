<template>
    <app-confirm-dialog
        v-if="dialog"
        v-model:dialog="dialog"
        form
        leave-open
        :title="t('VACANCY.UPDATE_TITLE')"
        :btn-confirm-active="btnConfirmActive"
        @confirmed="onConfirmed"
        @canceled="onCanceled"
        @keyup.esc="onCanceled"
        @keyup.enter="onConfirmed"
    >
        <template #text>
            <vacancy-item-form
                :id="item?.id"
                ref="form"
                @form:done="onFormDone"
                @form:unable-load="btnConfirmActive = false"
            ></vacancy-item-form>
        </template>
    </app-confirm-dialog>
</template>

<script setup lang="ts">
    import {useI18n} from 'vue-i18n';
    import {ref, useTemplateRef} from 'vue';
    import AppConfirmDialog from '../../../../component/general/app-dialog/AppConfirmDialog.vue';
    import VacancyInfo from '../../../../model/vacancy/VacancyInfo';
    import {useFlashStore} from '../../../../component/general/app-flash/store';
    import VacancyItemForm from '../form/VacancyItemForm.vue';

    defineProps({
        item: {
            type: VacancyInfo,
            required: true,
        },
    });

    const {t} = useI18n();
    const flashStore = useFlashStore();
    const emit = defineEmits(['confirmed', 'canceled']);
    const dialog = defineModel('dialog', { type: Boolean, default: false });
    const form = useTemplateRef('form');

    const btnConfirmActive = ref(true);

    const onConfirmed = () => {
        form.value?.onSubmit();
    };

    const onFormDone = () => {
        flashStore.addSuccess({text: t('VACANCY.UPDATED')});
        emit('confirmed');
    };

    const onCanceled = () => {
        emit('canceled');
    };
</script>
