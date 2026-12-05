import {
    type ChangeEvent,
    type FC,
    type KeyboardEvent,
    memo,
    useCallback,
    useEffect,
    useId,
    useMemo,
    useRef,
    useState,
} from 'react';
import {BaseControl, Button, DatePicker, Popover} from '@wordpress/components';
import {__} from '@wordpress/i18n';
import {calendar as calendarIcon, closeSmall as closeIcon} from '@wordpress/icons';
import {format, isValid, parseISO} from 'date-fns';
import {useMaskito} from '@maskito/react';
import {maskitoDateOptionsGenerator, type MaskitoDateMode} from '@maskito/kit';
import {dateToFormat} from '../utils/dates';
import {isValidFormattedDate} from '../utils/auto-title';

export type DatePickerControlProps = {
    error?: string;
    help?: string;
    hideLabelFromVision?: boolean;
    id?: string;
    inputFormat?: string;
    label: string;
    mask?: MaskitoDateMode;
    name?: string;
    onChange?: (date: string) => void;
    required?: boolean;
    value: string;
    valueFormat?: string;
};

const DatePickerControl: FC<DatePickerControlProps> = memo(({
    error,
    help,
    hideLabelFromVision = false,
    id,
    inputFormat = 'yyyy-MM-dd',
    label,
    mask = ('mm/dd/yyyy' as MaskitoDateMode),
    name,
    onChange,
    required = false,
    value,
    valueFormat = 'MM/dd/yyyy',
}) => {
    const generatedId = useId();
    const inputId = id ?? `ccwp-date-${generatedId}`;

    const [isOpen, setIsOpen] = useState(false);
    const [lastValidHiddenValue, setLastValidHiddenValue] = useState<string>(() => {
        if (!value || !isValidFormattedDate(value, valueFormat)) {
            return '';
        }

        return dateToFormat(value, {input: valueFormat, output: inputFormat}) ?? '';
    });

    const containerRef = useRef<HTMLDivElement | null>(null);
    const inputRef = useRef<HTMLInputElement | null>(null);
    const popoverRef = useRef<HTMLDivElement | null>(null);

    const maskitoOptions = useMemo(
        () => maskitoDateOptionsGenerator({mode: mask, separator: '/'}),
        [mask]
    );
    const maskitoRef = useMaskito({options: maskitoOptions});

    const trimmedValue = value.trim();
    const isFormatValid = isValidFormattedDate(trimmedValue, valueFormat);
    const parsedIsoValue = useMemo<string | undefined>(
        () => (
            isFormatValid && trimmedValue
                ? dateToFormat(trimmedValue, {input: valueFormat, output: 'iso'})
                : undefined
        ),
        [isFormatValid, trimmedValue, valueFormat]
    );

    const computedHiddenValue = useMemo<string>(() => {
        if (trimmedValue === '') {
            return '';
        }

        if (isFormatValid) {
            return dateToFormat(trimmedValue, {input: valueFormat, output: inputFormat}) ?? '';
        }

        return lastValidHiddenValue;
    }, [trimmedValue, isFormatValid, valueFormat, inputFormat, lastValidHiddenValue]);

    const formatErrorMessage = !isFormatValid
        ? __('Enter a valid date (MM/DD/YYYY).', 'curtain-call')
        : undefined;
    const activeError = error || formatErrorMessage;

    const closePopover = useCallback(() => {
        setIsOpen(false);
    }, []);

    const handleTextChange = (event: ChangeEvent<HTMLInputElement>) => {
        const nextValue = event.target.value;
        const nextTrimmed = nextValue.trim();

        if (nextTrimmed === '') {
            setLastValidHiddenValue('');
        } else if (isValidFormattedDate(nextTrimmed, valueFormat)) {
            const nextHidden = dateToFormat(nextTrimmed, {input: valueFormat, output: inputFormat}) ?? '';
            setLastValidHiddenValue(nextHidden);
        }

        onChange?.(nextValue);
    };

    const handleDatePickerChange = (newValue: string | null) => {
        if (!newValue) {
            return;
        }

        const newDate = parseISO(newValue);
        if (!isValid(newDate)) {
            return;
        }

        const formattedDate = format(newDate, valueFormat);
        const formattedHidden = format(newDate, inputFormat);
        setLastValidHiddenValue(formattedHidden);
        onChange?.(formattedDate);
        setIsOpen(false);
    };

    const handleClear = () => {
        setLastValidHiddenValue('');
        onChange?.('');
        setIsOpen(false);
        inputRef.current?.focus();
    };

    const handleKeyDown = (event: KeyboardEvent<HTMLInputElement>) => {
        if (event.key === 'Escape') {
            event.preventDefault();
            setIsOpen(false);
        } else if (event.key === 'Enter') {
            event.preventDefault();
            setIsOpen(false);
            inputRef.current?.blur();
        }
    };

    useEffect(() => {
        if (!isOpen) {
            return;
        }

        const handlePointerDown = (event: MouseEvent) => {
            const target = event.target as Node | null;
            if (!target) {
                return;
            }

            const clickedInsideContainer = containerRef.current?.contains(target) ?? false;
            const clickedInsidePopover = popoverRef.current?.contains(target) ?? false;

            if (!clickedInsideContainer && !clickedInsidePopover) {
                setIsOpen(false);
            }
        };

        const handleDocumentKeyDown = (event: globalThis.KeyboardEvent) => {
            if (event.key === 'Escape') {
                setIsOpen(false);
            }
        };

        document.addEventListener('mousedown', handlePointerDown);
        document.addEventListener('keydown', handleDocumentKeyDown);

        return () => {
            document.removeEventListener('mousedown', handlePointerDown);
            document.removeEventListener('keydown', handleDocumentKeyDown);
        };
    }, [isOpen]);

    const labelNode = required
        ? (
            <>
                {label}
                <span className="ccwp-required-indicator" aria-hidden="true">*</span>
            </>
        )
        : label;

    return (
        <div
            ref={containerRef}
            className={`ccwp-date-picker-control${activeError ? ' has-error' : ''}`}
        >
            <BaseControl
                __nextHasNoMarginBottom={true}
                id={inputId}
                help={activeError ? undefined : help}
                hideLabelFromVision={hideLabelFromVision}
                label={labelNode}
            >
                <div className="ccwp-date-picker-input-wrap">
                    <input
                        id={inputId}
                        ref={(inputElement) => {
                            maskitoRef(inputElement);
                            inputRef.current = inputElement;
                        }}
                        type="text"
                        className="components-text-control__input is-next-40px-default-size ccwp-date-picker-input"
                        onFocus={() => setIsOpen(true)}
                        onKeyDown={handleKeyDown}
                        value={value}
                        onChange={handleTextChange}
                        placeholder={mask.toUpperCase()}
                        autoComplete="off"
                        aria-required={required || undefined}
                        aria-invalid={activeError ? true : undefined}
                        aria-describedby={activeError ? `${inputId}-error` : undefined}
                    />
                    <div className="ccwp-date-picker-actions">
                        {value !== '' && (
                            <Button
                                type="button"
                                size="small"
                                icon={closeIcon}
                                label={__('Clear date', 'curtain-call')}
                                className="ccwp-date-picker-clear"
                                onClick={handleClear}
                            />
                        )}
                        <Button
                            type="button"
                            size="small"
                            icon={calendarIcon}
                            label={__('Toggle calendar', 'curtain-call')}
                            aria-expanded={isOpen}
                            className="ccwp-date-picker-toggle"
                            onClick={() => setIsOpen(current => !current)}
                        />
                    </div>
                </div>
            </BaseControl>

            {activeError && (
                <p
                    id={`${inputId}-error`}
                    className="ccwp-field-error"
                    role="alert"
                >
                    {activeError}
                </p>
            )}

            {isOpen && (
                <Popover
                    placement="bottom-start"
                    anchor={containerRef.current}
                    focusOnMount={false}
                    onClose={closePopover}
                >
                    <div ref={popoverRef} className="ccwp-date-picker-container">
                        <DatePicker
                            currentDate={parsedIsoValue}
                            onChange={handleDatePickerChange}
                        />
                    </div>
                </Popover>
            )}

            {name && (
                <input
                    type="hidden"
                    name={name}
                    value={computedHiddenValue}
                />
            )}
        </div>
    );
});

DatePickerControl.displayName = 'DatePickerControl';

export default DatePickerControl;
