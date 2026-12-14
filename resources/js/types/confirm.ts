export type ConfirmVariant = 'primary' | 'danger';

export type ConfirmOptions = {
    title: string;
    message?: string;
    confirmText: string;
    cancelText: string;
    variant?: ConfirmVariant;
    icon?: string;
};

/** What callers pass to `confirm()`; button labels default to translated "Confirm" and "Cancel". */
export type ConfirmRequest = Omit<
    ConfirmOptions,
    'confirmText' | 'cancelText'
> &
    Partial<Pick<ConfirmOptions, 'confirmText' | 'cancelText'>>;
