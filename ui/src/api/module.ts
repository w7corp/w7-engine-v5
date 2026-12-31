import axios from 'axios';

export interface ModulePage {
  name: string;
  title: string;
  type: 'iframe' | 'wujie';
}
export interface Module {
  views: ModulePage[];
  view_ready: boolean;
  id: number;
  name: string;
  title: string;
  description: string;
  version: string;
  logo: string | null;
  tags: string[];
  install_status: 'installed' | 'uninstalled' | 'failed';
  runtime_status: string | null;
  active_task_id: number | null;
  last_task_id: number | null;
}
export interface ModuleDetail extends Module {
  readme: string;
  form: {
    name: string;
    label: string;
    description: string;
    type: string;
    default: unknown;
    value: unknown;
    required: boolean;
    saved: boolean;
    span: number;
    multiple: boolean;
    values: { label: string; value: string | number }[];
    placeholder: string;
  }[];
}

const url = '/api/modules';
export const getModules = (params: {
  keyword: string;
  tag?: string;
  page: number;
  page_size: number;
}) =>
  axios.get<{ list: Module[]; total: number; tags: string[] }>(url, { params });
export const getModule = (id: number) =>
  axios.get<ModuleDetail>(`${url}/${id}`);
export const deleteModule = (id: number) => axios.delete(`${url}/${id}`);
export function uploadModule(file: File) {
  const data = new FormData();
  data.append('file', file);
  return axios.post<Module>(url, data);
}

export const actionLabels = {
  install: '安装',
  configure: '修改配置',
  start: '启动',
  stop: '停止',
  restart: '重启',
  logs: '运行日志',
  status: '刷新状态',
  uninstall: '卸载',
  history: '任务日志',
};
export type Action = keyof typeof actionLabels;
export interface ModuleTask {
  id: number;
  action: Action;
  status:
    | 'queued'
    | 'running'
    | 'cancelling'
    | 'cancelled'
    | 'succeeded'
    | 'failed';
  log: string;
  offset: number;
}
export const startTask = (
  id: number,
  action: Action,
  settings?: Record<string, unknown>
) => axios.post<ModuleTask>([url, id, 'tasks'].join('/'), { action, settings });
export const pollTask = (id: number, offset: number) =>
  axios.get<ModuleTask>(['/api/module-tasks', id].join('/'), {
    params: { offset },
  });
export const cancelTask = (id: number) =>
  axios.post(['/api/module-tasks', id, 'cancel'].join('/'));

export const openPage = (id: number, name: string, trusted: boolean) =>
  axios.post<ModulePage & { url: string }>(
    [url, id, 'views', encodeURIComponent(name)].join('/'),
    { trusted }
  );
