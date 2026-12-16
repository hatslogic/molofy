import flatpickr from 'flatpickr';

type DatePicker = flatpickr.Instance;

type DatePickerInput = HTMLInputElement & {
    _flatpickr?: DatePicker;
};

const activePickers = new Set<DatePicker>();

/**
 * Start Flatpickr on [data-provider="flatpickr"] inputs and drop pickers
 * whose inputs have left the page. Dates before today cannot be selected.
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
                dateFormat: input.dataset.dateFormat ?? 'd M, Y',
                disableMobile: true,
                minDate: 'today',
            });

            activePickers.add(picker);
        });
}
