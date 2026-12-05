import {type FC, useCallback, useEffect, useRef, useState} from 'react';
import {type ProductionDetails} from '../types/metaboxes';
import {buildProductionTitle} from '../utils/auto-title';
import {dateToFormat} from '../utils/dates';
import ProductionDetailsForm, {type ProductionDetailsValues} from './ProductionDetailsForm';

export type ProductionDetailsMetaboxProps = {
    initialDetails?: ProductionDetails | undefined;
    defaultTicketUrl?: string;
};

function syncClassicTitleInput(title: string): void {
    const titleInput = document.getElementById('title') as HTMLInputElement | null;
    if (!titleInput) {
        return;
    }

    titleInput.value = title;
    const promptLabel = document.getElementById('title-prompt-text');
    if (promptLabel) {
        promptLabel.classList.toggle('screen-reader-text', title.trim() !== '');
    }
}

const ProductionDetailsMetabox: FC<ProductionDetailsMetaboxProps> = ({
    initialDetails,
    defaultTicketUrl = '',
}) => {
    const [values, setValues] = useState<ProductionDetailsValues>(() => ({
        name: initialDetails?.name || '',
        date_start: dateToFormat(initialDetails?.date_start, {input: 'yyyy-MM-dd', output: 'MM/dd/yyyy'}) || '',
        date_end: dateToFormat(initialDetails?.date_end, {input: 'yyyy-MM-dd', output: 'MM/dd/yyyy'}) || '',
        show_times: initialDetails?.show_times || '',
        ticket_url: initialDetails?.ticket_url || '',
        venue: initialDetails?.venue || '',
    }));

    const autoFillTitleRef = useRef<boolean>(false);

    useEffect(() => {
        const titleInput = document.getElementById('title') as HTMLInputElement | null;
        if (!titleInput) {
            return;
        }

        autoFillTitleRef.current = titleInput.value.trim() === '';

        const handleManualTitleInput = () => {
            autoFillTitleRef.current = titleInput.value.trim() === '';
        };

        titleInput.addEventListener('input', handleManualTitleInput);

        return () => {
            titleInput.removeEventListener('input', handleManualTitleInput);
        };
    }, []);

    const handleChange = useCallback((
        nextValues: ProductionDetailsValues,
        changedField: keyof ProductionDetailsValues
    ) => {
        setValues(nextValues);

        if (
            autoFillTitleRef.current &&
            (changedField === 'name' || changedField === 'date_start' || changedField === 'date_end')
        ) {
            const nextTitle = buildProductionTitle(
                nextValues.name,
                nextValues.date_start,
                nextValues.date_end
            );
            syncClassicTitleInput(nextTitle);
        }
    }, []);

    return (
        <div className="ccwp-react-metabox">
            <ProductionDetailsForm
                values={values}
                onChange={handleChange}
                defaultTicketUrl={defaultTicketUrl}
                renderHiddenInputs={true}
            />
        </div>
    );
};

ProductionDetailsMetabox.displayName = 'ProductionDetailsMetabox';

export default ProductionDetailsMetabox;
