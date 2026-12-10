<template>
    <app-confirm-dialog
        v-if="dialog"
        v-model:dialog="dialog"
        leave-open
        title="Add Details"
        :btn-confirm-active="btnConfirmActive"
        width="50%"
        min-width="515px"
        max-width="50%"
        @confirmed="onConfirmed"
        @canceled="onCanceled"
        @keyup.esc="onCanceled"
        @keyup.enter.prevent
    >
        <template #text>
            <vacancy-details-form
                :id="item.id"
                ref="form"
                @form:done="onFormDone"
            ></vacancy-details-form>
        </template>
    </app-confirm-dialog>
</template>

<script setup lang="ts">
    import {ref, useTemplateRef} from 'vue';
    import AppConfirmDialog from '../../../../component/general/app-dialog/AppConfirmDialog.vue';
    import VacancyInfo from '../../../../model/vacancy/VacancyInfo';
    import {useFlashStore} from '../../../../component/general/app-flash/store';
    import VacancyDetailsForm from '../form/VacancyDetailsForm.vue';

    defineProps({
        item: {
            type: VacancyInfo,
            required: true,
        },
    });

    const flashStore = useFlashStore();
    const emit = defineEmits(['confirmed', 'canceled']);
    const dialog = defineModel('dialog', { type: Boolean, default: false });
    const form = useTemplateRef('form');

    const btnConfirmActive = ref(true);

    const onConfirmed = () => {
        form.value?.onSubmit();
    };

    const onFormDone = () => {
        flashStore.addSuccess({text:'Vacancy was successfully updated'});
        emit('confirmed');
    };

    const onCanceled = () => {
        emit('canceled');
    };
</script>
