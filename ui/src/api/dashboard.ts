import axios from 'axios';
import debug from '@/utils/env';

export type Vendor = 'wechat' | 'douyin' | 'kuaishou';
export type PlatformKind = 'official' | 'miniapp' | 'minigame' | 'livegame';
export type PluginStatus =
  | 'running'
  | 'stopped'
  | 'starting'
  | 'error'
  | 'unknown';

export interface DashboardData {
  overview: {
    platform_total: number;
    platform_enabled: number;
    plugin_total: number;
    plugin_running: number;
    user_total: number;
    user_enabled: number;
    platform_error: number;
    plugin_error: number;
  };
  platform_distribution: {
    vendor: Vendor;
    kind: PlatformKind;
    count: number;
  }[];
  recent_platforms: {
    id: number;
    name: string;
    vendor: Vendor;
    kind: PlatformKind;
    status: 'normal' | 'error' | 'disabled';
    created_at: string;
  }[];
  plugins: {
    id: string;
    name: string;
    version: string;
    status: PluginStatus;
  }[];
  system_info: {
    version: string;
    php: string;
    laravel: string;
    frankenphp: string;
    mysql: string;
    cache: string;
    queue: string;
    docker: 'normal' | 'error' | 'unknown';
  };
}

export async function queryDashboard(): Promise<DashboardData> {
  // Mock.js is disabled in production. Remove this preview when the API ships.
  if (!debug) {
    const { default: sampleDashboard } = await import(
      '@/views/dashboard/workplace/sample'
    );
    return sampleDashboard;
  }
  const { data } = await axios.get<DashboardData>('/api/dashboard');
  return data;
}
