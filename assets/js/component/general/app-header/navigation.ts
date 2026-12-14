// the JSON of App\Application\Shared\DTO\Navigation\NavigationDTO
export interface NavigationItem {
    key: string | null;
    route: string | null;
    url: string | null;
    title: string | null;
    active: boolean | null;
    prependIcon: string | null;
    target: string | null;
    items: NavigationItem[] | null;
}

// the value that identifies an item in a list (v-list-group value, v-for key)
export const itemValue = (item: NavigationItem): string => item.key ?? item.url ?? item.title ?? '';

// true when the item is the current page or contains it
export const hasActiveItem = (item: NavigationItem): boolean => !!item.active || (item.items ?? []).some(hasActiveItem);

// the values of the groups on the way to the current page, so the mobile tree opens there
export const activeGroupValues = (items: NavigationItem[]): string[] => items
    .filter(item => (item.items?.length ?? 0) > 0 && hasActiveItem(item))
    .flatMap(item => [itemValue(item), ...activeGroupValues(item.items ?? [])]);
