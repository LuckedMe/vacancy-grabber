export interface SitemapLink {
    title: string;
    href: string;
    children: SitemapLink[];
}

export default interface Sitemap {
    items: SitemapLink[];
}
