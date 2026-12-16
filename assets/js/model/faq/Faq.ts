export interface FaqItem {
    title: string | null;
    content: string | null;
}

export default interface Faq {
    title: string | null;
    items: FaqItem[];
}
