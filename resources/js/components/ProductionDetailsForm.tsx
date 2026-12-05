import {type FC} from 'react';
import {TextControl} from '@wordpress/components';
import {__} from '@wordpress/i18n';
import DatePickerControl from './DatePickerControl';
import {isClosingBeforeOpening} from '../utils/auto-title';

export type ProductionDetailsValues = {
    name: string;
    date_start: string;
    date_end: string;
    show_times: string;
    ticket_url: string;
    venue: string;
};

export type ProductionDetailsFormProps = {
    values: ProductionDetailsValues;
    onChange: (nextValues: ProductionDetailsValues, changedField: keyof ProductionDetailsValues) => void;
    defaultTicketUrl?: string;
    renderHiddenInputs?: boolean;
};

const RequiredLabel: FC<{text: string}> = ({text}) => (
    <>
        {text}
        <span className="ccwp-required-indicator" aria-hidden="true">*</span>
    </>
);

const ProductionDetailsForm: FC<ProductionDetailsFormProps> = ({
    values,
    onChange,
    defaultTicketUrl = '',
    renderHiddenInputs = true,
}) => {
    const updateField = <K extends keyof ProductionDetailsValues>(
        field: K,
        value: ProductionDetailsValues[K]
    ) => {
        onChange({...values, [field]: value}, field);
    };

    const closingBeforeOpening = isClosingBeforeOpening(values.date_start, values.date_end);
    const closingError = closingBeforeOpening
        ? __('Closing date must be on or after the opening date.', 'curtain-call')
        : undefined;

    const ticketHelp = defaultTicketUrl
        ? __('Leave blank to use the default tickets URL from Curtain Call Settings.', 'curtain-call')
        : __('The "Default Tickets URL" in Curtain Call Settings will be used if left blank.', 'curtain-call');

    return (
        <div className="ccwp-details-form">
            <div className="ccwp-details-grid">
                <div className="ccwp-details-field ccwp-details-field--full">
                    <TextControl
                        __next40pxDefaultSize
                        __nextHasNoMarginBottom
                        label={<RequiredLabel text={__('Production Name', 'curtain-call')} />}
                        value={values.name}
                        onChange={value => updateField('name', value)}
                        name={renderHiddenInputs ? 'ccwp_production_name' : undefined}
                        placeholder={__('e.g. Little Shop of Horrors', 'curtain-call')}
                        required
                        help={__(
                            'Required. Used to auto-fill the post title with the opening year.',
                            'curtain-call'
                        )}
                    />
                </div>

                <div className="ccwp-details-field">
                    <DatePickerControl
                        label={__('Opening Date', 'curtain-call')}
                        name={renderHiddenInputs ? 'ccwp_date_start' : undefined}
                        value={values.date_start}
                        onChange={value => updateField('date_start', value)}
                        required
                    />
                </div>

                <div className="ccwp-details-field">
                    <DatePickerControl
                        label={__('Closing Date', 'curtain-call')}
                        name={renderHiddenInputs ? 'ccwp_date_end' : undefined}
                        value={values.date_end}
                        onChange={value => updateField('date_end', value)}
                        error={closingError}
                        required
                    />
                </div>

                <div className="ccwp-details-field">
                    <TextControl
                        __next40pxDefaultSize
                        __nextHasNoMarginBottom
                        label={__('Show Times', 'curtain-call')}
                        value={values.show_times}
                        onChange={value => updateField('show_times', value)}
                        name={renderHiddenInputs ? 'ccwp_show_times' : undefined}
                        placeholder={__('Thurs–Fri 7:30pm, Sat & Sun 3pm & 8pm', 'curtain-call')}
                    />
                </div>

                <div className="ccwp-details-field">
                    <TextControl
                        __next40pxDefaultSize
                        __nextHasNoMarginBottom
                        label={__('Venue', 'curtain-call')}
                        value={values.venue}
                        onChange={value => updateField('venue', value)}
                        name={renderHiddenInputs ? 'ccwp_venue' : undefined}
                        placeholder={__('Where the show is performed', 'curtain-call')}
                    />
                </div>

                <div className="ccwp-details-field ccwp-details-field--full">
                    <TextControl
                        __next40pxDefaultSize
                        __nextHasNoMarginBottom
                        type="url"
                        label={__('Ticket URL', 'curtain-call')}
                        value={values.ticket_url}
                        onChange={value => updateField('ticket_url', value)}
                        name={renderHiddenInputs ? 'ccwp_ticket_url' : undefined}
                        placeholder={defaultTicketUrl || 'https://tickets.example.com/events'}
                        help={ticketHelp}
                    />
                </div>
            </div>
        </div>
    );
};

ProductionDetailsForm.displayName = 'ProductionDetailsForm';

export default ProductionDetailsForm;
