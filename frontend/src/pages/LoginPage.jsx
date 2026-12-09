import React, { useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { Lock, ShieldCheck, Scale, KeyRound } from 'lucide-react';
import api from '../api/client';
import { useAuth } from '../context/AuthContext';
import DisclaimerBanner from '../components/DisclaimerBanner';

export default function LoginPage() {
  const navigate = useNavigate();
  const { setSession } = useAuth();

  const [step, setStep] = useState('credentials'); // credentials | mfa | setup_mfa
  const [namaPengguna, setNamaPengguna] = useState('');
  const [kataSandi, setKataSandi] = useState('');
  const [tempToken, setTempToken] = useState('');
  const [kodeMfa, setKodeMfa] = useState('');
  const [qrData, setQrData] = useState(null);
  const [backupCodes, setBackupCodes] = useState([]);
  const [error, setError] = useState('');
  const [loading, setLoading] = useState(false);

  const handleLoginStep1 = async (e) => {
    e.preventDefault();
    setError('');
    setLoading(true);
    try {
      const res = await api.post('/auth/login', {
        nama_pengguna: namaPengguna,
        kata_sandi: kataSandi,
      });
      const data = res.data.data;
      setTempToken(data.temp_token);

      if (data.mfa_setup_required) {
        const setupRes = await api.post(
          '/auth/mfa/setup',
          {},
          { headers: { Authorization: `Bearer ${data.temp_token}` } }
        );
        setQrData(setupRes.data.data);
        setStep('setup_mfa');
      } else {
        setStep('mfa');
      }
    } catch (err) {
      setError(err.response?.data?.pesan || 'Gagal masuk. Periksa kembali kredensial Anda.');
    } finally {
      setLoading(false);
    }
  };

  const handleVerifyMfa = async (e) => {
    e.preventDefault();
    setError('');
    setLoading(true);
    try {
      const res = await api.post(
        '/auth/mfa/verifikasi',
        { kode: kodeMfa },
        { headers: { Authorization: `Bearer ${tempToken}` } }
      );
      setSession(res.data.data.token, res.data.data.user);
      navigate('/', { replace: true });
    } catch (err) {
      setError(err.response?.data?.pesan || 'Kode MFA tidak valid.');
    } finally {
      setLoading(false);
    }
  };

  const handleActivateMfa = async (e) => {
    e.preventDefault();
    setError('');
    setLoading(true);
    try {
      const res = await api.post(
        '/auth/mfa/aktifkan',
        { kode: kodeMfa },
        { headers: { Authorization: `Bearer ${tempToken}` } }
      );
      setBackupCodes(res.data.data.backup_codes || []);
      if (res.data.data.token) {
        setSession(res.data.data.token, res.data.data.user);
      }
      setStep('setup_done');
    } catch (err) {
      setError(err.response?.data?.pesan || 'Kode TOTP tidak cocok.');
    } finally {
      setLoading(false);
    }
  };

  return (
    <div className="min-h-screen flex flex-col bg-slate-100">
      <DisclaimerBanner />

      <div className="flex-1 flex items-center justify-center p-4">
        <div className="w-full max-w-md bg-white rounded-2xl shadow-lg border border-slate-200 overflow-hidden">
          <div className="bg-slate-900 px-6 py-6 text-white">
            <div className="flex items-center gap-3">
              <div className="w-10 h-10 rounded-xl bg-sky-600 flex items-center justify-center">
                <Scale className="w-6 h-6" />
              </div>
              <div>
                <h1 className="text-xl font-bold tracking-tight">LI-ASIM</h1>
                <p className="text-xs text-slate-300">
                  Simulator Administrasi, Persetujuan &amp; Audit Lawful Interception
                </p>
              </div>
            </div>
          </div>

          <div className="p-6">
            {error && (
              <div
                role="alert"
                className="mb-4 rounded-lg bg-rose-50 border border-rose-200 px-3.5 py-2.5 text-sm text-rose-700"
              >
                {error}
              </div>
            )}

            {step === 'credentials' && (
              <form onSubmit={handleLoginStep1} className="space-y-4">
                <div className="text-sm text-slate-600">
                  <strong>Langkah 1 dari 2:</strong> Masuk menggunakan nama pengguna dan kata sandi.
                </div>

                <div>
                  <label htmlFor="nama_pengguna" className="block text-sm font-medium text-slate-700 mb-1">
                    Nama Pengguna
                  </label>
                  <input
                    id="nama_pengguna"
                    type="text"
                    required
                    value={namaPengguna}
                    onChange={(e) => setNamaPengguna(e.target.value)}
                    placeholder="contoh: pemohon1"
                    className="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sky-500 focus:ring-2 focus:ring-sky-200 outline-none"
                  />
                </div>

                <div>
                  <label htmlFor="kata_sandi" className="block text-sm font-medium text-slate-700 mb-1">
                    Kata Sandi
                  </label>
                  <input
                    id="kata_sandi"
                    type="password"
                    required
                    value={kataSandi}
                    onChange={(e) => setKataSandi(e.target.value)}
                    placeholder="Masukkan kata sandi"
                    className="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sky-500 focus:ring-2 focus:ring-sky-200 outline-none"
                  />
                </div>

                <button
                  type="submit"
                  disabled={loading}
                  className="w-full flex items-center justify-center gap-2 rounded-lg bg-sky-600 hover:bg-sky-700 disabled:opacity-60 text-white font-semibold py-2.5 text-sm transition-colors cursor-pointer"
                >
                  <Lock className="w-4 h-4" />
                  {loading ? 'Memverifikasi...' : 'Lanjut ke Verifikasi MFA'}
                </button>

                <div className="mt-4 rounded-lg bg-slate-50 border border-slate-200 p-3 text-xs text-slate-600 space-y-1">
                  <div className="font-semibold text-slate-700">Akun Demo Sintetis (Password: Password123!)</div>
                  <div>admin, pemohon1, pemeriksa1, penyetuju_l1_a, penyetuju_l2_a, auditor1</div>
                  <div>Kode Cadangan Demo MFA: <code className="font-mono bg-white px-1 rounded border">DEMO-1001</code> s.d. <code className="font-mono bg-white px-1 rounded border">DEMO-1004</code></div>
                </div>
              </form>
            )}

            {step === 'mfa' && (
              <form onSubmit={handleVerifyMfa} className="space-y-4">
                <div className="flex items-center gap-2 text-sky-700 font-semibold text-sm">
                  <ShieldCheck className="w-5 h-5" />
                  Langkah 2 dari 2: Verifikasi MFA (UC-01)
                </div>
                <p className="text-xs text-slate-600">
                  Masukkan kode 6 digit dari aplikasi Authenticator (TOTP) atau salah satu kode cadangan Anda.
                </p>

                <div>
                  <label htmlFor="kode_mfa" className="block text-sm font-medium text-slate-700 mb-1">
                    Kode TOTP / Kode Cadangan
                  </label>
                  <input
                    id="kode_mfa"
                    type="text"
                    required
                    value={kodeMfa}
                    onChange={(e) => setKodeMfa(e.target.value)}
                    placeholder="123456 atau DEMO-1001"
                    className="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-center font-mono text-lg tracking-widest focus:border-sky-500 focus:ring-2 focus:ring-sky-200 outline-none"
                  />
                </div>

                <button
                  type="submit"
                  disabled={loading}
                  className="w-full flex items-center justify-center gap-2 rounded-lg bg-sky-600 hover:bg-sky-700 disabled:opacity-60 text-white font-semibold py-2.5 text-sm cursor-pointer"
                >
                  <KeyRound className="w-4 h-4" />
                  {loading ? 'Memverifikasi...' : 'Verifikasi & Masuk'}
                </button>

                <button
                  type="button"
                  onClick={() => {
                    setStep('credentials');
                    setKodeMfa('');
                    setError('');
                  }}
                  className="w-full text-xs text-slate-500 hover:text-slate-800 py-1 cursor-pointer"
                >
                  Kembali ke halaman login
                </button>
              </form>
            )}

            {step === 'setup_mfa' && qrData && (
              <form onSubmit={handleActivateMfa} className="space-y-4">
                <div className="text-sm font-semibold text-slate-800">
                  Aktivasi MFA Wajib (UC-01)
                </div>
                <p className="text-xs text-slate-600">
                  Pindai QR code berikut menggunakan Google Authenticator / FreeOTP, lalu masukkan kode 6 digit:
                </p>
                <div
                  className="flex justify-center p-3 bg-white border rounded-lg"
                  dangerouslySetInnerHTML={{ __html: qrData.qr_svg }}
                />
                <div className="text-xs text-slate-500 break-all bg-slate-50 p-2 rounded border font-mono">
                  Secret: {qrData.secret}
                </div>
                <input
                  type="text"
                  required
                  maxLength={6}
                  value={kodeMfa}
                  onChange={(e) => setKodeMfa(e.target.value)}
                  placeholder="Masukkan 6 digit TOTP"
                  className="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-center font-mono text-lg tracking-widest"
                />
                <button
                  type="submit"
                  disabled={loading}
                  className="w-full rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-semibold py-2.5 text-sm cursor-pointer"
                >
                  {loading ? 'Mengaktifkan...' : 'Aktifkan MFA & Masuk'}
                </button>
              </form>
            )}

            {step === 'setup_done' && (
              <div className="space-y-4">
                <div className="text-sm font-semibold text-emerald-700">
                  MFA Berhasil Diaktifkan!
                </div>
                <p className="text-xs text-slate-600">
                  Simpan kode cadangan berikut di tempat aman (hanya ditampilkan satu kali):
                </p>
                <div className="grid grid-cols-2 gap-2 bg-slate-50 p-3 rounded-lg border font-mono text-xs">
                  {backupCodes.map((c) => (
                    <div key={c} className="bg-white px-2 py-1 rounded border text-center">
                      {c}
                    </div>
                  ))}
                </div>
                <button
                  type="button"
                  onClick={() => navigate('/', { replace: true })}
                  className="w-full rounded-lg bg-sky-600 hover:bg-sky-700 text-white font-semibold py-2.5 text-sm cursor-pointer"
                >
                  Lanjut ke Dashboard
                </button>
              </div>
            )}
          </div>
        </div>
      </div>
    </div>
  );
}
