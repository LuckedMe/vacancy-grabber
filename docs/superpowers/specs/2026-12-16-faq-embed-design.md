# FAQ embed for CMS pages

## Intent
Editors place `<faq faq-id="abc123"></faq>` in the content of a CMS page; visitors see that FAQ as expandable questions.

## Design
- `assets/js/component/cms-embed/faq/` (`Faq.vue`, `store.ts`), registered in `createApp.ts` with `defineAsyncComponent`. `faqId` is a prop.
- Public `GET /api/cms/faqs/{faqId}` returns `{title, items: [{title, content}]}`. `faqId` is limited to `[A-Za-z0-9_-]{1,64}`: it becomes part of the CMS address.
- Controller -> query -> handler -> `FaqProvider` port -> `CmsFaqProvider` adapter over the bundle's `FaqService`.
- The adapter asks with `throwException: true`: otherwise the bundle caches the `null` of a failure.
- Unknown FAQ: 404. CMS failure: 502. In both cases the block stays hidden.

## Approaches
A Vue component with its own endpoint (chosen, as asked). Rendering on the server would not work for a tag written inside CMS content without parsing that content.
