import { ref } from 'vue';
import { showToast } from '@/lib/flashToast';

type FileExportOptions = {
    url: string | (() => string);
    method?: 'GET' | 'POST';
    accept?: string;
    defaultFilename: string;
    body?: () => Record<string, unknown> | object;
    errorMessage: string | (() => string);
};

/**
 * Read the decoded XSRF token from the document cookies.
 */
const readXsrfToken = (): string => {
    const xsrf = document.cookie
        .split('; ')
        .find((cookie) => cookie.startsWith('XSRF-TOKEN='))
        ?.slice('XSRF-TOKEN='.length);

    return xsrf ? decodeURIComponent(xsrf) : '';
};

/**
 * Resolve a download filename from the Content-Disposition header.
 */
const filenameFromDisposition = (
    header: string | null,
    fallback: string,
): string => header?.match(/filename="?([^";]+)"?/)?.[1] ?? fallback;

/**
 * Download a file response via fetch with shared CSRF and toast handling.
 */
export function useFileExport(options: FileExportOptions) {
    const exporting = ref(false);

    /**
     * Request the file and trigger a browser download.
     */
    const download = async (): Promise<void> => {
        exporting.value = true;

        try {
            const method = options.method ?? 'POST';
            const hasBody = options.body !== undefined && method !== 'GET';
            const headers: Record<string, string> = {
                Accept: options.accept ?? 'text/csv',
                'X-Requested-With': 'XMLHttpRequest',
                'X-XSRF-TOKEN': readXsrfToken(),
            };

            if (hasBody) {
                headers['Content-Type'] = 'application/json';
            }

            const response = await fetch(
                typeof options.url === 'function' ? options.url() : options.url,
                {
                    method,
                    credentials: 'same-origin',
                    headers,
                    body: hasBody
                        ? JSON.stringify(options.body?.())
                        : undefined,
                },
            );

            if (!response.ok) {
                throw new Error(`Export failed with status ${response.status}`);
            }

            const objectUrl = URL.createObjectURL(await response.blob());
            const link = document.createElement('a');
            link.href = objectUrl;
            link.download = filenameFromDisposition(
                response.headers.get('Content-Disposition'),
                options.defaultFilename,
            );
            document.body.appendChild(link);
            link.click();
            link.remove();
            URL.revokeObjectURL(objectUrl);
        } catch {
            const message =
                typeof options.errorMessage === 'function'
                    ? options.errorMessage()
                    : options.errorMessage;

            void showToast({
                type: 'error',
                message,
            });
        } finally {
            exporting.value = false;
        }
    };

    return { exporting, download };
}
