import { useForm } from '@inertiajs/vue3';
import type { FormDataType } from '@inertiajs/core';

type SubmitMethod = 'post' | 'put';

type SubmitActionOptions<TForm extends FormDataType<TForm>> = {
    method: SubmitMethod;
    url: string;
    data?: Partial<TForm> | (() => Partial<TForm>);
    /** UI error key → Inertia form / server field key. */
    errorMap?: Record<string, keyof TForm & string>;
    /** Reactive UI error bag written on server validation failure. */
    errors?: Record<string, string | undefined>;
    only?: string[];
    preserveState?: boolean;
    transform?: (data: TForm) => object;
    onSuccess?: () => void;
    onError?: () => void;
};

/**
 * Submit Inertia forms with shared visit defaults and optional UI error remapping.
 */
export function useActionForm<TForm extends FormDataType<TForm>>(
    initial: TForm,
) {
    const form = useForm(initial);

    /**
     * POST or PUT with optional payload assignment, transform, and mapped server errors.
     */
    const submitAction = (options: SubmitActionOptions<TForm>): void => {
        if (options.data !== undefined) {
            const payload =
                typeof options.data === 'function'
                    ? options.data()
                    : options.data;

            Object.assign(form, payload);
        }

        const visitOptions = {
            preserveScroll: true,
            preserveState: options.preserveState ?? false,
            only: options.only,
            onError: (): void => {
                if (options.errorMap && options.errors) {
                    const serverErrors = form.errors as Record<
                        string,
                        string | undefined
                    >;

                    for (const [uiKey, formKey] of Object.entries(
                        options.errorMap,
                    )) {
                        options.errors[uiKey] = serverErrors[formKey] ?? '';
                    }
                }

                options.onError?.();
            },
            onSuccess: options.onSuccess,
        };

        const submitter = options.transform
            ? form.transform(options.transform)
            : form;

        if (options.method === 'put') {
            submitter.put(options.url, visitOptions);
            return;
        }

        submitter.post(options.url, visitOptions);
    };

    return { form, submitAction };
}
