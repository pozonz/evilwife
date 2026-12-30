import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';

type ModelRow = {
    id: string;
    className: string;
    title: string;
    modelCategory: string;
};

export const Models = ({ cmsSectionId }: { cmsSectionId: string }) => {
    const listBase = `/manage/${cmsSectionId}`;
    const [rows, setRows] = useState<ModelRow[]>([]);
    const [pending, setPending] = useState<ModelRow | null>(null);

    useEffect(() => {
        let cancelled = false;

        fetch('/manage/api/models', {
            credentials: 'same-origin',
            headers: { Accept: 'application/json' },
        })
            .then(async (response) => (response.ok ? response.json() : []))
            .then((data) => {
                if (!cancelled) {
                    setRows(Array.isArray(data) ? data : []);
                }
            })
            .catch(() => {
                if (!cancelled) {
                    setRows([]);
                }
            });

        return () => {
            cancelled = true;
        };
    }, []);

    const remove = async () => {
        if (!pending) {
            return;
        }

        const response = await fetch(`/manage/api/model/${pending.id}/delete`, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { Accept: 'application/json' },
        });

        if (response.ok) {
            setRows((current) => current.filter((row) => row.id !== pending.id));
        }
        setPending(null);
    };

    return (
        <>
            <div className="d-flex justify-content-end mb-3">
                <Link to={`${listBase}/model/new`} className="btn btn-primary">Add model</Link>
            </div>
            <table className="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Class name</th>
                        <th>Title</th>
                        <th>Type</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    {rows.map((row) => (
                        <tr key={row.id}>
                            <td>{row.className}</td>
                            <td>{row.title}</td>
                            <td>{row.modelCategory}</td>
                            <td className="text-end text-nowrap">
                                <Link to={`${listBase}/model/${row.id}`} className="text-body me-3" aria-label={`Edit ${row.className}`}>
                                    <i className="fa-solid fa-pencil" />
                                </Link>
                                <button type="button" className="btn btn-link text-danger p-0" aria-label={`Remove ${row.className}`} onClick={() => setPending(row)}>
                                    <i className="fa-solid fa-xmark" />
                                </button>
                            </td>
                        </tr>
                    ))}
                </tbody>
            </table>

            {pending ? (
                <>
                    <div className="modal fade show d-block" tabIndex={-1} role="dialog" aria-modal="true" aria-labelledby="delete-model-title">
                        <div className="modal-dialog modal-dialog-centered">
                            <div className="modal-content">
                                <div className="modal-header">
                                    <h2 className="modal-title fs-5" id="delete-model-title">Delete model</h2>
                                    <button type="button" className="btn-close" aria-label="Close" onClick={() => setPending(null)} />
                                </div>
                                <div className="modal-body">
                                    Delete {pending.className}? This removes the model folder.
                                </div>
                                <div className="modal-footer">
                                    <button type="button" className="btn btn-light border" onClick={() => setPending(null)}>Cancel</button>
                                    <button type="button" className="btn btn-danger" onClick={() => void remove()}>Delete</button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div className="modal-backdrop fade show" />
                </>
            ) : null}
        </>
    );
};
