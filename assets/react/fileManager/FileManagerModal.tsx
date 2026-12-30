import { useEffect, useState } from 'react';

import { FileManager } from './FileManager';
import type { AssetEntry, FileManagerSelectionMode } from './types';

type FileManagerModalProps = {
    open: boolean;
    title?: string;
    selectionMode?: Exclude<FileManagerSelectionMode, 'browse'>;
    initialPath?: string;
    onClose: () => void;
    onConfirm: (files: AssetEntry[]) => void;
};

export const FileManagerModal = ({
    open,
    title = 'Choose file',
    selectionMode = 'single',
    initialPath = '',
    onClose,
    onConfirm,
}: FileManagerModalProps) => {
    const [selected, setSelected] = useState<AssetEntry[]>([]);

    useEffect(() => {
        if (open) {
            setSelected([]);
        }
    }, [open]);

    if (!open) {
        return null;
    }

    return (
        <>
            <div className="modal fade show d-block file-manager-modal" tabIndex={-1} role="dialog" aria-modal="true">
                <div className="modal-dialog modal-dialog-centered modal-xl">
                    <div className="modal-content">
                        <div className="modal-header py-2">
                            <h2 className="modal-title fs-6 mb-0">{title}</h2>
                            <button type="button" className="btn-close" aria-label="Close" onClick={onClose} />
                        </div>
                        <div className="modal-body p-2">
                            <FileManager
                                selectionMode={selectionMode}
                                initialPath={initialPath}
                                onSelect={setSelected}
                            />
                        </div>
                        <div className="modal-footer py-2">
                            <button type="button" className="btn btn-light border btn-sm" onClick={onClose}>
                                Cancel
                            </button>
                            <button
                                type="button"
                                className="btn btn-primary btn-sm"
                                disabled={selected.length === 0}
                                onClick={() => onConfirm(selected)}
                            >
                                Use selected
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <div className="modal-backdrop fade show" />
        </>
    );
};