<template>
    <v-row>
        <v-col cols="12" sm="9">
            <v-expansion-panels :loading="loading">
                <v-expansion-panel :loading="loading">
                    <template #title>
                        <h3>Filters (total rows: {{ vacancyPageStore.paginator.total }})</h3>
                    </template>
                    <template #text>
                        <vacancy-page-filters
                            @filters:reset="onFiltersReset"
                            @filters:update="onFiltersUpdate"
                            @filters:submit="onFiltersSubmit"
                            @create:button="handleDialogActivator('create', null)"
                        ></vacancy-page-filters>
                    </template>
                </v-expansion-panel>
            </v-expansion-panels>
        </v-col>

        <v-col cols="12" sm="3" style="min-width: 150px;">
            <v-btn
                text="Create"
                :loading="loading"
                :disabled="loading"
                color="primary"
                class="ml-5 text-right"
                @click="handleDialogActivator('create', null)"
            ></v-btn>
        </v-col>
    </v-row>

    <v-divider class="mt-5"></v-divider>

    <v-data-table-server
        v-model:page="vacancyPageStore.filters.page as number"
        v-model:items-per-page="vacancyPageStore.filters.perPage as number"
        v-model:items-length="vacancyPageStore.paginator.total as number"
        v-model:sort-by="tableSortBy"
        v-model:expanded="expanded"
        :cell-props="cellProps"
        :mobile="stacked"
        class="vacancy-table"
        :loading="loading"
        :must-sort="true"
        :multi-sort="false"
        :headers="headers"
        :items="items"
        :items-per-page-options="itemsPerPageOptions"
        item-value="id"
        @update:options="onTableOptionsUpdated"
    >
        <template #item.description="{ item: entry }">
            <div :class="{'d-flex flex-wrap align-center ga-2': !stacked}">
                <v-switch
                    v-model="entry.viewed"
                    :class="{'flex-grow-0': !stacked, 'mr-5': true}"
                    :hide-details="!stacked"
                    :loading="loading"
                    :true-icon="mdiCheck"
                    :false-icon="mdiClose"
                    color="success"
                    size="x-large"
                    @update:model-value="handleDialogActivator('viewed', entry)"
                ></v-switch>

                <span v-if="entry.companyName">
                    <strong><a :href="'/vacancies?company=' + entry.companyId">{{ entry.companyName }}</a></strong>
                </span>
                <span v-else>No Company</span>

                <span v-if="entry.sourceName">
                    ({{ entry.sourceName }})
                </span>

                <span v-if="entry.externalId">
                    externalId: <strong>{{ entry.externalId }}</strong>
                </span>

                <span v-if="entry.salary">
                    salary: <strong>{{ entry.salary }}</strong>
                </span>
            </div>

            <div v-if="entry.title">
                <strong v-if="entry.url">
                    <a :href="entry.url" target="_blank">{{ entry.title }}</a>
                </strong>
                <strong v-else>{{ entry.title }}</strong>
            </div>

            <div>
                <app-html :html="entry.description" :max-width="null"></app-html>
            </div>

            <v-card-actions :class="['mb-5', {'flex-wrap': stacked}]" style="position: relative; left: -10px;">
                <v-btn
                    text="Add Details"
                    :prepend-icon="mdiNotePlus"
                    variant="tonal"
                    color="primary"
                    @click.prevent="handleDialogActivator('details', entry)"
                >
                </v-btn>

                <v-btn
                    text="Add Vacancy Note "
                    :prepend-icon="mdiNotePlus"
                    variant="tonal"
                    color="primary"
                    @click.prevent="handleDialogActivator('noteVacancyCreate', entry)"
                >
                </v-btn>

                <v-btn
                    v-if="entry.companyId"
                    text="Add Company Note"
                    :prepend-icon="mdiNotePlus"
                    variant="tonal"
                    color="primary"
                    @click.prevent="handleDialogActivator('noteCompanyCreate', entry)"
                >
                </v-btn>

                <v-btn
                    :text="'Latest Notes: ' + ((entry.notesCount ?? 0) + (entry.companyNotesCount ?? 0))"
                    :disabled="entry.notesCount == 0 && entry.companyNotesCount == 0"
                    :prepend-icon="isExpanded(entry) ? mdiChevronUp : mdiChevronDown"
                    variant="tonal"
                    color="primary"
                    @click.prevent="toggleExpanded(entry)"
                >
                </v-btn>

                <v-btn
                    :text="'Notes: ' + ((entry.notesCount ?? 0) + (entry.companyNotesCount ?? 0))"
                    :disabled="entry.notesCount == 0 && entry.companyNotesCount == 0"
                    :prepend-icon="mdiViewList"
                    variant="tonal"
                    color="primary"
                    @click.prevent="handleDialogActivator('noteList', entry)"
                >
                </v-btn>

                <v-btn
                    :text="`Status: ` + entry.status "
                    :prepend-icon="mdiFormSelect"
                    variant="tonal"
                    color="primary"
                    @click.prevent="handleDialogActivator('status', entry)"
                >
                </v-btn>

                <v-btn
                    text="Edit"
                    color="primary"
                    variant="tonal"
                    :prepend-icon="mdiPencil"
                    @click.prevent="handleDialogActivator('edit', entry)"
                ></v-btn>

                <v-btn
                    text="Delete"
                    color="error"
                    variant="tonal"
                    :prepend-icon="mdiDelete"
                    @click.prevent="handleDialogActivator('delete', entry)"
                ></v-btn>
            </v-card-actions>
        </template>

        <template #item.resume_sent_at="{ item: entry }">
            <v-switch
                v-if="!entry.resumeSentAt"
                :model-value="false"
                :loading="loading"
                :true-icon="mdiCheck"
                :false-icon="mdiClose"
                color="success"
                size="x-large"
                @update:model-value="handleDialogActivator('resumeSent', entry)"
            ></v-switch>
            <v-btn
                v-else
                color="success"
                variant="tonal"
                prepend-icon="$success"
                @click="handleDialogActivator('resumeSent', entry)"
            >
                SentAt: {{ formatDateTime(entry.resumeSentAt) }}
            </v-btn>

            <div v-if="entry.resumeSentAt">
                <strong v-if="dayjs().diff(entry.resumeSentAt, 'day') === 0">Sent: Today</strong>
                <strong v-else-if="dayjs().diff(entry.resumeSentAt, 'day') === 1">Sent: Yesterday</strong>
                <strong v-else>Sent: {{ dayjs().diff(entry.resumeSentAt, 'day') }} days ago</strong>
            </div>

            <div v-if="entry.deadLineAt">
                <strong v-if="entry.deadLineAt?.diff(dayjs(), 'day') === 0">Dead Line: Today</strong>
                <strong v-else-if="entry.deadLineAt?.diff(dayjs(), 'day') === 1">Dead Line: Tomorrow</strong>
                <strong v-else>Dead Line: {{ entry.deadLineAt?.diff(dayjs(), 'day') }} days</strong>
            </div>
        </template>

        <template #item.created_at="{ item: entry }">
            {{ formatDateTime(entry.createdAt) }}
        </template>

        <template #expanded-row="{ columns, item: entry }">
            <tr class="mb-15">
                <td :colspan="3" class="py-3">
                    <template v-if="entry.companyNotesCount">
                        <h3 class="mb-2">
                            Company Notes: {{ entry.companyNotesCount }}
                        </h3>
                        <vacancy-item-company-notes-list
                            :key="entry.companyNotesCount"
                            :item="entry"
                            @deleted="loadCollection"
                        ></vacancy-item-company-notes-list>
                    </template>

                    <template v-if="entry.notesCount">
                        <h3 class="mb-2">
                            Vacancy Notes: {{ entry.notesCount }}
                        </h3>
                        <vacancy-item-vacancy-notes-list
                            :key="entry.notesCount"
                            :item="entry"
                            @deleted="loadCollection"
                        ></vacancy-item-vacancy-notes-list>
                    </template>
                </td>
            </tr>
        </template>
    </v-data-table-server>

    <vacancy-item-viewed-dialog
        v-if="dialogs.viewed.model"
        v-model:dialog="dialogs.viewed.model"
        :item="item as VacancyInfo"
        @confirmed="handleDialogDeActivator('viewed', true)"
        @canceled="handleDialogDeActivator('viewed', false)"
    ></vacancy-item-viewed-dialog>

    <vacancy-item-resume-sent-dialog
        v-if="dialogs.resumeSent.model"
        v-model:dialog="dialogs.resumeSent.model"
        :item="item as VacancyInfo"
        @confirmed="handleDialogDeActivator('resumeSent', true)"
        @canceled="handleDialogDeActivator('resumeSent', false)"
    ></vacancy-item-resume-sent-dialog>

    <vacancy-item-status-dialog
        v-if="dialogs.status.model"
        v-model:dialog="dialogs.status.model"
        :item="item as VacancyInfo"
        @confirmed="handleDialogDeActivator('status', true)"
        @canceled="handleDialogDeActivator('status', false)"
    ></vacancy-item-status-dialog>

    <vacancy-item-create-dialog
        v-if="dialogs.create.model"
        v-model:dialog="dialogs.create.model"
        :item="item as VacancyInfo"
        @confirmed="handleDialogDeActivator('create', true)"
        @canceled="handleDialogDeActivator('create', false)"
    ></vacancy-item-create-dialog>

    <vacancy-item-edit-dialog
        v-if="dialogs.edit.model"
        v-model:dialog="dialogs.edit.model"
        :item="item as VacancyInfo"
        @confirmed="handleDialogDeActivator('edit', true)"
        @canceled="handleDialogDeActivator('edit', false)"
    ></vacancy-item-edit-dialog>

    <vacancy-item-delete-dialog
        v-if="dialogs.delete.model"
        v-model:dialog="dialogs.delete.model"
        :item="item as VacancyInfo"
        @confirmed="handleDialogDeActivator('delete', true)"
        @canceled="handleDialogDeActivator('delete', false)"
    ></vacancy-item-delete-dialog>

    <vacancy-item-note-list-dialog
        v-if="dialogs.noteList.model"
        v-model:dialog="dialogs.noteList.model"
        :item="item as VacancyInfo"
        @deleted="loadCollection"
        @confirmed="handleDialogDeActivator('noteList', true)"
        @canceled="handleDialogDeActivator('noteList', false)"
    ></vacancy-item-note-list-dialog>

    <vacancy-item-note-create-dialog
        v-if="dialogs.noteVacancyCreate.model"
        v-model:dialog="dialogs.noteVacancyCreate.model"
        :item="item as VacancyInfo"
        @confirmed="handleDialogDeActivator('noteVacancyCreate', true)"
        @canceled="handleDialogDeActivator('noteVacancyCreate', false)"
    ></vacancy-item-note-create-dialog>

    <vacancy-item-company-note-create-dialog
        v-if="dialogs.noteCompanyCreate.model"
        v-model:dialog="dialogs.noteCompanyCreate.model"
        :item="item as VacancyInfo"
        @confirmed="handleDialogDeActivator('noteCompanyCreate', true)"
        @canceled="handleDialogDeActivator('noteCompanyCreate', false)"
    ></vacancy-item-company-note-create-dialog>

    <vacancy-item-details-dialog
        v-if="dialogs.details.model"
        v-model:dialog="dialogs.details.model"
        :item="item as VacancyInfo"
        @confirmed="handleDialogDeActivator('details', true)"
        @canceled="handleDialogDeActivator('details', false)"
    ></vacancy-item-details-dialog>
