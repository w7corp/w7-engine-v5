import type { PlatformConfig } from '@/api/platform';

export const keys = [
  { field: 'token', label: 'Token', length: 32 },
  { field: 'encoding_aes_key', label: 'EncodingAESKey', length: 43 },
] as const;
export type KeyName = (typeof keys)[number]['field'];

export function wechatForm(config: PlatformConfig = {}) {
  return {
    original_id: config.original_id || '',
    server_ip: config.server_ip || '',
    host: config.host || '',
    server_url: config.server_url || '',
    token: config.token || '',
    encoding_aes_key: config.encoding_aes_key || '',
    initial: { token: config.token, encoding_aes_key: config.encoding_aes_key },
  };
}
export type WechatForm = ReturnType<typeof wechatForm>;

export function wechatPayload(form: WechatForm): PlatformConfig {
  const result: PlatformConfig = {
    original_id: form.original_id.trim() || null,
  };
  keys.forEach(({ field }) => {
    if (form[field] !== form.initial[field]) result[field] = form[field];
  });
  return result;
}
