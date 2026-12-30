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
import { MenuItem } from './menuItem';
import { MenuItems } from './menuItems';
import { ModelBlock } from './modelBlock';
import { ModelBlocks } from './modelBlocks';
import { TwoFactor } from './twoFactor';
import { TwoFactorSettings } from './twoFactorSettings';

const ModelsRoute = () => {
    const { menuItemId } = useParams();
    if (!menuItemId) {
        return null;
    }
    return <Models menuItemId={menuItemId} />;
};

const ModelRoute = () => {
    const { className } = useParams();
    if (!className) {
        return null;
    }
    return <Model className={className} />;
};

const ModelBlocksRoute = () => {
    const { menuItemId } = useParams();
    if (!menuItemId) {
        return null;
    }
    return <ModelBlocks menuItemId={menuItemId} />;
};

const ModelBlockRoute = () => {
    const { id } = useParams();
    if (!id) {
        return null;
    }
    return <ModelBlock id={id} />;
};

const MenuItemsRoute = () => {
    const { menuItemId } = useParams();
    if (!menuItemId) {
        return null;
    }
    return <MenuItems menuItemId={menuItemId} />;
};

const MenuItemRoute = () => {
    const { id } = useParams();
    if (!id) {
        return null;
    }
    return <MenuItem id={id} />;
};

const DaosRoute = () => {
    const { modelId, menuItemId } = useParams();
    if (!modelId) {
        return null;
    }
    return <Daos modelId={modelId} menuItemId={menuItemId} />;
};

const DaoRoute = () => {
    const { className, id, menuItemId, modelId, daoId } = useParams();
    const resolvedModelId = modelId || className;
    const resolvedDaoId = daoId || id;
    if (!resolvedModelId || !resolvedDaoId) {
        return null;
    }
    return <Dao className={resolvedModelId} id={resolvedDaoId} menuItemId={menuItemId} />;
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
                        <Route path="/manage/:menuItemId/models" element={<ModelsRoute />} />
                        <Route path="/manage/:menuItemId/model/:className" element={<ModelRoute />} />
                        <Route path="/manage/:menuItemId/model-blocks" element={<ModelBlocksRoute />} />
                        <Route path="/manage/:menuItemId/model-block/:id" element={<ModelBlockRoute />} />
                        <Route path="/manage/:menuItemId/menu-items" element={<MenuItemsRoute />} />
                        <Route path="/manage/:menuItemId/menu-item/:id" element={<MenuItemRoute />} />
                        <Route path="/manage/:menuItemId/:modelId/:daoId" element={<DaoRoute />} />
                        <Route path="/manage/:menuItemId/:modelId" element={<DaosRoute />} />
                        <Route path="/manage/:menuItemId" element={<Dashboard />} />
                    </Route>
                </Route>
            </Routes>
        </BrowserRouter>
    );
}
