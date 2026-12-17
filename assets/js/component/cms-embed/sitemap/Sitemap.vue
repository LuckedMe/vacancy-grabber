<template>
    <v-progress-linear v-if="loading" indeterminate color="primary"></v-progress-linear>

    <!-- a CMS that does not answer leaves the page as if there were no block -->
    <v-treeview v-else-if="items.length" :items="items" item-value="href" open-all class="sitemap mb-4">
        <!-- a real link, a parent page too: the click opens the page, the arrow folds the branch -->
        <template #title="{item}">
            <a :href="item.href" @click.stop>{{ item.title }}</a>
        </template>
    </v-treeview>
</template>

<script setup lang="ts">
    import {onMounted, ref} from 'vue';
    import {useSitemapStore} from './store';
    import {SitemapLink} from '../../../model/sitemap/Sitemap';

    type TreeItem = {title: string, href: string, props: {link: boolean}, children?: TreeItem[]};

    const sitemapStore = useSitemapStore();
    const items = ref([] as TreeItem[]);
    const loading = ref(true);

    // the tree draws an arrow for every item that has a list of children, an empty one too
    const toTree = (links: SitemapLink[]): TreeItem[] => links.map(({title, href, children}) => ({
        title,
        href,
        // the row itself is not clickable, it would only be highlighted: the link is what opens the page
        props: {link: false},
        children: children.length ? toTree(children) : undefined,
    }));

    onMounted(async () => {
        try {
            items.value = toTree((await sitemapStore.load()).items);
        } catch (e) {
            console.error(e);
        } finally {
            loading.value = false;
        }
    });
</script>

<style scoped>
    /* Vuetify cuts a long title off, on a phone most of them */
    .sitemap :deep(.v-list-item-title) {
        white-space: normal;
    }
</style>