</template>

<script setup lang="ts">
    import {computed, ref, watch} from 'vue';
    import {useDisplay} from 'vuetify';
    import {useVacancyPageStore} from '../store';
    import {itemsPerPageOptions} from '../../../utils/itemsPerPageOptions';
    import VacancyPageFilters from './VacancyPageFilters.vue';
    import VacancyInfo from '../../../model/vacancy/VacancyInfo';
    import VacancyItemViewedDialog from './dialog/VacancyItemViewedDialog.vue';
    import VacancyItemResumeSentDialog from './dialog/VacancyItemResumeSentDialog.vue';
    import VacancyItemStatusDialog from './dialog/VacancyItemStatusDialog.vue';
    import VacancyItemEditDialog from './dialog/VacancyItemEditDialog.vue';
    import VacancyItemDeleteDialog from './dialog/VacancyItemDeleteDialog.vue';
    import VacancyItemCreateDialog from './dialog/VacancyItemCreateDialog.vue';
    import BaseCollectionTableOptions, {SortByInterface} from '../../../types/BaseCollectionTableOptions';
    import {formatDateTime} from '../../../utils/DateUtils';
    import {clearFormErrors, processApiResponse} from '../../../module/HandleApiResponse';
    import VacancyInfoCollectionFactory from '../../../model-factory/vacancy/VacancyInfoCollectionFactory';
    import VacancyInfoCollection from '../../../model/vacancy/VacancyInfoCollection';
    import ErrorResponse from '../../../model/transport-response/ErrorResponse';
    import {useFlashStore} from '../../../component/general/app-flash/store';
    import _debounce from 'lodash/debounce';
    import _cloneDeep from 'lodash/cloneDeep';
    import {
        mdiCheck,
        mdiChevronDown,
        mdiChevronUp,
        mdiClose,
        mdiDelete,
        mdiFormSelect,
        mdiNotePlus,
        mdiPencil, mdiViewList,
    } from '@mdi/js';
    import VacancyItemNoteCreateDialog from './dialog/VacancyItemNoteCreateDialog.vue';
    import VacancyItemNoteListDialog from './dialog/VacancyItemNoteListDialog.vue';
    import VacancyItemDetailsDialog from './dialog/VacancyItemDetailsDialog.vue';
    import dayjs from 'dayjs';
    import {scrollToDataTable} from '../../../utils/ScrollUtils';
    import VacancyItemCompanyNotesList from './vacancy-item-notes/VacancyItemCompanyNotesList.vue';
    import VacancyItemVacancyNotesList from './vacancy-item-notes/VacancyItemVacancyNotesList.vue';
    import AppHtml from '../../../component/general/AppHtml.vue';
    import VacancyItemCompanyNoteCreateDialog from './dialog/VacancyItemCompanyNoteCreateDialog.vue';

    const vacancyPageStore = useVacancyPageStore();
    const loading = computed(() => vacancyPageStore.loading);
    const flashStore = useFlashStore();

    // the full table needs about 1220px: below that every vacancy is shown as a stacked block
    const {width} = useDisplay();
    const stacked = computed(() => width.value < 850);
    const cellProps = ({column}: { column: { key: string | null } }) => ({class: ['align-top', `vacancy-cell-${column.key}`]});

    const headers = computed(() => [
        {title: 'Vacancy Description', key: 'description', sortable: vacancyPageStore.hasSortBy('description')},
        {title: 'Resume Sent At', key: 'resume_sent_at', sortable: vacancyPageStore.hasSortBy('resume_sent_at'), width: '100px'},
        {title: 'Created At', key: 'created_at', sortable: vacancyPageStore.hasSortBy('created_at'), width: '100px'},
    ]);

    const item = ref(null as VacancyInfo | null);
    const items = ref([] as VacancyInfo[]);
    const expanded = ref([] as string[]);
    const isExpanded = (row: VacancyInfo): boolean => expanded.value.includes(row.id);
    const toggleExpanded = (row: VacancyInfo): void => {
        expanded.value = isExpanded(row)
            ? expanded.value.filter(id => id !== row.id)
            : [...expanded.value, row.id];
    };

    // made a copy, items could be changed separated from original version
    const cloneItems = () => _cloneDeep(vacancyPageStore.items).map(item => ({
        ...item,
        isResumeSent: item.resumeSentAt !== null,
    }));
    const loadCollection = _debounce(async () => {
        clearFormErrors(vacancyPageStore.errors);
        await processApiResponse(vacancyPageStore.loadCollection(), vacancyPageStore.errors, new VacancyInfoCollectionFactory())
            .then((data: VacancyInfoCollection) => {
                // update the originally loaded items
                vacancyPageStore.items = data.items;
                vacancyPageStore.paginator = data.paginator;
                vacancyPageStore.availableSortBy = data.filters?.availableSortBy || [];
                vacancyPageStore.availableFilters = {...vacancyPageStore.availableFilters, ...data.filters?.availableFilters ?? {}};
                // update sort
                // vacancyPageStore.filters.sort = data.filters?.sort ?? null;
                // tableSortBy.value = vacancyPageStore.filters.sortBy;
            }, (response: ErrorResponse) => {
                flashStore.addError({text: response.message});
            });
    }, 300);

    watch(
        () => vacancyPageStore.items,
        () => {
            items.value = cloneItems();

            // the notes dialog shows the counts of its vacancy: give it the reloaded one
            if (dialogs.value.noteList.model) {
                item.value = items.value.find(row => row.id === item.value?.id) ?? item.value;
            }
        },
        {deep: true},
    );

    const onFiltersReset = (): void => {
        onFiltersSubmit();
    };

    const onFiltersUpdate = (): void => {
        vacancyPageStore.filters.pushUrlParams();
        loadCollection();
    };

    const onFiltersSubmit = (): void => {
        vacancyPageStore.filters.page = 1;
        vacancyPageStore.filters.pushUrlParams();
        loadCollection();
    };

    const tableSortBy = ref(vacancyPageStore.filters.sortBy as SortByInterface[]);
    const onTableOptionsUpdated = (options: BaseCollectionTableOptions) => {
        const [sort] = options.sortBy || [] as SortByInterface[];
        vacancyPageStore.filters.sort = sort?.key && sort?.order ? `${sort.key} ${sort.order}` : null;
        vacancyPageStore.filters.pushUrlParams();
        loadCollection();
        scrollToDataTable();
    };

    // dialogs
    const dialogs = ref({
        viewed: {model: false},
        resumeSent: {model: false},
        status: {model: false},
        edit: {model: false},
        delete: {model: false},
        create: {model: false},
        noteList: {model: false},
        noteVacancyCreate: {model: false},
        noteCompanyCreate: {model: false},
        details: {model: false},
    });

    const handleDialogActivator = (action: string, activatorItem: VacancyInfo | null) => {
        item.value = activatorItem;

        // open dialog
        dialogs.value[action] && (dialogs.value[action].model = true);
    };

    const handleDialogDeActivator = (action: string, confirmed: boolean): void => {
        // restore
        if (!confirmed) {
            item.value = null;
            items.value = cloneItems();
            dialogs.value[action] && (dialogs.value[action].model = false);

            return;
        }

        setTimeout(() => {
            Promise
                .all([loadCollection()])
                .then(() => {
                    item.value = null;
                    // close dialog
                    dialogs.value[action] && (dialogs.value[action].model = false);
                });
        }, 300);
    };
</script>

<style lang="scss">
    .v-data-table__tbody td {
        padding-top: 20px;
        vertical-align: top;
    }

    // stacked layout: the description and the buttons take the whole width under their label
    .vacancy-table .v-data-table__tr--mobile {
        > .vacancy-cell-description,
        > .vacancy-cell-actions {
            grid-template-columns: minmax(0, 1fr);

            .v-data-table__td-value {
                justify-self: start;
                text-align: start;
                min-width: 0;
            }
        }
    }
</style>
