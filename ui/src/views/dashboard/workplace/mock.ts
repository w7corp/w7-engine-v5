import Mock from 'mockjs';
import setupMock, { successResponseWrap } from '@/utils/setup-mock';
import sampleDashboard from './sample';

setupMock({
  setup() {
    Mock.mock(/\/api\/dashboard$/, 'get', () =>
      successResponseWrap(sampleDashboard)
    );
  },
});
