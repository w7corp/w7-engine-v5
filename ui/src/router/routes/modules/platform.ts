import { DEFAULT_LAYOUT } from '../base';
import { AppRouteRecordRaw } from '../types';

const PLATFORM: AppRouteRecordRaw = {
  path: '/platform',
  name: 'platform',
  component: DEFAULT_LAYOUT,
  redirect: '/platform/list',
  meta: {
    locale: 'menu.platform',
    requiresAuth: true,
    icon: 'icon-apps',
    hideChildrenInMenu: true,
    order: 1,
  },
  children: [
    {
      path: 'list',
      name: 'PlatformList',
      component: () => import('@/views/platform/index.vue'),
      meta: {
        locale: 'menu.platform',
        requiresAuth: true,
        activeMenu: 'platform',
        roles: ['*'],
        ignoreCache: true,
      },
    },
  ],
};
export default PLATFORM;
