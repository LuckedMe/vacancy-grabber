<template>
    <!-- the component has several roots, so the attributes from the twig tag (data-*) are bound here explicitly -->
    <v-sheet
        v-bind="$attrs"
        class="pa-4 mx-auto"
        elevation="4"
        :max-width="sheetWidth"
        rounded="lg"
        :width="sheetWidth"
    >
        <slot v-if="$slots.title || title" name="title">
            <h1>{{ title }}</h1>
        </slot>

        <slot v-if="$slots['sub-title'] || subTitle" name="sub-title">
            <h2>{{ subTitle }}</h2>
        </slot>

        <slot v-if="$slots.image || image" name="image">
            <img :src="image" :alt="imageAlt" style="max-width: 100%;">
        </slot>

        <slot v-if="$slots.description || content" name="description">
            <app-html :html="description" no-nl2br :max-width="null" :max-height="null"></app-html>
        </slot>
    </v-sheet>

    <template v-if="$slots['content'] || content">
        <v-sheet
            v-bind="$attrs"
            class="pa-4 mx-auto mt-5"
            elevation="4"
            :max-width="sheetWidth"
            rounded="lg"
            :width="sheetWidth"
        >
            <slot v-if="$slots['content'] || content" name="content">
                <app-html :html="content" no-nl2br :max-width="null" :max-height="null"></app-html>
            </slot>
        </v-sheet>
    </template>

    <template v-if="$slots['sub-content'] || subContent">
        <v-sheet
            v-bind="$attrs"
            class="pa-4 mx-auto mt-5"
            elevation="4"
            :max-width="sheetWidth"
            rounded="lg"
            :width="sheetWidth"
        >
            <slot v-if="$slots['sub-content'] || subContent" name="sub-content">
                <app-html :html="subContent" no-nl2br :max-width="null" :max-height="null"></app-html>
            </slot>
        </v-sheet>
    </template>
</template>

<script setup lang="ts">
    import {computed} from 'vue';
    import {useDisplay} from 'vuetify';
    import AppHtml from '../general/AppHtml.vue';

    defineOptions({inheritAttrs: false});

    // side margins only where there is room for them
    const {xs} = useDisplay();
    const sheetWidth = computed(() => xs.value || props.fullWidth ? '100%' : '80%');

    const props = defineProps({
        // the sheets use the whole width, for an application screen with a wide table
        fullWidth: {type: Boolean, required: false, default: false},
        title: {type: String, required: false, default: null},
        subTitle: {type: String, required: false, default: null},
        image: {type: String, required: false, default: null},
        imageAlt: {type: String, required: false, default: null},
        description: {type: String, required: false, default: null},
        content: {type: String, required: false, default: null},
        subContent: {type: String, required: false, default: null},
    });
</script>
