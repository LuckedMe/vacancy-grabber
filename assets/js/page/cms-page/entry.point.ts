import createApp from '../../helper/createApp';
import CmsPage from './component/CmsPage.vue';
import CmsArticle from './component/CmsArticle.vue';
import {defineAsyncComponent} from 'vue';

createApp({
    CmsPage,
    CmsArticle,

    // define CMS Embed Components as async Components
    ContactUsForm: defineAsyncComponent(() => import('./cms-embed/contact-us-form/ContactUsForm.vue')),
});


