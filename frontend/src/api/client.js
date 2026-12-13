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

// Request deduplication & short-TTL in-memory GET cache
const inFlightGets = new Map();
const getCache = new Map();

function buildCacheKey(url, params) {
  const tokenHint = localStorage.getItem('sl_auth_token')?.slice(-12) || 'anon';
  return `${tokenHint}:${url}:${JSON.stringify(params || {})}`;
}

export function invalidateApiCache(prefix = '') {
  if (!prefix) {
    getCache.clear();
    return;
  }
  for (const key of getCache.keys()) {
    if (key.includes(prefix)) {
      getCache.delete(key);
    }
  }
}

export async function cachedGet(url, config = {}, ttlMs = 30000) {
  const cacheKey = buildCacheKey(url, config.params);
  const now = Date.now();
  const hit = getCache.get(cacheKey);
  if (hit && now - hit.ts < ttlMs) {
    return hit.response;
  }

  if (inFlightGets.has(cacheKey)) {
    return inFlightGets.get(cacheKey);
  }

  const promise = api
    .get(url, config)
    .then((resp) => {
      if (ttlMs > 0) {
        getCache.set(cacheKey, { ts: Date.now(), response: resp });
      }
      return resp;
    })
    .finally(() => {
      inFlightGets.delete(cacheKey);
    });

  inFlightGets.set(cacheKey, promise);
  return promise;
}

api.interceptors.request.use((config) => {
  const token = localStorage.getItem('sl_auth_token');
  if (token) {
    config.headers.Authorization = `Bearer ${token}`;
  }
  if (config.method && config.method.toLowerCase() !== 'get') {
    // Invalidate relevant GET caches on mutations
    invalidateApiCache();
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
        invalidateApiCache();
        if (!window.location.pathname.startsWith('/login')) {
          window.dispatchEvent(new Event('sl-auth-expired'));
        }
      }
    }
    return Promise.reject(error);
  }
);

export default api;
