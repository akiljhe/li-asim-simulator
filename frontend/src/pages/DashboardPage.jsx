import React, { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import {
  ResponsiveContainer,
  BarChart,
  Bar,
  XAxis,
  YAxis,
  Tooltip,
  LineChart,
  Line,
  CartesianGrid,
} from 'recharts';
import { FileText, Clock, CheckCircle2, XCircle, Users } from 'lucide-react';
import api from '../api/client';
import { useAuth } from '../context/AuthContext';
import { StatusBadge, UrgensiBadge } from '../components/StatusBadge';

export default function DashboardPage() {
  const { user, punyaHak } = useAuth();
  const [data, setData] = useState(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');

  useEffect(() => {
    api
      .get('/dashboard')
      .then((res) => setData(res.data.data))
      .catch((err) => setError(err.response?.data?.pesan || 'Gagal memuat dashboard.'))
      .finally(() => setLoading(false));
  }, []);

  if (loading) return <div className="text-sm text-slate-500">Memuat dashboard...</div>;
  if (error) return <div className="rounded-lg bg-rose-50 border border-rose-200 p-4 text-sm text-rose-700">{error}</div>;

  const statusData = Object.entries(data.jumlah_per_status || {}).map(([status, jumlah]) => ({
    status: status.replace('_', ' '),
    jumlah,
  }));

  const menungguCount =
    (data.jumlah_per_status?.DIAJUKAN || 0) +
    (data.jumlah_per_status?.PEMERIKSAAN_DOKUMEN || 0) +
    (data.jumlah_per_status?.MENUNGGU_L1 || 0) +
    (data.jumlah_per_status?.MENUNGGU_L2 || 0);

  return (
    <div className="space-y-6">
      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div>
          <h1 className="text-2xl font-bold text-slate-900">Dashboard {user?.peran}</h1>
          <p className="text-sm text-slate-500">
            Ringkasan permohonan simulasi, antrean kerja, dan aktivitas terkini.
          </p>
        </div>
        {punyaHak('uc03.buat_ubah_permohonan') && (
          <Link
            to="/permohonan/baru"
            className="inline-flex items-center justify-center rounded-lg bg-sky-600 hover:bg-sky-700 text-white px-4 py-2 text-sm font-semibold shadow-sm"
          >
            + Buat Permohonan Simulasi
          </Link>
        )}
      </div>

      {/* Kartu statistik */}
      <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <StatCard label="Total Permohonan" value={data.total_permohonan} icon={FileText} color="sky" />
        <StatCard label="Dalam Proses" value={menungguCount} icon={Clock} color="amber" />
        <StatCard label="Disetujui" value={data.jumlah_per_status?.DISETUJUI || 0} icon={CheckCircle2} color="emerald" />
        {data.total_pengguna_aktif !== null ? (
          <StatCard label="Pengguna Aktif" value={data.total_pengguna_aktif} icon={Users} color="indigo" />
        ) : (
          <StatCard
            label="Ditolak / Kedaluwarsa"
            value={(data.jumlah_per_status?.DITOLAK || 0) + (data.jumlah_per_status?.KEDALUWARSA || 0)}
            icon={XCircle}
            color="rose"
          />
        )}
      </div>

      {/* Grafik */}
      <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div className="bg-white rounded-xl border border-slate-200 p-5 shadow-xs">
          <h2 className="text-sm font-semibold text-slate-800 mb-4">Distribusi Permohonan per Status</h2>
          <div className="h-64">
            <ResponsiveContainer width="100%" height="100%">
              <BarChart data={statusData} margin={{ top: 5, right: 12, left: -16, bottom: 40 }}>
                <CartesianGrid strokeDasharray="3 3" stroke="#e2e8f0" />
                <XAxis dataKey="status" angle={-30} textAnchor="end" interval={0} tick={{ fontSize: 10 }} />
                <YAxis allowDecimals={false} tick={{ fontSize: 11 }} />
                <Tooltip />
                <Bar dataKey="jumlah" name="Jumlah" fill="#0284c7" radius={[4, 4, 0, 0]} />
              </BarChart>
            </ResponsiveContainer>
          </div>
        </div>

        <div className="bg-white rounded-xl border border-slate-200 p-5 shadow-xs">
          <h2 className="text-sm font-semibold text-slate-800 mb-4">Tren Permohonan (30 Hari Terakhir)</h2>
          <div className="h-64">
            <ResponsiveContainer width="100%" height="100%">
              <LineChart data={data.tren_30_hari || []} margin={{ top: 5, right: 12, left: -16, bottom: 5 }}>
                <CartesianGrid strokeDasharray="3 3" stroke="#e2e8f0" />
                <XAxis dataKey="tanggal" tick={{ fontSize: 10 }} />
                <YAxis allowDecimals={false} tick={{ fontSize: 11 }} />
                <Tooltip />
                <Line type="monotone" dataKey="jumlah" name="Permohonan" stroke="#0f766e" strokeWidth={2} dot={{ r: 3 }} />
              </LineChart>
            </ResponsiveContainer>
          </div>
        </div>
      </div>

      {/* Antrean kerja & Aktivitas terbaru */}
      <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div className="bg-white rounded-xl border border-slate-200 p-5 shadow-xs">
          <div className="flex items-center justify-between mb-3">
            <h2 className="text-sm font-semibold text-slate-800">Antrean Kerja Peran</h2>
            {punyaHak('uc09.lacak_status') && (
              <Link to="/permohonan" className="text-xs font-semibold text-sky-600 hover:underline">
                Lihat semua
              </Link>
            )}
          </div>
          {data.antrean_kerja?.length ? (
            <div className="divide-y divide-slate-100">
              {data.antrean_kerja.map((item) => (
                <div key={item.id} className="py-2.5 flex items-center justify-between gap-3">
                  <div className="min-w-0">
                    <div className="flex items-center gap-2">
                      {punyaHak('uc09.lacak_status') ? (
                        <Link to={`/permohonan/${item.id}`} className="font-mono text-xs font-bold text-sky-700 hover:underline">
                          {item.nomor}
                        </Link>
                      ) : (
                        <span className="font-mono text-xs font-bold text-slate-700">{item.nomor}</span>
                      )}
                      <UrgensiBadge urgensi={item.urgensi} />
                    </div>
                    <div className="text-xs text-slate-600 truncate mt-0.5">
                      {item.jenis_perkara} — {item.instansi}
                    </div>
                  </div>
                  <StatusBadge status={item.status} />
                </div>
              ))}
            </div>
          ) : (
            <div className="text-xs text-slate-500 py-6 text-center">Tidak ada antrean tertunda saat ini.</div>
          )}
        </div>

        <div className="bg-white rounded-xl border border-slate-200 p-5 shadow-xs">
          <h2 className="text-sm font-semibold text-slate-800 mb-3">Aktivitas Terbaru</h2>
          <div className="divide-y divide-slate-100">
            {(data.aktivitas_terbaru || []).map((log) => (
              <div key={log.id} className="py-2 flex items-center justify-between gap-2 text-xs">
                <div className="min-w-0">
                  <span className="font-semibold text-slate-800">{log.aksi}</span>
                  <span className="text-slate-500"> · {log.user?.nama_pengguna || log.peran}</span>
                </div>
                <span
                  className={`px-2 py-0.5 rounded font-semibold text-[11px] ${
                    log.hasil === 'BERHASIL' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700'
                  }`}
                >
                  {log.hasil}
                </span>
              </div>
            ))}
          </div>
        </div>
      </div>
    </div>
  );
}

function StatCard({ label, value, icon: Icon, color }) {
  const colors = {
    sky: 'bg-sky-50 text-sky-600',
    amber: 'bg-amber-50 text-amber-600',
    emerald: 'bg-emerald-50 text-emerald-600',
    rose: 'bg-rose-50 text-rose-600',
    indigo: 'bg-indigo-50 text-indigo-600',
  };
  return (
    <div className="bg-white rounded-xl border border-slate-200 p-4 shadow-xs flex items-center justify-between">
      <div>
        <div className="text-xs font-medium text-slate-500">{label}</div>
        <div className="text-2xl font-bold text-slate-900 mt-1">{value}</div>
      </div>
      <div className={`w-10 h-10 rounded-lg flex items-center justify-center ${colors[color]}`}>
        <Icon className="w-5 h-5" />
      </div>
    </div>
  );
}
