import React, { createContext, useContext, useEffect, useState } from 'react';
import api from '../api/client';

const AuthContext = createContext(null);

export function AuthProvider({ children }) {
  const [user, setUser] = useState(() => {
    try {
      const saved = sessionStorage.getItem('liasim_user');
      return saved ? JSON.parse(saved) : null;
    } catch {
      return null;
    }
  });
  const [loading, setLoading] = useState(Boolean(sessionStorage.getItem('liasim_token')));

  useEffect(() => {
    const token = sessionStorage.getItem('liasim_token');
    if (!token) {
      setLoading(false);
      return;
    }
    api
      .get('/auth/me')
      .then((res) => {
        setUser(res.data.data);
        sessionStorage.setItem('liasim_user', JSON.stringify(res.data.data));
      })
      .catch(() => {
        sessionStorage.removeItem('liasim_token');
        sessionStorage.removeItem('liasim_user');
        setUser(null);
      })
      .finally(() => setLoading(false));
  }, []);

  const setSession = (token, userData) => {
    sessionStorage.setItem('liasim_token', token);
    sessionStorage.setItem('liasim_user', JSON.stringify(userData));
    setUser(userData);
  };

  const refreshProfile = async () => {
    const res = await api.get('/auth/me');
    setUser(res.data.data);
    sessionStorage.setItem('liasim_user', JSON.stringify(res.data.data));
    return res.data.data;
  };

  const logout = async () => {
    try {
      await api.post('/auth/logout');
    } catch {
      // Abaikan jika token sudah kedaluwarsa
    } finally {
      sessionStorage.removeItem('liasim_token');
      sessionStorage.removeItem('liasim_user');
      setUser(null);
    }
  };

  const punyaHak = (permission) => {
    if (!user || !Array.isArray(user.hak_akses)) return false;
    return user.hak_akses.includes(permission);
  };

  return (
    <AuthContext.Provider value={{ user, loading, setSession, refreshProfile, logout, punyaHak }}>
      {children}
    </AuthContext.Provider>
  );
}

export function useAuth() {
  const ctx = useContext(AuthContext);
  if (!ctx) throw new Error('useAuth harus digunakan di dalam AuthProvider');
  return ctx;
}
