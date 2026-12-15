<template>
    <app-confirm-dialog
        v-if="dialog"
        v-model:dialog="dialog"
        form
        leave-open
        :title="t('COMPANY_NOTE.ADD_TITLE')"
        :btn-confirm-active="btnConfirmActive"
        @confirmed="onConfirmed"
        @canceled="onCanceled"
        @keyup.esc="onCanceled"
        @keyup.enter.prevent
    >
        <template #text>
            <company-note-form
                :id="companyId"
                ref="form"
                @form:done="onFormDone"
                @form:unable-load="btnConfirmActive = false"
            ></company-note-form>
        </template>
    </app-confirm-dialog>
</template>

<script setup lang="ts">
    import {useI18n} from 'vue-i18n';
    import {ref, useTemplateRef} from 'vue';
    import AppConfirmDialog from '../../../component/general/app-dialog/AppConfirmDialog.vue';
    import {useFlashStore} from '../../../component/general/app-flash/store';
    import CompanyNoteForm from './CompanyNoteForm.vue';

    const {t} = useI18n();
    defineProps({
        companyId: {type: String, required: true},
    });

    const flashStore = useFlashStore();
    const emit = defineEmits(['confirmed', 'canceled']);
    const dialog = defineModel('dialog', {type: Boolean, default: false});
    const form = useTemplateRef('form');

    const btnConfirmActive = ref(true);

    const onConfirmed = () => {
        form.value?.onSubmit();
    };

    const onFormDone = () => {
        flashStore.addSuccess({text: t('COMPANY_NOTE.ADDED')});
        emit('confirmed');
    };

    const onCanceled = () => {
        emit('canceled');
    };
</script>
