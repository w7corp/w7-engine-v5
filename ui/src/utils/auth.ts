const TOKEN_KEY = 'proxv2.token';

// Discard credentials persisted by the old demo login.
localStorage.removeItem('login-config');
localStorage.removeItem('token');

const getToken = () => sessionStorage.getItem(TOKEN_KEY);
const isLogin = () => !!getToken();
const setToken = (token: string) => sessionStorage.setItem(TOKEN_KEY, token);
const clearToken = () => sessionStorage.removeItem(TOKEN_KEY);

export { isLogin, getToken, setToken, clearToken };
