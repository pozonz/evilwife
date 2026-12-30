import 'admin-lte/dist/css/adminlte.min.css';
import '@fortawesome/fontawesome-free/css/all.min.css';
import 'bootstrap';
import '../core/css/main.less';

import { createRoot } from 'react-dom/client';
import { BrowserRouter, Route, Routes, useParams } from 'react-router-dom';
import { RequireAuth } from './auth';
import { Dao } from './dao';
import { Daos } from './daos';
import { Dashboard } from './dashboard';
import { CmsLayout } from './layout';
import { Login } from './login';
import { Model } from './model';
import { Models } from './models';
import { CmsSection } from './cmsSection';
import { CmsSections } from './cmsSections';
import { ModelBlock } from './modelBlock';
import { ModelBlocks } from './modelBlocks';
import { TwoFactor } from './twoFactor';
import { TwoFactorSettings } from './twoFactorSettings';
import { AssetsPage } from './assetsPage';

const ModelsRoute = () => {
    const { cmsSectionId } = useParams();
    if (!cmsSectionId) {
        return null;
    }
    return <Models cmsSectionId={cmsSectionId} />;
};

const ModelRoute = () => {
    const { className } = useParams();
    if (!className) {
        return null;
    }
    return <Model className={className} />;
};

const ModelBlocksRoute = () => {
    const { cmsSectionId } = useParams();
    if (!cmsSectionId) {
        return null;
    }
    return <ModelBlocks cmsSectionId={cmsSectionId} />;
};

const ModelBlockRoute = () => {
    const { id } = useParams();
    if (!id) {
        return null;
    }
    return <ModelBlock id={id} />;
};

const CmsSectionsRoute = () => {
    const { cmsSectionId } = useParams();
    if (!cmsSectionId) {
        return null;
    }
    return <CmsSections cmsSectionId={cmsSectionId} />;
};

const CmsSectionRoute = () => {
    const { id } = useParams();
    if (!id) {
        return null;
    }
    return <CmsSection id={id} />;
};

const DaosRoute = () => {
    const { modelId, cmsSectionId } = useParams();
    if (!modelId) {
        return null;
    }
    return <Daos modelId={modelId} cmsSectionId={cmsSectionId} />;
};

const DaoRoute = () => {
    const { className, id, cmsSectionId, modelId, daoId } = useParams();
    const resolvedModelId = modelId || className;
    const resolvedDaoId = daoId || id;
    if (!resolvedModelId || !resolvedDaoId) {
        return null;
    }
    return <Dao className={resolvedModelId} id={resolvedDaoId} cmsSectionId={cmsSectionId} />;
};

const CmsSectionHomeRoute = () => {
    const { cmsSectionId } = useParams();
    if (cmsSectionId === 'assets') {
        return <AssetsPage />;
    }
    return <Dashboard />;
};

const root = document.getElementById('cms-app');
if (root) {
    createRoot(root).render(
        <BrowserRouter future={{ v7_relativeSplatPath: true }}>
            <Routes>
                <Route path="/manage/login" element={<Login />} />
                <Route path="/manage/2fa" element={<TwoFactor />} />
                <Route element={<RequireAuth />}>
                    <Route element={<CmsLayout />}>
                        <Route path="/manage" element={<Dashboard />} />
                        <Route path="/manage/dashboard" element={<Dashboard />} />
                        <Route path="/manage/security/two-factor" element={<TwoFactorSettings />} />
                        <Route path="/manage/daos/:modelId" element={<DaosRoute />} />
                        <Route path="/manage/dao/:className/:id" element={<DaoRoute />} />
                        <Route path="/manage/:cmsSectionId/models" element={<ModelsRoute />} />
                        <Route path="/manage/:cmsSectionId/model/:className" element={<ModelRoute />} />
                        <Route path="/manage/:cmsSectionId/model-blocks" element={<ModelBlocksRoute />} />
                        <Route path="/manage/:cmsSectionId/model-block/:id" element={<ModelBlockRoute />} />
                        <Route path="/manage/:cmsSectionId/cms-sections" element={<CmsSectionsRoute />} />
                        <Route path="/manage/:cmsSectionId/cms-section/:id" element={<CmsSectionRoute />} />
                        <Route path="/manage/:cmsSectionId/:modelId/:daoId" element={<DaoRoute />} />
                        <Route path="/manage/:cmsSectionId/:modelId" element={<DaosRoute />} />
                        <Route path="/manage/:cmsSectionId" element={<CmsSectionHomeRoute />} />
                    </Route>
                </Route>
            </Routes>
        </BrowserRouter>
    );
}