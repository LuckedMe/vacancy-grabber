<template>
    <v-text-field
        v-model="model"
        type="date"
        :label="props.label ?? t('COMMON.DATE')"
        :loading="loading"
        :clearable="props.clearable"
    ></v-text-field>
</template>


<script setup lang="ts">
    import {useI18n} from 'vue-i18n';
    import {watch} from 'vue';

    const props = defineProps({
        loading: {type: Boolean, default: false},
        clearable: {type: Boolean, default: true},

        maxWidth: {type: [String, Number], default: 200},
        minWidth: {type: [String, Number], default: 200},

        label: {type: [String, null], default: null},
    });

    const {t} = useI18n();
    const emit = defineEmits(['update:modelValue']);
    const model = defineModel('model', {type: String, default: null});
    watch(
        () => model.value,
        (value) => emit('update:modelValue', value),
    );
</script>
