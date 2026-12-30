import '../core/css/model.less';

import { useEffect } from 'react';
import { useNavigate } from 'react-router-dom';
import { Form } from './form/Form';
import useFormStore from './form/store';

export const Dao = ({ className, id, cmsSectionId }: { className: string; id: string; cmsSectionId?: string }) => {
    const navigate = useNavigate();
    const savedId = useFormStore((state) => state.data?.id);
    const schemaUrl = `/manage/api/dao/${className}/${id}/schema`;
    const saveUrl = `/manage/api/dao/${className}/save`;
    const validateUrl = `/manage/api/dao/${className}/validate`;

    useEffect(() => {
        if (id === 'new' && savedId) {
            navigate(cmsSectionId ? `/manage/${cmsSectionId}/${className}/${savedId}` : `/manage/dao/${className}/${savedId}`, { replace: true });
        }
    }, [className, id, savedId, navigate, cmsSectionId]);

    return (
        <div className="model-builder d-flex align-items-start gap-3">
            <div className="fields-panel card shadow-sm">
                <div className="card-body">
                    <Form schemaUrl={schemaUrl} saveUrl={saveUrl} validateUrl={validateUrl} />
                </div>
            </div>

            <div className="toolbar-panel card shadow-sm">
                <div className="card-body py-2 px-3 d-flex align-items-center gap-3">
                    <div className="form-check form-switch mb-0">
                        <input className="form-check-input" type="checkbox" id="dao-status" defaultChecked />
                        <label className="form-check-label visually-hidden" htmlFor="model-status">Enabled</label>
                    </div>
                    <button type="button" className="btn btn-light border" data-model-apply>Apply</button>
                    <button type="button" className="btn btn-info text-white" data-model-save>Save &amp; exit</button>
                </div>
            </div>
        </div>
    );
};
