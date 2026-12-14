/**
 * Copy text to the clipboard, with a textarea fallback for plain HTTP where `navigator.clipboard` is missing.
 */
export async function copyToClipboard(text: string): Promise<boolean> {
    if (navigator.clipboard) {
        await navigator.clipboard.writeText(text);

        return true;
    }

    // Attach inside an open modal so its focus trap does not block the selection.
    const parent = document.activeElement?.closest('.modal') ?? document.body;
    const textarea = parent.appendChild(document.createElement('textarea'));

    textarea.value = text;
    textarea.select();

    const copied = document.execCommand('copy');
    textarea.remove();

    return copied;
}
