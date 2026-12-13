import React, { createContext, useContext, useEffect, useState, useCallback } from 'react';
import api, { cachedGet, invalidateApiCache } from '../api/client';
import { getNeonAuthClient, hasNeonAuthConfigured } from './neonAuthClient';

const AuthContext = createContext(null);

export function AuthProvider({ children }) {
  const [user, setUser] = useState(() => {
    try {
      const saved = localStorage.getItem('sl_user');
      return saved ? JSON.parse(saved) : null;
    } catch {
      return null;
    }
  });
  const [loading, setLoading] = useState(() => Boolean(localStorage.getItem('sl_auth_token')));

  const syncWithBackendOrSession = useCallback(async (neonSessionUser = null) => {
    const token = localStorage.getItem('sl_auth_token');
    if (token) {
      try {
        const res = await cachedGet('/auth/me', {}, 30000);
        const profile = res.data.data;
        setUser(profile);
        localStorage.setItem('sl_user', JSON.stringify(profile));
        return profile;
      } catch {
        // Fall through to Neon session if present
      }
    }

    if (neonSessionUser) {
      const fallbackUser = {
        id: neonSessionUser.id,
        name: neonSessionUser.name || neonSessionUser.email?.split('@')[0] || 'Student',
        email: neonSessionUser.email,
        emailVerified: Boolean(neonSessionUser.emailVerified),
        role: 'student',
        role_name: 'Student',
        is_active: true,
        auth_provider: 'neon_auth',
      };
      setUser(fallbackUser);
      localStorage.setItem('sl_user', JSON.stringify(fallbackUser));
      return fallbackUser;
    }

    localStorage.removeItem('sl_auth_token');
    localStorage.removeItem('sl_user');
    setUser(null);
    return null;
  }, []);

  const refreshProfile = useCallback(async () => {
    const existingToken = localStorage.getItem('sl_auth_token');
    const hasNeonHint = localStorage.getItem('sl_neon_session') === '1';

    // Avoid loading @neon/auth on anonymous public page visits
    if (!existingToken && !hasNeonHint) {
      setLoading(false);
      return null;
    }

    setLoading(true);
    try {
      if (existingToken) {
        const synced = await syncWithBackendOrSession(null);
        if (synced) return synced;
      }
      if (hasNeonAuthConfigured) {
        const authClient = await getNeonAuthClient();
        if (authClient) {
          const { data: sessionData } = await authClient.getSession();
          if (sessionData?.user) {
            try {
              const { data: tokenData } = await authClient.token();
              if (tokenData?.token) {
                localStorage.setItem('sl_auth_token', tokenData.token);
              }
            } catch {
              // Token extraction may be skipped while verification is pending
            }
            return await syncWithBackendOrSession(sessionData.user);
          }
        }
      }
      localStorage.removeItem('sl_neon_session');
      return await syncWithBackendOrSession(null);
    } finally {
      setLoading(false);
    }
  }, [syncWithBackendOrSession]);

  useEffect(() => {
    refreshProfile();
    const onExpired = () => setUser(null);
    window.addEventListener('sl-auth-expired', onExpired);
    return () => window.removeEventListener('sl-auth-expired', onExpired);
  }, [refreshProfile]);

  const login = async (email, password) => {
    if (hasNeonAuthConfigured) {
      const authClient = await getNeonAuthClient();
      if (authClient) {
        try {
          const { data, error } = await authClient.signIn.email({ email, password });
          if (!error && data?.user) {
            localStorage.setItem('sl_neon_session', '1');
            try {
              const { data: tokenData } = await authClient.token();
              const jwt = tokenData?.token || data?.token;
              if (jwt) {
                localStorage.setItem('sl_auth_token', jwt);
              }
            } catch {
              // Continue with Neon Auth session
            }
            return await syncWithBackendOrSession(data.user);
          }
          if (import.meta.env.VITE_ENABLE_DEV_AUTH === 'false') {
            throw new Error(error?.message || 'Invalid email or password.');
          }
        } catch (neonErr) {
          if (import.meta.env.VITE_ENABLE_DEV_AUTH === 'false') {
            throw neonErr;
          }
        }
        await authClient.signOut().catch(() => {});
      }
    }

    localStorage.removeItem('sl_neon_session');
    const res = await api.post('/auth/login', { email, password });
    const loginPayload = res?.data?.data;
    if (!loginPayload?.token || !loginPayload?.user) {
      throw new Error('Invalid login response from backend API.');
    }
    const { token, user: loggedInUser } = loginPayload;
    localStorage.setItem('sl_auth_token', token);
    localStorage.setItem('sl_user', JSON.stringify(loggedInUser));
    invalidateApiCache();
    setUser(loggedInUser);
    return loggedInUser;
  };

  const registerStudent = async (payload) => {
    if (hasNeonAuthConfigured) {
      const authClient = await getNeonAuthClient();
      if (authClient) {
        const { data, error } = await authClient.signUp.email({
          email: payload.email,
          password: payload.password,
          name: payload.name || payload.email.split('@')[0],
        });

        if (error) {
          throw new Error(error.message || 'Neon Auth sign-up failed.');
        }

        localStorage.setItem('sl_neon_session', '1');

        try {
          const { data: tokenData } = await authClient.token();
          const jwt = tokenData?.token || data?.token;
          if (jwt) {
            localStorage.setItem('sl_auth_token', jwt);
            if (payload.roll_number && payload.college_name) {
              const syncRes = await api.post('/auth/sync-profile', payload);
              const profile = syncRes.data.data;
              localStorage.setItem('sl_user', JSON.stringify(profile));
              setUser(profile);
              return { user: profile, emailVerificationRequired: !data?.user?.emailVerified };
            }
          }
        } catch {
          // Proceed cleanly with Neon Auth session
        }

        const { data: sessionData } = await authClient.getSession();
        const currentUser = await syncWithBackendOrSession(sessionData?.user || data?.user);
        return {
          user: currentUser,
          emailVerificationRequired: Boolean(data?.user && !data.user.emailVerified),
        };
      }
    }

    const res = await api.post('/auth/register', payload);
    const regPayload = res?.data?.data;
    if (!regPayload?.token || !regPayload?.user) {
      throw new Error('Registration endpoint returned an unexpected response.');
    }
    const { token, user: registeredUser } = regPayload;
    localStorage.setItem('sl_auth_token', token);
    localStorage.setItem('sl_user', JSON.stringify(registeredUser));
    setUser(registeredUser);
    return { user: registeredUser, emailVerificationRequired: false };
  };

  const logout = async () => {
    try {
      if (hasNeonAuthConfigured) {
        const authClient = await getNeonAuthClient();
        await authClient?.signOut().catch(() => {});
      }
      await api.post('/auth/logout').catch(() => {});
    } finally {
      localStorage.removeItem('sl_auth_token');
      localStorage.removeItem('sl_user');
      localStorage.removeItem('sl_neon_session');
      invalidateApiCache();
      setUser(null);
    }
  };

  return (
    <AuthContext.Provider
      value={{
        user,
        loading,
        isAuthenticated: Boolean(user),
        hasLiveNeonAuth: hasNeonAuthConfigured,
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
