import type { Vendor } from '@/api/dashboard';

type Notes = Record<string, string>;

export const credentials: Record<Vendor, Notes> = {
  wechat: {
    AppID: '微信公众平台的开发者 ID。',
    AppSecret: '微信公众平台的开发者密钥。',
    原始ID: '在微信公众平台的账号信息中查看，通常以 gh_ 开头。',
    IP白名单: '服务器的公网出口 IP 地址。',
  },
  douyin: {
    AppID: '填写抖音开放平台小程序的 AppID。',
    AppSecret: '填写同一小程序的应用密钥，用于调用抖音接口。',
  },
  kuaishou: {
    AppID: '填写快手开放平台中的小程序 ID。',
    AppSecret: '填写对应的小程序密钥，用于验证开发者身份。',
  },
};

const commonDomains = {
  'request 和 socket':
    'request 用于 HTTPS 请求，socket 用于 WebSocket 连接。',
  'uploadFile 和 downloadFile': '上传和下载文件时使用的合法域名。',
};

export const domains: Record<Vendor, Notes> = {
  wechat: {
    ...commonDomains,
    'udp 和 tcp': '使用 UDP 或 TCP 通信时，将对应地址填入微信小程序后台。',
    'DNS 预解析和预连接': '预解析只填写域名，预连接填写带 https:// 的地址。',
  },
  douyin: {
    ...commonDomains,
  },
  kuaishou: {
    ...commonDomains,
    udp: '使用 UDP 通信时，配置对应的合法域名。',
  },
};

export const callbacks: Record<Vendor, Notes> = {
  wechat: {
    URL: '平台自动生成。请将完整地址复制到微信后台的服务器配置中。',
    Token: '用于验证消息来源，由 32 位数字或大小写字母组成。',
    EncodingAESKey: '用于消息加解密，由 43 位数字或大小写字母组成。\n修改或重置后，请保存平台，并同步更新微信后台的对应配置。',
  },
  douyin: {
    '网址 URL': '平台自动生成。请将完整地址复制到抖音开放平台的 Webhook 配置中。',
    'Webhook AppSecret': '填写抖音开放平台 Webhook 配置中的密钥，用于验证回调消息的来源。',
  },
  kuaishou: {
    回调域名: '平台自动生成。请将完整回调地址复制到快手小程序后台的内容安全配置中，保留协议和路径。',
  },
};

export const officialCallback = {
  JS接口安全域名: '在公众号后台填写调用微信 JS 接口的网页域名，无需添加协议或路径。',
  ...callbacks.wechat,
};
