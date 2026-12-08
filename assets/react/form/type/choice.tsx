import { useEffect, useLayoutEffect, useRef } from 'react';
import TomSelect from 'tom-select';
import 'tom-select/dist/css/tom-select.bootstrap5.css';
import { getInfo, applyChange } from '../dom';

export const Choice = ({ keys = [] }: { keys: Array<string> }) => {
    const { schema, id, name, value, errors } = getInfo(keys);
    const selectRef = useRef<HTMLSelectElement>(null);
    const tomRef = useRef<TomSelect | null>(null);
    const multiple = !!schema.multiple;
    const cls = (schema.attr && schema.attr.class) || 'form-select';
    const placeholder = (schema.attr && schema.attr['data-placeholder']) || '';
    const values = Array.isArray(value) ? value : (value ? [value] : []);
    const selected = values.map((item: any) => String(item));

    useEffect(() => {
        const element = selectRef.current;
        if (!element) {
            return;
        }

        const tom = new TomSelect(element, {
            plugins: multiple ? ['remove_button'] : undefined,
            placeholder: placeholder || undefined,
            hidePlaceholder: multiple,
            onChange: () => {
                applyChange(element);
            },
        });
        tomRef.current = tom;

        return () => {
            tomRef.current = null;
            tom.destroy();
        };
    }, []);

    const wanted = multiple ? selected : (selected[0] ?? '');
    useLayoutEffect(() => {
        const tom = tomRef.current;
        if (!tom) {
            return;
        }
        const current = tom.getValue();
        const currentKey = Array.isArray(current) ? current.join('\u0001') : current;
        const wantedKey = Array.isArray(wanted) ? wanted.join('\u0001') : wanted;
        if (currentKey !== wantedKey) {
            tom.setValue(wanted, true);
        }
    });

    const invalid = errors.length > 0;
    useEffect(() => {
        const wrapper = selectRef.current?.nextElementSibling;
        if (wrapper?.classList.contains('ts-wrapper')) {
            wrapper.classList.toggle('is-invalid', invalid);
        }
    }, [id, invalid]);

    return (
        <div className="mb-0">
            <label className="form-label" htmlFor={id}>{schema.label}</label>
            <select
                ref={selectRef}
                className={cls}
                id={id}
                name={multiple ? `${name}[]` : name}
                multiple={multiple}
                defaultValue={multiple ? selected : (selected[0] ?? '')}
            >
                {(schema.choices || []).map((choice: any, index: number) => (
                    <option key={`${choice.value}-${index}`} value={choice.value ?? ''}>{choice.label}</option>
                ))}
            </select>
            <div id={id ? `${id}-error` : undefined} className={errors.length ? 'invalid-feedback d-block' : 'invalid-feedback d-none'}>
                {errors.map((message: string) => (
                    <div key={message} className="invalid-feedback d-block">{message}</div>
                ))}
            </div>
        </div>
    );
};
