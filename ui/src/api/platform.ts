import axios from 'axios';
import type { Vendor, PlatformKind } from './dashboard';

export type Catalog = Record<Vendor, Partial<Record<PlatformKind, string>>>;
export interface Platform {
  id: number;
  name: string;
  vendor: Vendor;
  type: PlatformKind;
  app_id: string;
  status: boolean;
  logo: string | null;
  remark: string | null;
}
export interface PlatformConfig {
  webhook_app_secret?: string | null;
  original_id?: string | null;
  host?: string;
  server_ip?: string | null;
  server_url?: string | null;
  token?: string;
  encoding_aes_key?: string;
}
export type PlatformForm = Omit<Platform, 'id' | 'vendor' | 'type'> & {
  config: PlatformConfig & { app_secret: string };
};
export interface Filters {
  page: number;
  page_size: number;
  vendor?: Vendor;
  type?: PlatformKind;
  keyword?: string;
  status?: number;
}
const url = '/api/platforms';
export const getTypes = () => axios.get<Catalog>(`${url}/types`);
export const getPlatforms = (params: Filters) =>
  axios.get<{ list: Platform[]; total: number }>(url, { params });
export const createPlatform = (
  data: PlatformForm & Pick<Platform, 'vendor' | 'type'>
) => axios.post(url, data);
export const updatePlatform = (id: number, data: Partial<PlatformForm>) =>
  axios.patch(`${url}/${id}`, data);
export const deletePlatform = (id: number) => axios.delete(`${url}/${id}`);

export const getPlatform = (id: number) =>
  axios.get<Platform & { config: PlatformForm['config'] }>(`${url}/${id}`);

export const getWechatDefaults = (type: 'official' | 'miniapp') =>
  axios.post<{
    host: string;
    server_ip: string | null;
    token: string;
    encoding_aes_key: string;
  }>(`${url}/wechat/${type}/defaults`);

export const getDouyinDefaults = () =>
  axios.get<{ host: string; server_url: null }>(
    `${url}/douyin/miniapp/defaults`
  );

export const getKuaishouDefaults = () =>
  axios.get<{ host: string }>(`${url}/kuaishou/miniapp/defaults`);
