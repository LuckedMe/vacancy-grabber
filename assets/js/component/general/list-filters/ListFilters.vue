<template>
    <v-form
        ref="form"
        class="list-filters mt-3"
        validate-on="submit"
        :loading="loading"
        @submit.prevent="onSubmit"
    >
        <div v-if="formErrors.message" class="text-red mb-2">
            {{ formErrors.message }}
        </div>

        <div class="d-flex flex-wrap align-center ga-3">
            <!-- a submit button inside a field never submits the form, so Enter and the icon search themselves -->
            <v-text-field
                v-model="values.query"
                class="list-filters-search"
                :rules="formRules.query"
                :loading="loading"
                :disabled="loading"
                clearable
                :label="t('LIST.SEARCH')"
                hide-details="auto"
                @click:clear="onSearchClear"
                @keydown.enter.prevent="onSubmit"
            >
                <template #append-inner>
                    <v-btn
                        :icon="mdiMagnify"
                        :aria-label="t('LIST.SEARCH')"
                        variant="text"
                        density="comfortable"
                        @click="onSubmit"
                    ></v-btn>
                </template>
            </v-text-field>

            <v-btn
                v-if="fields.length"
                :text="chips.length ? t('LIST.FILTERS_ACTIVE', {count: chips.length}) : t('LIST.FILTERS')"
                :prepend-icon="mdiFilterVariant"
                :aria-expanded="isOpen"
                :variant="isOpen ? 'flat' : 'tonal'"
                color="secondary"
                @click="isOpen = !isOpen"
            ></v-btn>

            <slot name="actions"></slot>

            <strong class="text-medium-emphasis">{{ t('LIST.TOTAL_ROWS', {total}) }}</strong>
        </div>

        <div v-if="chips.length || values.query" class="d-flex flex-wrap align-center ga-2 mt-3">
            <v-chip
                v-for="chip in chips"
                :key="chip.key"
                closable
                :close-label="t('LIST.REMOVE_FILTER', {name: chip.label})"
                :disabled="loading"
                @click:close="onRemove(chip.key)"
            >
                {{ chip.label }}: {{ chip.value }}
            </v-chip>

            <v-btn
                :text="t('LIST.CLEAR_ALL')"
                variant="text"
                color="secondary"
                size="small"
                :disabled="loading"
                @click="onReset"
            ></v-btn>
        </div>

        <!-- hidden, not removed: the fields stay registered in the form and show their errors -->
        <v-sheet v-if="fields.length" v-show="isOpen" class="list-filters-panel mt-3 pa-3" border rounded>
            <template v-for="group in groups" :key="group.title">
                <template v-if="isGrouped">
                    <v-btn
                        v-if="xs"
                        :text="group.title"
                        :append-icon="openGroup === group.title ? mdiChevronUp : mdiChevronDown"
                        :aria-expanded="openGroup === group.title"
                        class="justify-space-between"
                        variant="text"
                        block
                        @click="openGroup = openGroup === group.title ? null : group.title"
                    ></v-btn>
                    <div v-else class="text-subtitle-2 mb-2">
                        {{ group.title }}
                    </div>
                </template>

                <v-row v-show="!isGrouped || !xs || openGroup === group.title" density="compact" class="mb-2">
                    <v-col v-for="field in group.fields" :key="field.key" cols="12" sm="6" md="3">
                        <v-text-field
                            v-if="field.items === undefined"
                            v-model="values[field.key]"
                            :rules="formRules[field.key]"
                            :loading="loading"
                            :disabled="loading"
                            :label="field.label"
                            clearable
                            type="date"
                            density="compact"
                            hide-details="auto"
                            @update:model-value="onUpdate()"
                        ></v-text-field>
                        <v-autocomplete
                            v-else
                            v-model="values[field.key]"
                            :rules="formRules[field.key]"
                            :loading="loading"
                            :disabled="loading"
                            :items="field.items"
                            :label="field.label"
                            clearable
                            :placeholder="t('LIST.ALL')"
                            autocomplete="off"
                            density="compact"
                            hide-details="auto"
                            @update:model-value="onUpdate()"
                        ></v-autocomplete>
                    </v-col>
                </v-row>
            </template>
        </v-sheet>
    </v-form>
