import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';

type DaoColumn = {
    field: string;
    label: string;
    width: number | null;
};

type DaoRow = {
    id: number;
    [key: string]: string | number | null;
};

export const Daos = ({ modelId, cmsSectionId }: { modelId: string; cmsSectionId?: string }) => {
    const listBase = cmsSectionId ? `/manage/${cmsSectionId}/${modelId}` : `/manage/dao/${modelId}`;
    const [columns, setColumns] = useState<DaoColumn[]>([]);
    const [rows, setRows] = useState<DaoRow[]>([]);
    const [pending, setPending] = useState<DaoRow | null>(null);

    useEffect(() => {
        let cancelled = false;

        fetch(`/manage/api/daos/${modelId}`, {
            credentials: 'same-origin',
            headers: { Accept: 'application/json' },
        })
            .then(async (response) => (response.ok ? response.json() : { columns: [], rows: [] }))
            .then((data) => {
                if (!cancelled) {
                    setColumns(Array.isArray(data.columns) ? data.columns : []);
                    setRows(Array.isArray(data.rows) ? data.rows : []);
                }
            })
            .catch(() => {
                if (!cancelled) {
                    setColumns([]);
                    setRows([]);
                }
            });

        return () => {
            cancelled = true;
        };
    }, [modelId]);

    const remove = async () => {
        if (!pending) {
            return;
        }

        const response = await fetch(`/manage/api/dao/${modelId}/${pending.id}/delete`, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { Accept: 'application/json' },
        });

        if (response.ok) {
            setRows((current) => current.filter((row) => row.id !== pending.id));
        }
        setPending(null);
    };

    const pendingLabel = pending ? String(pending[columns[0]?.field] ?? pending.id) : '';

    return (
        <>
            <div className="d-flex justify-content-end mb-3">
                <Link to={`${listBase}/new`} className="btn btn-primary">Add</Link>
            </div>
            <table className="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        {columns.map((column) => (
                            <th key={column.field} style={column.width ? { width: column.width } : undefined}>{column.label}</th>
                        ))}
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    {rows.map((row) => (
                        <tr key={row.id}>
                            {columns.map((column) => (
                                <td key={column.field}>{row[column.field] ?? ''}</td>
                            ))}
                            <td className="text-end text-nowrap">
                                <Link to={`${listBase}/${row.id}`} className="text-body me-3" aria-label={`Edit ${row[columns[0]?.field] ?? row.id}`}>
                                    <i className="fa-solid fa-pencil" />
                                </Link>
                                <button type="button" className="btn btn-link text-danger p-0" aria-label={`Remove ${row[columns[0]?.field] ?? row.id}`} onClick={() => setPending(row)}>
                                    <i className="fa-solid fa-xmark" />
                                </button>
                            </td>
                        </tr>
                    ))}
                </tbody>
            </table>

            {pending ? (
                <>
                    <div className="modal fade show d-block" tabIndex={-1} role="dialog" aria-modal="true" aria-labelledby="delete-dao-title">
                        <div className="modal-dialog modal-dialog-centered">
                            <div className="modal-content">
                                <div className="modal-header">
                                    <h2 className="modal-title fs-5" id="delete-dao-title">Delete</h2>
                                    <button type="button" className="btn-close" aria-label="Close" onClick={() => setPending(null)} />
                                </div>
                                <div className="modal-body">
                                    Delete {pendingLabel}?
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
