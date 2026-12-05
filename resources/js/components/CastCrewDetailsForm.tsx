import {type FC} from 'react';
import {TextControl} from '@wordpress/components';
import {__} from '@wordpress/i18n';
import DatePickerControl from './DatePickerControl';

export type CastCrewDetailsValues = {
    name_first: string;
    name_last: string;
    self_title: string;
    birthday: string;
    hometown: string;
    fun_fact: string;
    website_link: string;
    instagram_link: string;
    facebook_link: string;
    twitter_link: string;
};

export type CastCrewDetailsFormProps = {
    values: CastCrewDetailsValues;
    onChange: (nextValues: CastCrewDetailsValues, changedField: keyof CastCrewDetailsValues) => void;
    renderHiddenInputs?: boolean;
};

const RequiredLabel: FC<{text: string}> = ({text}) => (
    <>
        {text}
        <span className="ccwp-required-indicator" aria-hidden="true">*</span>
    </>
);

const CastCrewDetailsForm: FC<CastCrewDetailsFormProps> = ({
    values,
    onChange,
    renderHiddenInputs = true,
}) => {
    const updateField = <K extends keyof CastCrewDetailsValues>(
        field: K,
        value: CastCrewDetailsValues[K]
    ) => {
        onChange({...values, [field]: value}, field);
    };

    return (
        <div className="ccwp-details-form">
            <div className="ccwp-details-grid">
                <div className="ccwp-details-field">
                    <TextControl
                        __next40pxDefaultSize
                        __nextHasNoMarginBottom
                        label={<RequiredLabel text={__('First Name', 'curtain-call')} />}
                        value={values.name_first}
                        onChange={value => updateField('name_first', value)}
                        name={renderHiddenInputs ? 'ccwp_name_first' : undefined}
                        required
                    />
                </div>

                <div className="ccwp-details-field">
                    <TextControl
                        __next40pxDefaultSize
                        __nextHasNoMarginBottom
                        label={<RequiredLabel text={__('Last Name', 'curtain-call')} />}
                        value={values.name_last}
                        onChange={value => updateField('name_last', value)}
                        name={renderHiddenInputs ? 'ccwp_name_last' : undefined}
                        required
                    />
                </div>

                <div className="ccwp-details-field ccwp-details-field--third">
                    <TextControl
                        __next40pxDefaultSize
                        __nextHasNoMarginBottom
                        label={<RequiredLabel text={__('Title', 'curtain-call')} />}
                        value={values.self_title}
                        onChange={value => updateField('self_title', value)}
                        name={renderHiddenInputs ? 'ccwp_self_title' : undefined}
                        placeholder={__('e.g. Actor, Director, Stage Manager', 'curtain-call')}
                        required
                        help={__(
                            'Primary role they identify with most across productions.',
                            'curtain-call'
                        )}
                    />
                </div>

                <div className="ccwp-details-field ccwp-details-field--third">
                    <TextControl
                        __next40pxDefaultSize
                        __nextHasNoMarginBottom
                        label={__('Hometown', 'curtain-call')}
                        value={values.hometown}
                        onChange={value => updateField('hometown', value)}
                        name={renderHiddenInputs ? 'ccwp_hometown' : undefined}
                        placeholder={__('e.g. Tampa, FL', 'curtain-call')}
                    />
                </div>

                <div className="ccwp-details-field ccwp-details-field--third">
                    <DatePickerControl
                        label={__('Birthday', 'curtain-call')}
                        name={renderHiddenInputs ? 'ccwp_birthday' : undefined}
                        value={values.birthday}
                        onChange={value => updateField('birthday', value)}
                    />
                </div>

                <div className="ccwp-details-field ccwp-details-field--full">
                    <TextControl
                        __next40pxDefaultSize
                        __nextHasNoMarginBottom
                        label={__('Fun Fact', 'curtain-call')}
                        value={values.fun_fact}
                        onChange={value => updateField('fun_fact', value)}
                        name={renderHiddenInputs ? 'ccwp_fun_fact' : undefined}
                        help={__('Keep to one short sentence.', 'curtain-call')}
                    />
                </div>
            </div>

            <fieldset className="ccwp-details-fieldset">
                <legend className="ccwp-details-fieldset-legend">
                    {__('Links & Social', 'curtain-call')}
                </legend>
                <div className="ccwp-details-grid">
                    <div className="ccwp-details-field">
                        <TextControl
                            __next40pxDefaultSize
                            __nextHasNoMarginBottom
                            type="url"
                            label={__('Website', 'curtain-call')}
                            value={values.website_link}
                            onChange={value => updateField('website_link', value)}
                            name={renderHiddenInputs ? 'ccwp_website_link' : undefined}
                            placeholder="https://example.com"
                        />
                    </div>

                    <div className="ccwp-details-field">
                        <TextControl
                            __next40pxDefaultSize
                            __nextHasNoMarginBottom
                            type="url"
                            label={__('Instagram', 'curtain-call')}
                            value={values.instagram_link}
                            onChange={value => updateField('instagram_link', value)}
                            name={renderHiddenInputs ? 'ccwp_instagram_link' : undefined}
                            placeholder="https://instagram.com/username"
                        />
                    </div>

                    <div className="ccwp-details-field">
                        <TextControl
                            __next40pxDefaultSize
                            __nextHasNoMarginBottom
                            type="url"
                            label={__('Facebook', 'curtain-call')}
                            value={values.facebook_link}
                            onChange={value => updateField('facebook_link', value)}
                            name={renderHiddenInputs ? 'ccwp_facebook_link' : undefined}
                            placeholder="https://facebook.com/username"
                        />
                    </div>

                    <div className="ccwp-details-field">
                        <TextControl
                            __next40pxDefaultSize
                            __nextHasNoMarginBottom
                            type="url"
                            label={__('Twitter / X', 'curtain-call')}
                            value={values.twitter_link}
                            onChange={value => updateField('twitter_link', value)}
                            name={renderHiddenInputs ? 'ccwp_twitter_link' : undefined}
                            placeholder="https://x.com/username"
                        />
                    </div>
                </div>
            </fieldset>
        </div>
    );
};

CastCrewDetailsForm.displayName = 'CastCrewDetailsForm';

export default CastCrewDetailsForm;
