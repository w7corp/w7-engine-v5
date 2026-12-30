import axios from 'axios';

export function uploadImage(file: File) {
  const body = new FormData();
  body.append('file', file);
  return axios.post<{ path: string }>('/api/upload/image', body);
}

export function imageUrl(path?: string | null) {
  if (!path) return undefined;
  if (!path.startsWith('/storage/')) return path;
  return new URL(path, axios.defaults.baseURL || window.location.origin).href;
}
