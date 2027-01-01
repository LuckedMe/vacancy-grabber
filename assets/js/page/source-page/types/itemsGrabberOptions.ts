export const itemsGrabberOptions = [
    {value: 'dou', title: 'DOU'},
    {value: 'djinni', title: 'Djinni'},
    {value: 'laravel-ukraine', title: 'Laravel Ukraine'},
];

// the site refuses the requests of the server, so such a source stays inactive
export const isActivationLocked = (grabber: string | null): boolean => grabber === 'laravel-ukraine';
