import axios from 'axios';
import type { AxiosResponse } from 'axios';
import { Message } from '@arco-design/web-vue';
import { useUserStore } from '@/store';
import router from '@/router';
import { getToken } from '@/utils/auth';

export interface HttpResponse<T = unknown> {
  message: string;
  code: number;
  data: T;
}

axios.defaults.baseURL = import.meta.env.VITE_API_BASE_URL || '';
axios.defaults.headers.common.Accept = 'application/json';

axios.interceptors.request.use((config) => {
  const token = getToken();
  if (
    token &&
    config.url?.startsWith('/api/') &&
    config.url !== '/api/user/login'
  ) {
    config.headers = config.headers || {};
    config.headers.Authorization = `Bearer ${token}`;
  }
  return config;
});

axios.interceptors.response.use(
  (response: AxiosResponse<HttpResponse>) => {
    const res = response.data;
    if (res.code === 0) return res;

    const message = res.message || '请求失败';
    if (response.config.url !== '/api/user/login') Message.error(message);
    return Promise.reject(Object.assign(new Error(message), { response }));
  },
  (error) => {
    const { response, config } = error;
    const message =
      response?.data?.message ||
      (response ? '请求失败' : '请求失败，请检查网络连接');
    if (config?.url !== '/api/user/login') {
      if (
        response?.status === 401 &&
        getToken() &&
        config?.headers?.Authorization === `Bearer ${getToken()}`
      ) {
        useUserStore().logoutCallBack();
        if (config.url !== '/api/user/info') router.replace({ name: 'login' });
      }
      Message.error(message);
    }
    // Keep the response available to forms, including data.errors on HTTP 422.
    return Promise.reject(Object.assign(error, { message }));
  }
);
