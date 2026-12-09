import useFormStore from '../store';
import { applyChange, getInfo } from '../dom';
import { Wysiwyg } from './wysiwyg';

const multiple = (widget: string) => widget === 'Choice multi' || widget === 'Choice sortable' || widget === 'Choice tree multi';

const inputType = (widget: string) => {
    if (widget === 'Email') {
        return 'email';
    }
    if (widget === 'Date picker') {
        return 'date';
    }
    if (widget === 'Date & time picker') {
        return 'datetime-local';
    }
    if (widget === 'Time picker') {
        return 'time';
    }
    return 'text';
};

const writeItems = (keys: string[], items: any[]) => {
    const { data, update, validate } = useFormStore.getState();
    const next = Array.isArray(data) ? [...data] : { ...(data ?? {}) };
    let object: any = next;

    for (let i = 0; i < keys.length - 1; i++) {
        const key = keys[i];
        const child = object[key];
        const copy = child == null || typeof child !== 'object'
            ? (/^\d+$/.test(String(keys[i + 1])) ? [] : {})
            : (Array.isArray(child) ? [...child] : { ...child });
        object[key] = copy;
        object = copy;
    }

    object[keys[keys.length - 1]] = items;
    update({ data: next, errors: null });
    setTimeout(() => validate(), 500);
};

const BlockField = ({ keys, field }: { keys: string[]; field: any }) => {
    const widget = String(field.widget || 'Text');
    if (widget === 'Hidden' || widget === 'Placeholder') {
        return null;
    }

    const { id, name, value, errors } = getInfo(keys);
    const invalid = errors.length ? ' is-invalid' : '';

    if (widget === 'Checkbox') {
        return (
            <div className="form-check">
                <input
                    className={`form-check-input${invalid}`}
                    type="checkbox"
                    id={id}
                    name={name}
                    value="1"
                    checked={value === true || value === 1 || value === '1'}
                    onChange={(event) => applyChange(event.currentTarget)}
                />
                <label className="form-check-label" htmlFor={id}>{field.title}</label>
            </div>
        );
    }

    if (widget === 'Wysiwyg') {
        return <Wysiwyg keys={keys} label={field.title} />;
    }

    if (widget === 'Textarea' || widget === 'Multiple key value pair') {
        return (
            <div>
                <label className="form-label" htmlFor={id}>{field.title}</label>
                <textarea
                    className={`form-control${invalid}`}
                    id={id}
                    name={name}
                    rows={3}
                    value={value ?? ''}
                    onChange={(event) => applyChange(event.currentTarget)}
                />
            </div>
        );
    }

    if (widget.startsWith('Choice')) {
        const choices = Array.isArray(field.choices) ? field.choices : [];
        const many = multiple(widget);
        const selected = many ? (Array.isArray(value) ? value.map(String) : []) : (value ?? '');

        return (
            <div>
                <label className="form-label" htmlFor={id}>{field.title}</label>
                <select
                    className={`form-select${invalid}`}
                    id={id}
                    name={many ? `${name}[]` : name}
                    multiple={many}
                    value={selected}
                    onChange={(event) => applyChange(event.currentTarget)}
                >
                    {many ? null : <option value=""></option>}
                    {choices.map((choice: any) => (
                        <option key={String(choice.value)} value={choice.value ?? ''}>{choice.label}</option>
                    ))}
                </select>
            </div>
        );
    }

    return (
        <div>
            <label className="form-label" htmlFor={id}>{field.title}</label>
            <input
                className={`form-control${invalid}`}
                id={id}
                name={name}
                type={inputType(widget)}
                value={value ?? ''}
                onChange={(event) => applyChange(event.currentTarget)}
            />
        </div>
    );
};

export const ContentBlocks = ({ keys = [] }: { keys: Array<string> }) => {
    const { schema, value } = getInfo(keys);
    const blocks = Array.isArray(schema.blocks) ? schema.blocks : [];
    const items = Array.isArray(value) ? value : [];

    const add = (id: string) => {
        const block = blocks.find((item: any) => item.id === id);
        if (!block) {
            return;
        }
        writeItems(keys, [...items, { block: block.id }]);
    };

    return (
        <div className="content-blocks">
            <label className="form-label">{schema.label}</label>
            <div className="row g-3 mb-3">
                <div className="col-md-6">
                    <select className="form-select" value="" onChange={(event) => add(event.target.value)}>
                        <option value="">Add a block</option>
                        {blocks.map((block: any) => (
                            <option key={block.id} value={block.id}>{block.title}</option>
                        ))}
                    </select>
                </div>
            </div>
            {items.map((item: any, index: number) => {
                const block = blocks.find((entry: any) => entry.id === item?.block);
                return (
                    <div className="content-block" key={`${item?.block ?? 'block'}-${index}`}>
                        <div className="content-block-head">
                            <span>{block?.title || 'Block'}</span>
                            <button
                                type="button"
                                aria-label="Remove"
                                onClick={() => writeItems(keys, items.filter((_entry: any, itemIndex: number) => itemIndex !== index))}
                            >
                                <i className="fa-solid fa-xmark" />
                            </button>
                        </div>
                        <div className="content-block-body">
                            <div className="row g-3">
                                {(block?.items || []).map((field: any) => (
                                    field.widget === 'Hidden' || field.widget === 'Placeholder' ? null : (
                                        <div key={field.id} className={field.widget === 'Textarea' || field.widget === 'Wysiwyg' ? 'col-12' : 'col-md-6'}>
                                            <BlockField keys={[...keys, String(index), field.id]} field={field} />
                                        </div>
                                    )
                                ))}
                            </div>
                        </div>
                    </div>
                );
            })}
        </div>
    );
};
