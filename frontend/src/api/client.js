import axios from 'axios';

const API_BASE_URL = import.meta.env.VITE_API_BASE_URL || '/api';

const api = axios.create({
  baseURL: API_BASE_URL,
  headers: {
    'Content-Type': 'application/json',
    Accept: 'application/json',
  },
  timeout: 90000,
});

api.interceptors.request.use((config) => {
  const token = localStorage.getItem('sl_auth_token');
  if (token) {
    config.headers.Authorization = `Bearer ${token}`;
  }
  return config;
});

api.interceptors.response.use(
  (response) => {
    if (
      response.config?.responseType !== 'blob' &&
      typeof response.data === 'string' &&
      response.data.trim().startsWith('<')
    ) {
      return Promise.reject(
        new Error(
          'Backend API is not connected to this deployment (received HTML instead of JSON). Configure VITE_API_BASE_URL to your Laravel API URL.'
        )
      );
    }
    return response;
  },
  (error) => {
    if (error.response && error.response.status === 401) {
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
