import React, { useState } from 'react';
import { ShieldCheck, KeyRound } from 'lucide-react';
import api from '../api/client';
import { useAuth } from '../context/AuthContext';

export default function ProfilMfaPage() {
  const { user, refreshProfile } = useAuth();
  const [qrData, setQrData] = useState(null);
  const [kode, setKode] = useState('');
  const [kataSandi, setKataSandi] = useState('');
  const [backupCodes, setBackupCodes] = useState([]);
  const [error, setError] = useState('');
  const [message, setMessage] = useState('');

  const handleSetup = async () => {
    setError('');
    setMessage('');
    try {
      const res = await api.post('/auth/mfa/setup');
      setQrData(res.data.data);
    } catch (err) {
      setError(err.response?.data?.pesan || 'Gagal menyiapkan MFA.');
    }
  };

  const handleActivate = async (e) => {
    e.preventDefault();
    setError('');
    try {
      const res = await api.post('/auth/mfa/aktifkan', { kode });
      setBackupCodes(res.data.data.backup_codes || []);
      setQrData(null);
      setKode('');
      setMessage('MFA berhasil diaktifkan/diperbarui. Simpan kode cadangan Anda.');
      await refreshProfile();
    } catch (err) {
      setError(err.response?.data?.pesan || 'Kode TOTP tidak valid.');
    }
  };

  const handleDisable = async (e) => {
    e.preventDefault();
    if (!window.confirm('Yakin menonaktifkan MFA? Anda tetap diwajibkan mengaktifkan MFA kembali saat login berikutnya.')) return;
    setError('');
    try {
      await api.post('/auth/mfa/nonaktifkan', { kata_sandi: kataSandi });
      setKataSandi('');
      setMessage('MFA berhasil dinonaktifkan.');
      await refreshProfile();
    } catch (err) {
      setError(err.response?.data?.pesan || 'Gagal menonaktifkan MFA.');
    }
  };

  return (
    <div className="max-w-2xl space-y-6">
      <h1 className="text-2xl font-bold text-slate-900">Profil Pengguna &amp; Pengaturan MFA</h1>

      {error && <div className="rounded-lg bg-rose-50 border border-rose-200 p-3 text-sm text-rose-700">{error}</div>}
      {message && <div className="rounded-lg bg-emerald-50 border border-emerald-200 p-3 text-sm text-emerald-700">{message}</div>}

      <div className="bg-white rounded-xl border border-slate-200 p-5 shadow-xs space-y-3 text-sm">
        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <div className="text-xs text-slate-500">Nama Lengkap</div>
            <div className="font-semibold text-slate-900">{user?.nama_lengkap}</div>
          </div>
          <div>
            <div className="text-xs text-slate-500">Nama Pengguna</div>
            <div className="font-mono font-semibold text-slate-900">@{user?.nama_pengguna}</div>
          </div>
          <div>
            <div className="text-xs text-slate-500">Email</div>
            <div className="text-slate-800">{user?.email}</div>
          </div>
          <div>
            <div className="text-xs text-slate-500">Peran RBAC</div>
            <div className="font-semibold text-sky-700">{user?.peran}</div>
          </div>
        </div>
        <div className="pt-2 border-t border-slate-100">
          <div className="text-xs text-slate-500 mb-1.5">Hak Akses Aktif (Matriks RBAC)</div>
          <div className="flex flex-wrap gap-1.5">
            {(user?.hak_akses || []).map((hak) => (
              <span key={hak} className="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-mono text-[11px]">
                {hak}
              </span>
            ))}
          </div>
        </div>
      </div>

      <div className="bg-white rounded-xl border border-slate-200 p-5 shadow-xs space-y-4">
        <div className="flex items-center justify-between">
          <div className="flex items-center gap-2">
            <ShieldCheck className="w-5 h-5 text-sky-600" />
            <h2 className="text-base font-semibold text-slate-900">Autentikasi Dua Faktor (MFA TOTP)</h2>
          </div>
          <span
            className={`px-2.5 py-0.5 rounded-full text-xs font-semibold ${
              user?.totp_enabled ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800'
            }`}
          >
            {user?.totp_enabled ? 'Aktif' : 'Belum Aktif'}
          </span>
        </div>

        <button
          type="button"
          onClick={handleSetup}
          className="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-sky-600 hover:bg-sky-700 text-white text-xs font-semibold cursor-pointer"
        >
          <KeyRound className="w-4 h-4" />
          {user?.totp_enabled ? 'Regenerasi QR & Kode Cadangan' : 'Siapkan MFA (QR Code)'}
        </button>

        {qrData && (
          <form onSubmit={handleActivate} className="space-y-3 pt-3 border-t border-slate-100">
            <div
              className="flex justify-center p-3 bg-white border rounded-lg w-fit"
              dangerouslySetInnerHTML={{ __html: qrData.qr_svg }}
            />
            <div className="text-xs font-mono text-slate-600">Secret: {qrData.secret}</div>
            <div className="flex gap-2">
              <input
                type="text"
                required
                maxLength={6}
                value={kode}
                onChange={(e) => setKode(e.target.value)}
                placeholder="Kode 6 digit TOTP"
                className="rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono"
              />
              <button type="submit" className="px-4 py-2 rounded-lg bg-emerald-600 text-white text-xs font-semibold cursor-pointer">
                Konfirmasi &amp; Aktifkan
              </button>
            </div>
          </form>
        )}

        {backupCodes.length > 0 && (
          <div className="rounded-lg bg-amber-50 border border-amber-200 p-4 space-y-2">
            <div className="text-xs font-bold text-amber-900">Kode Cadangan Baru (simpan sekarang):</div>
            <div className="grid grid-cols-2 sm:grid-cols-4 gap-2 font-mono text-xs">
              {backupCodes.map((c) => (
                <div key={c} className="bg-white px-2 py-1 rounded border text-center">{c}</div>
              ))}
            </div>
          </div>
        )}

        {user?.totp_enabled && (
          <form onSubmit={handleDisable} className="pt-4 border-t border-slate-100 space-y-2">
            <div className="text-xs font-semibold text-slate-700">Nonaktifkan MFA</div>
            <div className="flex gap-2">
              <input
                type="password"
                required
                value={kataSandi}
                onChange={(e) => setKataSandi(e.target.value)}
                placeholder="Masukkan kata sandi saat ini"
                className="rounded-lg border border-slate-300 px-3 py-2 text-xs flex-1"
              />
              <button type="submit" className="px-3.5 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold cursor-pointer">
                Nonaktifkan
              </button>
            </div>
          </form>
        )}
      </div>
    </div>
  );
}
