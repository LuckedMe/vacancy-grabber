<template>
    <app-confirm-dialog
        v-if="dialog"
        v-model:dialog="dialog"
        leave-open
        :title="t('VACANCY.MARK_RESUME_SENT_TITLE')"
        @confirmed="onConfirmed"
        @canceled="onCanceled"
        @keyup.esc="onCanceled"
        @keyup.enter="onConfirmed"
    >
        <template #text>
            <v-card-text>
                {{ item?.viewed ? t('VACANCY.MARK_RESUME_NOT_SENT_ASK') : t('VACANCY.MARK_RESUME_SENT_ASK') }}
            </v-card-text>
            <vacancy-item-resume-sent-form
                :id="item.id"
                ref="form"
                @form:done="onFormDone"
            ></vacancy-item-resume-sent-form>
        </template>
    </app-confirm-dialog>
</template>

<script setup lang="ts">
    import {useI18n} from 'vue-i18n';
    import AppConfirmDialog from '../../../../component/general/app-dialog/AppConfirmDialog.vue';
    import VacancyInfo from '../../../../model/vacancy/VacancyInfo';
    import {useFlashStore} from '../../../../component/general/app-flash/store';
    import VacancyItemResumeSentForm from '../form/VacancyItemResumeSentForm.vue';
    import {useTemplateRef} from 'vue';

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
