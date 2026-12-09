import React from 'react';
import { BrowserRouter, Routes, Route } from 'react-router-dom';
import { AuthProvider } from './context/AuthContext';
import ProtectedRoute from './components/ProtectedRoute';
import Layout from './components/Layout';
import LoginPage from './pages/LoginPage';
import DashboardPage from './pages/DashboardPage';
import UsersPage from './pages/UsersPage';
import PermohonanListPage from './pages/PermohonanListPage';
import PermohonanFormPage from './pages/PermohonanFormPage';
import PermohonanDetailPage from './pages/PermohonanDetailPage';
import AuditTrailPage from './pages/AuditTrailPage';
import RiwayatPerubahanPage from './pages/RiwayatPerubahanPage';
import LaporanPage from './pages/LaporanPage';
import ProfilMfaPage from './pages/ProfilMfaPage';
import { ForbiddenPage, NotFoundPage } from './pages/ErrorPages';

export default function App() {
  return (
    <AuthProvider>
      <BrowserRouter>
        <Routes>
          <Route path="/login" element={<LoginPage />} />
          <Route path="/403" element={<ForbiddenPage />} />

          <Route
            element={
              <ProtectedRoute>
                <Layout />
              </ProtectedRoute>
            }
          >
            <Route index element={<DashboardPage />} />
            <Route
              path="/users"
              element={
                <ProtectedRoute permission="uc02.kelola_pengguna">
                  <UsersPage />
                </ProtectedRoute>
              }
            />
            <Route
              path="/permohonan"
              element={
                <ProtectedRoute permission="uc09.lacak_status">
                  <PermohonanListPage />
                </ProtectedRoute>
              }
            />
            <Route
              path="/permohonan/baru"
              element={
                <ProtectedRoute permission="uc03.buat_ubah_permohonan">
                  <PermohonanFormPage />
                </ProtectedRoute>
              }
            />
            <Route
              path="/permohonan/:id/ubah"
              element={
                <ProtectedRoute permission="uc03.buat_ubah_permohonan">
                  <PermohonanFormPage />
                </ProtectedRoute>
              }
            />
            <Route
              path="/permohonan/:id"
              element={
                <ProtectedRoute permission="uc09.lacak_status">
                  <PermohonanDetailPage />
                </ProtectedRoute>
              }
            />
            <Route
              path="/audit-trail"
              element={
                <ProtectedRoute permission="uc10.audit_trail">
                  <AuditTrailPage />
                </ProtectedRoute>
              }
            />
            <Route
              path="/riwayat-perubahan"
              element={
                <ProtectedRoute permission="uc11.riwayat_perubahan">
                  <RiwayatPerubahanPage />
                </ProtectedRoute>
              }
            />
            <Route
              path="/laporan"
              element={
                <ProtectedRoute permission="uc12.dashboard_laporan">
                  <LaporanPage />
                </ProtectedRoute>
              }
            />
            <Route path="/profil" element={<ProfilMfaPage />} />
          </Route>

          <Route path="*" element={<NotFoundPage />} />
        </Routes>
      </BrowserRouter>
    </AuthProvider>
  );
}
