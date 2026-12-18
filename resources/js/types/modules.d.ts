declare module 'bootstrap';
declare module 'bootstrap/js/dist/toast';
declare module 'lodash-es';
declare module 'clsx' {
    export type ClassValue =
        | string
        | number
        | boolean
        | undefined
        | null
        | Record<string, unknown>
        | ClassValue[];
    export function clsx(...inputs: ClassValue[]): string;
}
declare module 'tailwind-merge' {
    export function twMerge(...classLists: string[]): string;
}
declare module '@lucide/vue' {
    import type { DefineComponent } from 'vue';
    export type LucideIcon = DefineComponent;
}
declare module 'choices.js' {
    export default class Choices {
        constructor(
            element: Element | string,
            options?: Record<string, unknown>,
        );
        destroy(): void;
        removeActiveItems(excludedId?: number): this;
        setChoiceByValue(value: string | string[]): this;
    }
}
declare module 'vue3-dropzone';
declare module 'jsvectormap';
declare module 'jsvectormap/dist/maps/*';
declare module 'vue-multiselect';
declare module 'apexcharts' {
    export type ApexOptions = {
        chart?: {
            height?: number | string;
            width?: number | string;
            [key: string]: unknown;
        };
        series?: unknown[];
        colors?: string[];
        [key: string]: unknown;
    };
}
declare module 'chart.js' {
    export type ChartData = Record<string, unknown>;
    export type ChartOptions = Record<string, unknown>;
    export type ChartType = string;
    export type Plugin = Record<string, unknown>;
    export class Chart {
        static register(...items: unknown[]): void;
        constructor(item: unknown, config: unknown);
        destroy(): void;
        update(): void;
    }
    export const registerables: unknown[];
}
