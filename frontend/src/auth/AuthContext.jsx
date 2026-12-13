import React, { createContext, useContext, useEffect, useState, useCallback } from 'react';
import axios from 'axios';
import api from '../api/client';

const AuthContext = createContext(null);

const NEON_AUTH_URL = import.meta.env.VITE_NEON_AUTH_URL || '';
const HAS_LIVE_NEON_AUTH =
  Boolean(NEON_AUTH_URL) && !NEON_AUTH_URL.includes('ep-example');

export function AuthProvider({ children }) {
  const [user, setUser] = useState(() => {
    try {
      const saved = localStorage.getItem('sl_user');
      return saved ? JSON.parse(saved) : null;
    } catch {
      return null;
    }
  });
  const [loading, setLoading] = useState(true);

  const refreshProfile = useCallback(async () => {
    const token = localStorage.getItem('sl_auth_token');
    if (!token) {
      setUser(null);
      setLoading(false);
      return null;
    }
    try {
      const res = await api.get('/auth/me');
      const profile = res.data.data;
      setUser(profile);
      localStorage.setItem('sl_user', JSON.stringify(profile));
      return profile;
    } catch {
      localStorage.removeItem('sl_auth_token');
      localStorage.removeItem('sl_user');
      setUser(null);
      return null;
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    refreshProfile();
    const onExpired = () => setUser(null);
    window.addEventListener('sl-auth-expired', onExpired);
    return () => window.removeEventListener('sl-auth-expired', onExpired);
  }, [refreshProfile]);

  const login = async (email, password, authMode = 'auto') => {
    // 1. Live Neon Auth flow (Better Auth / JWKS JWT exchange)
    if ((authMode === 'neon' || authMode === 'auto') && HAS_LIVE_NEON_AUTH) {
      await axios.post(
        `${NEON_AUTH_URL}/sign-in/email`,
        { email, password },
        { withCredentials: true }
      );
      const tokenResp = await axios.get(`${NEON_AUTH_URL}/token`, {
        withCredentials: true,
      });
      const jwt = tokenResp.data?.token;
      if (!jwt) {
        throw new Error('Neon Auth did not return a JWT token.');
      }
      localStorage.setItem('sl_auth_token', jwt);
      const profile = await refreshProfile();
      return profile;
    }

    // 2. Local / Dev JWT auth flow verified by Laravel server-side JWT middleware
    const res = await api.post('/auth/login', { email, password });
    const { token, user: loggedInUser } = res.data.data;
    localStorage.setItem('sl_auth_token', token);
    localStorage.setItem('sl_user', JSON.stringify(loggedInUser));
    setUser(loggedInUser);
    return loggedInUser;
  };

  const registerStudent = async (payload) => {
    if (HAS_LIVE_NEON_AUTH) {
      await axios.post(
        `${NEON_AUTH_URL}/sign-up/email`,
        {
          name: payload.name,
          email: payload.email,
          password: payload.password,
        },
        { withCredentials: true }
      );
      const tokenResp = await axios.get(`${NEON_AUTH_URL}/token`, {
        withCredentials: true,
      });
      const jwt = tokenResp.data?.token;
      if (jwt) {
        localStorage.setItem('sl_auth_token', jwt);
        const syncRes = await api.post('/auth/sync-profile', payload);
        const profile = syncRes.data.data;
        localStorage.setItem('sl_user', JSON.stringify(profile));
        setUser(profile);
        return profile;
      }
    }

    const res = await api.post('/auth/register', payload);
    const { token, user: registeredUser } = res.data.data;
    localStorage.setItem('sl_auth_token', token);
    localStorage.setItem('sl_user', JSON.stringify(registeredUser));
    setUser(registeredUser);
    return registeredUser;
  };

  const logout = async () => {
    try {
      if (HAS_LIVE_NEON_AUTH) {
        await axios.post(`${NEON_AUTH_URL}/sign-out`, {}, { withCredentials: true }).catch(() => {});
      }
      await api.post('/auth/logout').catch(() => {});
    } finally {
      localStorage.removeItem('sl_auth_token');
      localStorage.removeItem('sl_user');
      setUser(null);
    }
  };

  return (
    <AuthContext.Provider
      value={{
        user,
        loading,
        isAuthenticated: Boolean(user),
        hasLiveNeonAuth: HAS_LIVE_NEON_AUTH,
        login,
        registerStudent,
        logout,
        refreshProfile,
      }}
    >
      {children}
    </AuthContext.Provider>
  );
}

export function useAuth() {
  const ctx = useContext(AuthContext);
  if (!ctx) {
    throw new Error('useAuth must be used inside AuthProvider');
  }
  return ctx;
}
