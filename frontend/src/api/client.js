import axios from 'axios';

const API_BASE_URL = import.meta.env.VITE_API_BASE_URL || '/api';

const api = axios.create({
  baseURL: API_BASE_URL,
  headers: {
    'Content-Type': 'application/json',
    Accept: 'application/json',
  },
  timeout: 30000,
});

api.interceptors.request.use((config) => {
  const token = localStorage.getItem('sl_auth_token');
  if (token) {
    config.headers.Authorization = `Bearer ${token}`;
  }
  return config;
});

api.interceptors.response.use(
  (response) => response,
  (error) => {
    if (error.response && error.response.status === 401) {
      // Clear stale token if server rejected JWT
      if (localStorage.getItem('sl_auth_token')) {
        localStorage.removeItem('sl_auth_token');
        localStorage.removeItem('sl_user');
        if (!window.location.pathname.startsWith('/login')) {
          window.dispatchEvent(new Event('sl-auth-expired'));
        }
      }
    }
    return Promise.reject(error);
  }
);

export default api;