</template>

<script setup lang="ts">
    import {useI18n} from 'vue-i18n';
    import {computed, nextTick, onMounted, type PropType, ref, useTemplateRef, watch} from 'vue';
    import {useDisplay} from 'vuetify';
    import {mdiChevronDown, mdiChevronUp, mdiFilterVariant, mdiMagnify} from '@mdi/js';
    import {useFlashStore} from '../app-flash/store';
    import {clearFormErrors, parseErrorValidation} from '../../../module/HandleApiResponse';
    import ErrorValidation from '../../../model/transport-response/ErrorValidation';
    import type {FilterGroup} from './types';

    const {t} = useI18n();
    const props = defineProps({
        // the filters object of the page's store: the bar writes into it
        filters: {type: Object, required: true},
        errors: {type: Object as PropType<ErrorValidation>, required: true},
        loading: {type: Boolean, default: false},
        total: {type: Number as PropType<number | null>, default: null},
        groups: {type: Array as PropType<FilterGroup[]>, default: () => []},
    });

    const emit = defineEmits(['submit', 'update', 'reset']);
    const flashStore = useFlashStore();

    const values = computed(() => props.filters as {reset: () => void, [key: string]: unknown});
    const fields = computed(() => props.groups.flatMap(group => group.fields));
    const isGrouped = computed(() => props.groups.length > 1);

    const formErrors = computed(() => {
        const {message, fields} = props.errors;

        return new ErrorValidation(
            message,
            Object.fromEntries(Object.entries(fields).map(([key, value]) => [key, value ?? null])),
        );
    });

    const formRules = computed(() => Object.fromEntries(
        ['query', ...fields.value.map(field => field.key)]
            .map(key => [key, [() => formErrors.value.fields[key] ?? true]]),
    ));

    // the active filters; the search text is not one of them, it is visible in its own field
    const chips = computed(() => fields.value.flatMap(field => {
        const value = values.value[field.key];

        if (value === null || value === undefined || value === '') {
            return [];
        }

        const option = field.items?.find(item => item.value === String(value));

        return [{key: field.key, label: field.chip ?? field.label, value: option?.title ?? String(value)}];
    }));

    const form = useTemplateRef('form');
    const {xs} = useDisplay();
    const isOpen = ref(false);
    const openGroup = ref(null as string | null);

    // an error on a field of the closed panel must not stay unseen
    watch(
        formErrors,
        () => {
            const group = props.groups.find(g => g.fields.some(field => formErrors.value.fields[field.key]));

            if (group) {
                isOpen.value = true;
                openGroup.value = group.title;
            }
        },
        {immediate: true, deep: true},
    );

    watch(
        () => props.errors,
        async () => {
            parseErrorValidation(props.errors, formErrors.value);
            await form.value?.validate();
        },
        {deep: true},
    );

    onMounted(async () => {
        parseErrorValidation(props.errors, formErrors.value);
        await form.value?.validate();
    });

    const onReset = () => {
        values.value.reset();
        emit('reset');
    };

    const onUpdate = () => {
        form.value?.resetValidation();
        emit('update');
    };

    const onRemove = (key: string) => {
        values.value[key] = null;
        onUpdate();
    };

    const onSubmit = async () => {
        clearFormErrors(formErrors.value);
        form.value?.resetValidation();
        const {valid: formIsValid} = await form.value?.validate() ?? {valid: false};

        if (!formIsValid) {
            flashStore.addError({text: formErrors.value.message});
            return;
        }

        emit('submit');
    };

    const onSearchClear = async () => {
        // the field empties its value after this event
        await nextTick();
        await onSubmit();
    };
</script>

<style lang="scss">
    // the search takes what the buttons leave, and a whole line on a phone
    .list-filters-search {
        flex: 1 1 260px;
    }
</style>
