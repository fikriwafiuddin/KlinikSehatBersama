import { cn } from '@/lib/utils';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type { SelectOption } from '@/types';

/**
 * shadcn Select wrapper. The Radix root renders a hidden native select for
 * the given `name`, so the value is submitted with the surrounding `<Form>`.
 */
export function FormSelect({
    name,
    options,
    defaultValue,
    value,
    onValueChange,
    placeholder = 'Pilih...',
    disabled,
    invalid,
    className,
}: {
    name: string;
    options: SelectOption[];
    defaultValue?: string;
    value?: string;
    onValueChange?: (value: string) => void;
    placeholder?: string;
    disabled?: boolean;
    invalid?: boolean;
    className?: string;
}) {
    return (
        <Select
            name={name}
            defaultValue={defaultValue}
            value={value}
            onValueChange={onValueChange}
            disabled={disabled}
        >
            <SelectTrigger
                className={cn(
                    'w-full',
                    invalid && 'aria-invalid:border-destructive',
                    className,
                )}
                aria-invalid={invalid || undefined}
            >
                <SelectValue placeholder={placeholder} />
            </SelectTrigger>
            <SelectContent>
                {options.map((option) => (
                    <SelectItem
                        key={option.value}
                        value={option.value}
                        disabled={option.disabled}
                    >
                        {option.label}
                    </SelectItem>
                ))}
            </SelectContent>
        </Select>
    );
}
