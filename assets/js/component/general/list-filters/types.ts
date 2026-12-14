export type FilterOption = {value: string, title: string};

// a field without options is a date
export type FilterField = {key: string, label: string, chip?: string, items?: FilterOption[]};

export type FilterGroup = {title: string, fields: FilterField[]};

export const toFilterOptions = (items: {id: string, name: string | null}[]): FilterOption[] =>
    items.map(item => ({value: item.id, title: item.name ?? item.id}));
