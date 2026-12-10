<template>
    <v-card-text>
        <div class="v-col-md-12 v-col-lg-9 v-col-xl-8 v-col-xxl-6">
            <v-form
                ref="form"
                validate-on="submit"
                :loading="loading"
                @submit.prevent="onSubmit"
            >
                <v-row v-if="formErrors.message">
                    <v-col cols="auto">
                        <div class="text-red">
                            {{ formErrors.message }}
                        </div>
                    </v-col>
                </v-row>

                <v-row>
                    <v-col cols="auto" style="min-width: 200px;">
                        <v-text-field
                            v-model="sourcePageStore.filters.startDay"
                            :rules="formRules.startDay as string[]"
                            :loading="loading"
                            :disabled="loading"
                            clearable
                            type="date"
                            label="Start Day"
                            @update:model-value="onUpdate()"
                        ></v-text-field>
                    </v-col>

                    <v-col cols="auto" style="min-width: 200px;">
                        <v-text-field
                            v-model="sourcePageStore.filters.endDay"
                            :rules="formRules.endDay as string[]"
                            :loading="loading"
                            :disabled="loading"
                            clearable
                            type="date"
                            label="Start Day"
                            @update:model-value="onUpdate()"
                        ></v-text-field>
                    </v-col>

                    <v-col cols="auto" style="min-width: 200px;">
                        <v-autocomplete
                            v-model="sourcePageStore.filters.active"
                            :rules="formRules.active as string[]"
                            :loading="loading"
                            :disabled="loading"
                            :items="itemsActiveFiltersOptions"
                            clearable
                            label="Is Active?"
                            placeholder="All"
                            @update:model-value="onUpdate()"
                        ></v-autocomplete>
                    </v-col>
                </v-row>

                <v-divider class="my-2"></v-divider>

                <v-row>
                    <v-col cols="auto" style="min-width: 200px;">
                        <v-text-field
                            v-model="sourcePageStore.filters.query"
                            :rules="formRules.query as string[]"
                            :loading="loading"
                            :disabled="loading"
                            clearable
                            label="Search"
                            placeholder="Search"
                        ></v-text-field>
                    </v-col>

                    <v-col cols="auto" style="min-width: 200px;">
                        <v-btn
                            text="Search"
                            :loading="loading"
                            :disabled="loading"
                            color="secondary"
                            class="ml-5 text-right"
                            type="submit"
                        ></v-btn>
                    </v-col>

                    <v-col cols="auto" style="min-width: 200px;">
                        <v-btn
                            text="Reset"
                            :loading="loading"
                            :disabled="loading"
                            color="secondary"
                            class="ml-5 text-right"
                            variant="tonal"
                            @click="onReset"
                        ></v-btn>
                    </v-col>
                </v-row>
            </v-form>
        </div>
    </v-card-text>
</template>

<script setup lang="ts">
    import {computed, onMounted, useTemplateRef, watch} from 'vue';
    import {useSourcePageStore} from '../store';
    import {itemsActiveFiltersOptions} from '../../../utils/itemsActiveOptions';
    import {useFlashStore} from '../../../component/general/app-flash/store';
    import {clearFormErrors, parseErrorValidation} from '../../../module/HandleApiResponse';

    const flashStore = useFlashStore();
    const sourcePageStore = useSourcePageStore();
    const emit = defineEmits(['filters:submit', 'filters:update', 'filters:reset', 'create:button']);
    const loading = computed(() => sourcePageStore.loading);

    onMounted(async () => {
        parseErrorValidation(sourcePageStore.errors, formErrors.value);
        await form.value.validate();
    });

    const form = useTemplateRef('form');

    interface formErrorsInterface {
        message: string | null,
        fields: {
            query: string | null,
            viewed: string | null,
            startDay: string | null,
            endDay: string | null,
            active: boolean | null,
        },
    }

    const formErrors = computed<formErrorsInterface>(() => {
        const {message, fields} = sourcePageStore.errors;
        return {
            message: message ?? null,
            fields: Object.fromEntries(
                Object.entries(fields).map(([key, value]) => [key, value ?? null]),
            ),
        } as formErrorsInterface;
    });

    const formRules = computed(() => ({
        query: [() => formErrors.value.fields.query ?? null],
        active: [() => formErrors.value.fields.active ?? null],
        startDay: [() => formErrors.value.fields.startDay ?? null],
        endDay: [() => formErrors.value.fields.endDay ?? null],
    }));

    watch(
        () => sourcePageStore.errors,
        async () => {
            parseErrorValidation(sourcePageStore.errors, formErrors.value);
            await form.value.validate();
        },
        {deep: true},
    );

    const onReset = () => {
        sourcePageStore.filters.reset();
        emit('filters:reset');
    };

    const onUpdate = async () => {
        form.value.resetValidation();
        // const {valid: formIsValid} = await form.value.validate();

        emit('filters:update');
    };

    const onSubmit = async () => {
        clearFormErrors(formErrors.value);
        form.value.resetValidation();
        const {valid: formIsValid} = await form.value.validate();

        if (!formIsValid) {
            flashStore.addError({text: formErrors.value.message});
            return;
        }

        emit('filters:submit');
    };

</script>
