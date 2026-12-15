<template>
    <app-confirm-dialog
        v-if="dialog"
        v-model:dialog="dialog"
        form
        leave-open
        :title="t('VACANCY_NOTE.LIST_TITLE')"
        :btn-confirm-active="btnConfirmActive"
        @confirmed="onConfirmed"
        @canceled="onCanceled"
        @keyup.esc="onCanceled"
        @keyup.enter="onConfirmed"
    >
        <template #text>
            <v-sheet class="d-flex" elevation="2">
                <v-tabs
                    v-model="tab"
                    direction="vertical"
                    inset
                    class="mb-2"
                >
                    <v-tab value="one">
                        {{ t('VACANCY_NOTE.TAB_LIST') }}
                    </v-tab>
                    <v-tab value="two">
                        {{ t('VACANCY_NOTE.TAB_CREATE') }}
                    </v-tab>
                </v-tabs>

                <v-tabs-window v-model="tab" class="flex-fill">
                    <v-tabs-window-item value="one">
                        <v-sheet class="pa-5">
                            <v-data-table-server :items-length="0"></v-data-table-server>
                        </v-sheet>
                        <!--                        v-model:page="vacancyPageStore.filters.page as number"-->
                        <!--                        v-model:items-per-page="vacancyPageStore.filters.perPage as number"-->
                        <!--                        v-model:sort-by="tableSortBy"-->
                        <!--                        v-model:items-length="vacancyPageStore.paginator.total as number"-->
                        <!--                        :loading="loading"-->
                        <!--                        :must-sort="true"-->
                        <!--                        :multi-sort="false"-->
                        <!--                        :headers="headers"-->
                        <!--                        :items="items"-->
                        <!--                        :items-per-page-options="itemsPerPageOptions"-->
                        <!--                        @update:options="onTableOptionsUpdated"-->
                    </v-tabs-window-item>
                    <v-tabs-window-item value="two">
                        <v-sheet class="pa-5">
                            <vacancy-item-note-form
                                :id="item?.id as string"
                                ref="form"
                                @form:done="onFormDone"
                                @form:unable-load="btnConfirmActive = false"
                            ></vacancy-item-note-form>
                        </v-sheet>
                    </v-tabs-window-item>
                </v-tabs-window>
            </v-sheet>
        </template>
    </app-confirm-dialog>
</template>

<script setup lang="ts">
    import {useI18n} from 'vue-i18n';
    import {ref, useTemplateRef} from 'vue';
    import AppConfirmDialog from '../../../../component/general/app-dialog/AppConfirmDialog.vue';
    import VacancyInfo from '../../../../model/vacancy/VacancyInfo';
    import {useFlashStore} from '../../../../component/general/app-flash/store';
    import VacancyItemNoteForm from '../form/VacancyItemNoteForm.vue';

    defineProps({
        item: {
            type: VacancyInfo,
            required: true,
        },
    });

    const {t} = useI18n();
    const flashStore = useFlashStore();
    const emit = defineEmits(['confirmed', 'canceled']);
    const dialog = defineModel('dialog', {type: Boolean, default: false});
    const form = useTemplateRef('form');

    const btnConfirmActive = ref(true);

    const tab = ref('one');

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
