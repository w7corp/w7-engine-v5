import { DEFAULT_LAYOUT } from '../base';
import { AppRouteRecordRaw } from '../types';

const PLUGIN: AppRouteRecordRaw = {
  path: '/plugin',
  name: 'plugin',
  component: DEFAULT_LAYOUT,
  redirect: '/plugin/list',
  meta: {
    locale: 'menu.plugin',
    requiresAuth: true,
    icon: 'icon-common',
    hideChildrenInMenu: true,
    order: 2,
  },
  children: [
    {
      path: 'view/:id/:entry',
      name: 'PluginView',
      component: () => import('@/views/plugin/view.vue'),
      meta: {
        locale: 'menu.plugin',
        requiresAuth: true,
        activeMenu: 'plugin',
        hideInMenu: true,
        roles: ['*'],
        ignoreCache: true,
      },
    },
    {
      path: 'list',
      name: 'PluginList',
      component: () => import('@/views/plugin/index.vue'),
      meta: {
        locale: 'menu.plugin',
        requiresAuth: true,
        activeMenu: 'plugin',
        roles: ['*'],
        ignoreCache: true,
      },
    },
  ],
};
export default PLUGIN;
