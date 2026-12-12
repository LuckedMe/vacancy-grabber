<template>
    <!-- the component has several roots, so the attributes from the twig tag (data-*) are bound here explicitly -->
    <v-sheet
        v-bind="$attrs"
        class="pa-4 mx-auto"
        elevation="4"
        max-width="80%"
        rounded="lg"
        width="80%"
    >
        <slot v-if="$slots.title || title" name="title">
            <h1>{{ title }}</h1>
        </slot>

        <slot v-if="$slots.content || content" name="content">
            <app-html :html="content" no-nl2br :max-width="null" :max-height="null"></app-html>
        </slot>
    </v-sheet>

    <template v-if="$slots.sources || sources">
        <v-sheet
            v-bind="$attrs"
            class="pa-4 mx-auto mt-5"
            elevation="4"
            max-width="80%"
            rounded="lg"
            width="80%"
        >
            <slot v-if="$slots.sources || sources" name="sources">
                <app-html :html="sources" no-nl2br :max-width="null" :max-height="null"></app-html>
            </slot>
        </v-sheet>
    </template>

    <template v-if="($slots['related-articles-title'] || relatedArticlesTitle) && ($slots['related-articles'] || (relatedArticles && relatedArticles?.length > 0))">
        <v-sheet
            v-bind="$attrs"
            class="pa-4 mx-auto mt-5"
            elevation="4"
            max-width="80%"
            rounded="lg"
            width="80%"
        >
            <slot v-if="$slots['related-articles-title'] || relatedArticlesTitle" name="related-articles-title">
                <h2>{{ relatedArticlesTitle }}</h2>
            </slot>

            <slot v-if="$slots['related-articles'] || (relatedArticles && relatedArticles?.length > 0)" name="related-articles">
                <!-- todo: add view relatedArticles -->
                <pre>{{ relatedArticles }}</pre>
            </slot>
        </v-sheet>
    </template>
</template>

<script setup lang="ts">
    import AppHtml from '../../../component/general/AppHtml.vue';
    import { PropType} from 'vue';

    defineOptions({inheritAttrs: false});

    defineProps({
        title: {type: String, required: false, default: null},
        content: {type: String, required: false, default: null},
        sources: {type: String, required: false, default: null},
        relatedArticlesTitle: {type: String, required: false, default: null},
        relatedArticles: {type: Array as PropType<object[]>, required: false, default: () => []},
    });
</script>
