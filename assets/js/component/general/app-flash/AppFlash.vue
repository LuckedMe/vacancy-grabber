<template>
    <v-snackbar-queue
        ref="flash-message-queue"
        v-model="flashItems"
        :absolute="absolute"
        :timeout="timeout"
        :total-visible="totalVisible"
        transition="bouncy-slide-auto"
    >
        <template #text="{ item }">
            <div v-html="nl2br(textOf(item))"></div>
        </template>
        <template #actions="{ item, props }">
            <v-icon-btn
                v-if="!isVertical(item)"
                :aria-label="t('COMMON.CLOSE')"
                icon="$close"
                size="small"
                variant="text"
                v-bind="props"
            ></v-icon-btn>
            <v-btn
                v-else
                :text="t('COMMON.CLOSE')"
                variant="text"
                v-bind="props"
            ></v-btn>
        </template>
    </v-snackbar-queue>

    <v-card-text v-if="example" class="mt-5">
        <v-divider class="my-2"></v-divider>

        <div>Flash:</div>
        <v-btn text="Clear" @click="flashStore.clear()"></v-btn>
        <v-btn color="default" text="add" @click="flashStore.add({title: 'title', text: 'text'})"></v-btn>
        <v-btn color="info" text="add Info" @click="flashStore.addInfo({title: 'title', text: 'text'})"></v-btn>
        <v-btn color="success" text="add Success" @click="flashStore.addSuccess({title: 'title', text: 'text'})"></v-btn>
        <v-btn color="warning" text="add Warning" @click="flashStore.addWarning({title: 'title', text: 'text'})"></v-btn>
        <v-btn color="error" text="add Error" @click="flashStore.addError({title: 'title', text: 'text'})"></v-btn>

        <v-divider class="my-2"></v-divider>

        items: {{ flashStore.items }}
        <v-divider class="my-2"></v-divider>
    </v-card-text>
</template>

<script setup lang="ts">
    import {useI18n} from 'vue-i18n';

    import {computed} from 'vue';
    import {VSnackbarQueue} from 'vuetify/components';
    import {FLASH_TIMEOUT, FlashInterface, useFlashStore} from './store';
    import {nl2br} from '../../../utils/HtmlUtils';

    // Vuetify does not export its message type; take it from the component's props
    type SnackbarMessage = NonNullable<InstanceType<typeof VSnackbarQueue>['$props']['modelValue']>[number];

    const {t} = useI18n();
    defineProps({
        example: {type: Boolean, default: false},
        absolute: {type: Boolean, default: false},
        timeout: {type: Number, default: FLASH_TIMEOUT},
        location: {type: String, default: 'top end'},
        totalVisible: {type: Number, default: 10},
    });

    const flashStore = useFlashStore();

    // the store keeps null for missing fields, which Vuetify renders like undefined
    const flashItems = computed({
        get: () => flashStore.items as unknown as SnackbarMessage[],
        set: (items: SnackbarMessage[]) => flashStore.items = items as unknown as FlashInterface[],
    });
    const textOf = (item: SnackbarMessage): string | null | undefined => typeof item === 'string' ? item : item.text;
    const isVertical = (item: SnackbarMessage): boolean => typeof item !== 'string' && !!item.vertical;

</script>
