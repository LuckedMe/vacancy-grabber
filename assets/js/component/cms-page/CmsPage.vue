<template>
    <!-- the component has several roots, so the attributes from the twig tag (data-*) are bound here explicitly -->
    <!-- the first sheet only when there is something for it: an app screen can fill the content slot of a page the CMS does not have -->
    <v-sheet
        v-if="$slots.title || title || $slots['sub-title'] || subTitle || $slots.description || description"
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

        <slot v-if="$slots.description || description" name="description">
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

    <template v-if="($slots['related-articles-title'] || relatedArticlesTitle) && ($slots['related-articles'] || (relatedArticles && relatedArticles?.length > 0))">
        <v-sheet
            v-bind="$attrs"
            class="pa-4 mx-auto mt-5"
            elevation="4"
            :max-width="sheetWidth"
            rounded="lg"
            :width="sheetWidth"
        >
            <slot v-if="$slots['related-articles-title'] || relatedArticlesTitle" name="related-articles-title">
                <h2>{{ relatedArticlesTitle }}</h2>
            </slot>

            <slot v-if="$slots['related-articles'] || (relatedArticles && relatedArticles?.length > 0)" name="related-articles">
                <v-row class="mt-2">
                    <v-col v-for="article in relatedArticles" :key="article.id" cols="12" sm="6" lg="4">
                        <v-card class="h-100 d-flex flex-column" variant="outlined">
                            <img
                                v-if="article.image && !brokenImages.includes(article.id)"
                                :src="article.image"
                                :alt="article.imageAlt ?? ''"
                                loading="lazy"
                                style="max-width: 100%; height: auto;"
                                @error="brokenImages.push(article.id)"
                            >
                            <v-card-title class="text-wrap">
                                {{ article.title }}
                            </v-card-title>
                            <v-card-text v-if="article.description">
                                <app-html :html="article.description" no-nl2br :max-width="null" max-height="150px"></app-html>
                            </v-card-text>
                            <v-spacer></v-spacer>
                            <v-card-actions>
                                <v-btn :href="'/' + encodeURIComponent(article.slug)" color="primary" variant="tonal">
                                    {{ t('COMMON.READ_MORE') }}
                                </v-btn>
                            </v-card-actions>
                        </v-card>
                    </v-col>
                </v-row>
            </slot>
        </v-sheet>
    </template>
</template>

<script setup lang="ts">
    import {useI18n} from 'vue-i18n';
    import {computed, PropType, ref} from 'vue';
    import {useDisplay} from 'vuetify';
    import AppHtml from '../general/AppHtml.vue';

    defineOptions({inheritAttrs: false});

    // side margins only where there is room for them
    const {t} = useI18n();
    const {xs} = useDisplay();
    const sheetWidth = computed(() => xs.value || props.fullWidth ? '100%' : '80%');

    interface RelatedArticle {
        id: string;
        slug: string;
        title: string;
        description?: string | null;
        image?: string | null;
        imageAlt?: string | null;
    }

    const props = defineProps({
        // the sheets use the whole width, for an application screen with a wide table
        fullWidth: {type: Boolean, required: false, default: false},
        title: {type: String, required: false, default: null},
        subTitle: {type: String, required: false, default: null},
        description: {type: String, required: false, default: null},
        content: {type: String, required: false, default: null},
        subContent: {type: String, required: false, default: null},
        relatedArticlesTitle: {type: String, required: false, default: null},
        relatedArticles: {type: Array as PropType<RelatedArticle[]>, required: false, default: () => []},
    });

    // an image that cannot be loaded is left out instead of showing a broken picture
    const brokenImages = ref([] as string[]);
</script>
