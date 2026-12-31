import { DEFAULT_LAYOUT } from '../base';
import { AppRouteRecordRaw } from '../types';

const MODULE: AppRouteRecordRaw = {
  path: '/module',
  name: 'module',
  component: DEFAULT_LAYOUT,
  redirect: '/module/list',
  meta: {
    locale: 'menu.module',
    requiresAuth: true,
    icon: 'icon-common',
    hideChildrenInMenu: true,
    order: 2,
  },
  children: [
    {
      path: 'view/:id/:entry',
      name: 'ModuleView',
      component: () => import('@/views/module/view.vue'),
      meta: {
        locale: 'menu.module',
        requiresAuth: true,
        activeMenu: 'module',
        hideInMenu: true,
        roles: ['*'],
        ignoreCache: true,
      },
    },
    {
      path: 'list',
      name: 'ModuleList',
      component: () => import('@/views/module/index.vue'),
      meta: {
        locale: 'menu.module',
        requiresAuth: true,
        activeMenu: 'module',
        roles: ['*'],
        ignoreCache: true,
      },
    },
  ],
};
export default MODULE;
