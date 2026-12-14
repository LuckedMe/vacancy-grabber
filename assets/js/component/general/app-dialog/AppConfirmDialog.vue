<template>
    <v-dialog
        v-model="dialog"
        :width="fullscreen ? '100%' : props.width"
        :fullscreen="fullscreen"
        :scrollable="props.scrollable"
        :opacity="props.opacity"
        :persistent="persistent"
        :loading="loading"
        @keydown.esc="onCanceled"
    >
        <v-card
            class="app-dialog-card"
            :prepend-icon="mdiAlertCircleOutline"
            :max-width="props.maxWidth"
            :min-width="props.minWidth"
            :max-height="props.maxHeight"
            :min-height="props.minHeight"
        >
            <!-- does the same as "Cancel" -->
            <template #append>
                <v-btn
                    :icon="mdiClose"
                    :disabled="loading"
                    variant="text"
                    density="comfortable"
                    aria-label="Close"
                    @click="onCanceled()"
                ></v-btn>
            </template>

            <template #title>
                <div class="text-wrap">
                    <slot v-if="$slots.title || title" name="title">
                        {{ title }}
                    </slot>
                </div>
            </template>

            <template #subtitle>
                <slot v-if="$slots.subtitle || subtitle" name="subtitle">
                    {{ subtitle }}
                </slot>
                <v-divider class="mt-2"></v-divider>
            </template>

            <template #text>
                <slot v-if="$slots.text || text" name="text">
                    {{ text }}
                </slot>
                <v-progress-linear v-if="loading" indeterminate></v-progress-linear>
            </template>

            <template #actions>
                <slot v-if="$slots.actions || props.actions" name="actions">
                    <div class="mb-2 d-flex ga-4">
                        <v-btn
                            v-if="btnCancelActive"
                            :text="btnCancelLabel"
                            :prepend-icon="btnCancelIcon"
                            :loading="loading"
                            :disabled="loading"
                            :color="btnCancelColor"
                            class="px-4"
                            variant="tonal"
                            @click="onCanceled()"
                        ></v-btn>
                        <v-btn
                            v-if="btnConfirmActive"
                            :text="btnConfirmLabel"
                            :prepend-icon="btnConfirmIcon"
                            :color="btnConfirmColor"
                            :loading="loading"
                            :disabled="loading"
                            class="px-4"
                            variant="tonal"
                            @click="onConfirmed"
                        ></v-btn>
                    </div>
                </slot>
            </template>
        </v-card>
    </v-dialog>
</template>

<script setup>
    import {computed} from 'vue';
    import {useDisplay} from 'vuetify';
    import {mdiAlertCircleOutline, mdiCancel, mdiCheckCircleOutline, mdiClose, mdiDelete} from '@mdi/js';

    const props = defineProps({
        persistent: {type: Boolean, default: true},
        delete: {type: Boolean, default: false},
        scrollable: {type: Boolean, default: true},
        leaveOpen: {type: Boolean, default: false},
        loading: {type: Boolean, default: false},
        actions: {type: Boolean, default: true},

        // a dialog with a form takes the whole screen on phones
        form: {type: Boolean, default: false},

        width: {type: [String, Number, null], default: 640},
        minWidth: {type: [String, Number, null], default: 0},
        maxWidth: {type: [String, Number, null], default: '100%'},
        maxHeight: {type: [String, Number, null], default: null},
        minHeight: {type: [String, Number, null], default: null},

        title: {type: [String, null], default: null},
        subtitle: {type: [String, null], default: null},

        titleDelete: {type: [String, null], default: 'Confirm deletion'},
        titleConfirm: {type: [String, null], default: 'Confirm action'},

        text: {type: [String, null], default: null},
        textConfirm: {type: [String, null], default: 'Are you sure you want to continue the current action?'},
        textDelete: {type: [String, null], default: 'Are you sure you want to delete?'},

        opacity: {type: [Number, null], default: 0.5},

        btnCancelActive: {type: Boolean, default: true},
        btnCancelColor: {type: [String], default: 'secondary'},
        btnCancelLabel: {type: [String], default: 'Cancel'},

        btnConfirmActive: {type: Boolean, default: true},
        btnConfirmColor: {type: [String], default: 'primary'},
        btnConfirmLabel: {type: [String], default: 'Confirm'},

        btnDeleteColor: {type: [String], default: 'error'},
        btnDeleteLabel: {type: [String], default: 'Delete'},
    });

    // phones, upright or turned sideways
    const {xs, height} = useDisplay();
    const fullscreen = computed(() => props.form && (xs.value || height.value < 500));

    const title = computed(() => props.title ? props.title : (props.delete ? props.titleDelete : props.titleConfirm));
    const subtitle = computed(() => props.subtitle ? props.subtitle : null);
    const text = computed(() => props.text ? props.text : (props.delete ? props.textDelete : props.textConfirm));

    const btnCancelLabel = computed(() => props.btnCancelLabel);
    const btnCancelIcon = computed(() => mdiCancel);
    const btnCancelColor = computed(() => props.btnCancelColor);

    const btnConfirmLabel = computed(() => props.delete ? props.btnDeleteLabel : props.btnConfirmLabel);
    const btnConfirmIcon = computed(() => props.delete ? mdiDelete : mdiCheckCircleOutline);
    const btnConfirmColor = computed(() => props.delete ? props.btnDeleteColor : props.btnConfirmColor);

    const emit = defineEmits(['confirmed', 'canceled']);
    const dialog = defineModel('dialog', {type: Boolean, default: false});

    const onConfirmed = () => {
        emit('confirmed');
        (!props.leaveOpen) && (dialog.value = false);
    };

    const onCanceled = () => {
        emit('canceled');
        (!props.leaveOpen) && (dialog.value = false);
    };
</script>

<style lang="scss">
    // the close button stays in the corner when the title takes several lines
    .app-dialog-card .v-card-item__append {
        align-self: flex-start;
    }
</style>
