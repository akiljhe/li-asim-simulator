import React from 'react';
import { Link } from 'react-router-dom';
import DisclaimerBanner from '../components/DisclaimerBanner';

export function ForbiddenPage() {
  return (
    <div className="min-h-screen flex flex-col bg-slate-50">
      <DisclaimerBanner />
      <div className="flex-1 flex flex-col items-center justify-center p-6 text-center space-y-3">
        <div className="text-5xl font-black text-rose-600">403</div>
        <h1 className="text-xl font-bold text-slate-900">Akses Ditolak</h1>
        <p className="text-sm text-slate-600 max-w-md">
          Peran akun Anda tidak memiliki kewenangan untuk mengakses halaman atau fitur ini sesuai matriks RBAC LI-ASIM.
        </p>
        <Link to="/" className="px-4 py-2 rounded-lg bg-sky-600 text-white text-sm font-semibold">
          Kembali ke Dashboard
        </Link>
      </div>
    </div>
  );
}

export function NotFoundPage() {
  return (
    <div className="min-h-screen flex flex-col bg-slate-50">
      <DisclaimerBanner />
      <div className="flex-1 flex flex-col items-center justify-center p-6 text-center space-y-3">
        <div className="text-5xl font-black text-slate-400">404</div>
        <h1 className="text-xl font-bold text-slate-900">Halaman Tidak Ditemukan</h1>
        <p className="text-sm text-slate-600 max-w-md">
          Alamat yang Anda tuju tidak tersedia di aplikasi simulator LI-ASIM.
        </p>
        <Link to="/" className="px-4 py-2 rounded-lg bg-sky-600 text-white text-sm font-semibold">
          Kembali ke Dashboard
        </Link>
      </div>
    </div>
  );
}
