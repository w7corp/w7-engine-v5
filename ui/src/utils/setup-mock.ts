import debug from './env';

export default ({ mock, setup }: { mock?: boolean; setup: () => void }) => {
  if (mock !== false && debug) setup();
};

export const successResponseWrap = (data: unknown = null) => ({
  code: 0,
  message: '请求成功',
  data,
});

export const failResponseWrap = (
  data: unknown,
  message: string,
  code = 400
) => ({
  code,
  message,
  data,
});
