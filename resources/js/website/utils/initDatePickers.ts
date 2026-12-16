import flatpickr from 'flatpickr';

type DatePicker = flatpickr.Instance;

type DatePickerInput = HTMLInputElement & {
    _flatpickr?: DatePicker;
};

const activePickers = new Set<DatePicker>();

/**
 * Start Flatpickr on [data-provider="flatpickr"] inputs and drop pickers
 * whose inputs have left the page. Dates before today cannot be selected.
 *
 * The original input keeps YYYY-MM-DD for forms and filters. The visible
 * field uses data-date-format (default j, M Y — e.g. 12, Dec 2026).
 */
export function syncDatePickers(): void {
    for (const picker of activePickers) {
        if (!picker.element.isConnected) {
            picker.destroy();
            activePickers.delete(picker);
        }
    }

    document
        .querySelectorAll<DatePickerInput>('[data-provider="flatpickr"]')
        .forEach((input) => {
            if (input._flatpickr) {
                return;
            }

            const picker = flatpickr(input, {
                dateFormat: 'Y-m-d',
                altInput: true,
                altFormat: input.dataset.dateFormat ?? 'j, M Y',
                altInputClass: '',
                disableMobile: true,
                minDate: 'today',
                defaultDate: input.value || undefined,
                onChange: () => {
                    input.dispatchEvent(new Event('input', { bubbles: true }));
                },
            });

            activePickers.add(picker);
        });
}
