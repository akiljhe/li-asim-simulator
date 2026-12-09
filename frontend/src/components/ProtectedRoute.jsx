import React from 'react';
import { Navigate } from 'react-router-dom';
import { useAuth } from '../context/AuthContext';

export default function ProtectedRoute({ permission, children }) {
  const { user, loading, punyaHak } = useAuth();

  if (loading) {
    return (
      <div className="min-h-screen flex items-center justify-center text-slate-600 text-sm">
        Memuat sesi LI-ASIM...
      </div>
    );
  }

  if (!user) {
    return <Navigate to="/login" replace />;
  }

  if (permission && !punyaHak(permission)) {
    return <Navigate to="/403" replace />;
  }

  return children;
}
