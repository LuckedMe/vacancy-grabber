<template>
    <v-progress-linear v-if="loading" indeterminate color="primary"></v-progress-linear>

    <!-- an unknown FAQ or a CMS that does not answer leaves the page as if there were no block -->
    <section v-else-if="faq && faq.items.length" class="mb-4">
        <h2 v-if="faq.title" class="text-h5">
            {{ faq.title }}
        </h2>

        <v-expansion-panels variant="accordion" class="mt-3">
            <v-expansion-panel v-for="(item, index) in faq.items" :key="index">
                <v-expansion-panel-title>{{ item.title }}</v-expansion-panel-title>
                <v-expansion-panel-text>
                    <!-- HTML of the site's editors, as trusted as the text of the CMS page around it -->
                    <div v-html="item.content"></div>
                </v-expansion-panel-text>
            </v-expansion-panel>
        </v-expansion-panels>
    </section>
</template>

<script setup lang="ts">
    import {onMounted, ref} from 'vue';
    import {useFaqStore} from './store';
    import Faq from '../../../model/faq/Faq';

    const props = defineProps<{faqSlug: string}>();

    const faqStore = useFaqStore();
    const faq = ref(null as Faq | null);
    const loading = ref(true);

    onMounted(async () => {
        try {
            faq.value = await faqStore.load(props.faqSlug);
        } catch (e) {
            console.error(e);
        } finally {
            loading.value = false;
        }
    });
</script>
