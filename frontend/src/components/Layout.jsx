import React, { useState } from 'react';
import { Link, NavLink, Outlet, useNavigate } from 'react-router-dom';
import {
  LayoutDashboard,
  FileText,
  Users,
  ShieldCheck,
  History,
  BarChart3,
  UserCog,
  LogOut,
  Menu,
  X,
  Scale,
} from 'lucide-react';
import { useAuth } from '../context/AuthContext';
import DisclaimerBanner from './DisclaimerBanner';

export default function Layout() {
  const { user, logout, punyaHak } = useAuth();
  const navigate = useNavigate();
  const [sidebarOpen, setSidebarOpen] = useState(false);

  const navItems = [
    { to: '/', label: 'Dashboard', icon: LayoutDashboard, show: punyaHak('dashboard.lihat') },
    { to: '/permohonan', label: 'Permohonan Simulasi', icon: FileText, show: punyaHak('uc09.lacak_status') },
    { to: '/users', label: 'Manajemen Pengguna', icon: Users, show: punyaHak('uc02.kelola_pengguna') },
    { to: '/audit-trail', label: 'Audit Trail', icon: ShieldCheck, show: punyaHak('uc10.audit_trail') },
    { to: '/riwayat-perubahan', label: 'Riwayat Perubahan', icon: History, show: punyaHak('uc11.riwayat_perubahan') },
    { to: '/laporan', label: 'Laporan & Ekspor', icon: BarChart3, show: punyaHak('uc12.dashboard_laporan') },
    { to: '/profil', label: 'Profil & MFA', icon: UserCog, show: true },
  ].filter((item) => item.show);

  const handleLogout = async () => {
    await logout();
    navigate('/login');
  };

  return (
    <div className="min-h-screen flex flex-col bg-slate-50">
      <DisclaimerBanner />

      <div className="flex flex-1 min-h-0">
        {/* Sidebar desktop & mobile drawer */}
        <aside
          className={`fixed inset-y-0 left-0 z-40 w-64 bg-slate-900 text-slate-100 flex flex-col transform transition-transform lg:static lg:translate-x-0 ${
            sidebarOpen ? 'translate-x-0' : '-translate-x-full'
          }`}
        >
          <div className="px-5 py-4 border-b border-slate-800 flex items-center justify-between">
            <Link to="/" className="flex items-center gap-2.5">
              <div className="w-9 h-9 rounded-lg bg-sky-600 flex items-center justify-center text-white">
                <Scale className="w-5 h-5" />
              </div>
              <div>
                <div className="font-bold text-base tracking-tight leading-none">LI-ASIM</div>
                <div className="text-[11px] text-slate-400 mt-0.5">Simulator Administrasi</div>
              </div>
            </Link>
            <button
              type="button"
              className="lg:hidden text-slate-400 hover:text-white"
              onClick={() => setSidebarOpen(false)}
              aria-label="Tutup menu"
            >
              <X className="w-5 h-5" />
            </button>
          </div>

          <nav className="flex-1 px-3 py-4 space-y-1 overflow-y-auto">
            {navItems.map((item) => {
              const Icon = item.icon;
              return (
                <NavLink
                  key={item.to}
                  to={item.to}
                  end={item.to === '/'}
                  onClick={() => setSidebarOpen(false)}
                  className={({ isActive }) =>
                    `flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors ${
                      isActive
                        ? 'bg-sky-600 text-white shadow-sm'
                        : 'text-slate-300 hover:bg-slate-800 hover:text-white'
                    }`
                  }
                >
                  <Icon className="w-4 h-4 shrink-0" />
                  <span>{item.label}</span>
                </NavLink>
              );
            })}
          </nav>

          <div className="p-4 border-t border-slate-800">
            <div className="text-xs text-slate-400">Masuk sebagai</div>
            <div className="text-sm font-semibold text-white truncate">{user?.nama_lengkap}</div>
            <div className="inline-block mt-1 px-2 py-0.5 rounded bg-slate-800 text-sky-300 text-[11px] font-semibold">
              {user?.peran}
            </div>
            <button
              type="button"
              onClick={handleLogout}
              className="mt-3 w-full flex items-center justify-center gap-2 px-3 py-2 rounded-lg bg-slate-800 hover:bg-rose-600 text-slate-200 hover:text-white text-xs font-semibold transition-colors cursor-pointer"
            >
              <LogOut className="w-4 h-4" />
              Keluar
            </button>
          </div>
        </aside>

        {/* Konten utama */}
        <div className="flex-1 flex flex-col min-w-0">
          <header className="lg:hidden bg-white border-b border-slate-200 px-4 py-3 flex items-center justify-between">
            <button
              type="button"
              onClick={() => setSidebarOpen(true)}
              className="p-1.5 rounded-lg text-slate-600 hover:bg-slate-100"
              aria-label="Buka menu"
            >
              <Menu className="w-5 h-5" />
            </button>
            <span className="font-bold text-slate-800">LI-ASIM</span>
            <span className="text-xs font-semibold text-sky-700 bg-sky-50 px-2 py-1 rounded">
              {user?.peran}
            </span>
          </header>

          <main className="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto">
            <Outlet />
          </main>
        </div>
      </div>
    </div>
  );
}
