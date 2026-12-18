import type { ColBreakpointProps } from 'bootstrap-vue-next';

export type FilterColProps = Pick<ColBreakpointProps, 'sm' | 'md' | 'lg'>;

export type FilterField =
    | {
          type: 'search';
          key: string;
          label?: string;
          placeholder: string;
          cols?: FilterColProps;
      }
    | {
          type: 'date';
          key: string;
          label?: string;
          placeholder?: string;
          cols?: FilterColProps;
      }
    | {
          type: 'date-range';
          key: string;
          fromKey: string;
          toKey: string;
          label?: string;
          placeholder?: string;
          cols?: FilterColProps;
      }
    | {
          type: 'select';
          key: string;
          label?: string;
          placeholder: string;
          icon?: string;
          multiple?: boolean;
          cols?: FilterColProps;
          options: { value: string; label: string }[];
      };
