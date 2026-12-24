import type { Router } from 'vue-router';
import NProgress from 'nprogress';
import { useUserStore } from '@/store';
import { isLogin } from '@/utils/auth';

export default function setupUserLoginInfoGuard(router: Router) {
  router.beforeEach(async (to) => {
    NProgress.start();
    const userStore = useUserStore();
    if (isLogin() && !userStore.role) {
      try {
        await userStore.info();
      } catch {
        userStore.logoutCallBack();
      }
    }
    if (!isLogin() && to.name !== 'login') {
      return {
        name: 'login',
        query: { ...to.query, redirect: String(to.name || 'Workplace') },
      };
    }
    if (isLogin() && to.name === 'login') return { name: 'Workplace' };
    return true;
  });
}
