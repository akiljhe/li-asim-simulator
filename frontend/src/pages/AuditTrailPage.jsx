import React, { useEffect, useState } from 'react';
import { ShieldCheck, ShieldAlert, Search } from 'lucide-react';
import api from '../api/client';

export default function AuditTrailPage() {
  const [logs, setLogs] = useState([]);
  const [meta, setMeta] = useState({ current_page: 1, last_page: 1, total: 0 });
  const [page, setPage] = useState(1);
  const [filters, setFilters] = useState({ q: '', hasil: '', dari: '', sampai: '' });
  const [loading, setLoading] = useState(true);
  const [verifying, setVerifying] = useState(false);
  const [verifyResult, setVerifyResult] = useState(null);

  const loadLogs = async (catatAkses = false) => {
    setLoading(true);
    try {
      const params = new URLSearchParams({ page: String(page), per_page: '20' });
      if (catatAkses) params.set('catat_akses', '1');
      if (filters.q) params.set('q', filters.q);
      if (filters.hasil) params.set('hasil', filters.hasil);
      if (filters.dari) params.set('dari', filters.dari);
      if (filters.sampai) params.set('sampai', filters.sampai);
      const res = await api.get(`/audit-log?${params.toString()}`);
      setLogs(res.data.data || []);
      setMeta(res.data.meta || { current_page: 1, last_page: 1, total: 0 });
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    loadLogs(page === 1);
  }, [page]);

  const handleSearch = (e) => {
    e.preventDefault();
    setPage(1);
    loadLogs(false);
  };

  const handleVerifyChain = async () => {
    setVerifying(true);
    setVerifyResult(null);
    try {
      const res = await api.post('/audit-log/verifikasi-rantai');
      setVerifyResult(res.data.data);
      loadLogs(false);
    } finally {
      setVerifying(false);
    }
  };

  return (
    <div className="space-y-5">
      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
          <h1 className="text-2xl font-bold text-slate-900">Audit Trail Append-Only (UC-10)</h1>
          <p className="text-sm text-slate-500">
            Log hanya-baca dengan hash berantai SHA-256 (FR-06.3, FR-06.4). Total {meta.total} entri.
          </p>
        </div>
        <button
          type="button"
          disabled={verifying}
          onClick={handleVerifyChain}
          className="inline-flex items-center gap-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 disabled:opacity-60 text-white px-4 py-2 text-sm font-semibold cursor-pointer"
        >
          <ShieldCheck className="w-4 h-4" />
          {verifying ? 'Memverifikasi Rantai...' : 'Verifikasi Integritas Rantai'}
        </button>
      </div>

      {verifyResult && (
        <div
          className={`rounded-xl border p-4 flex items-start gap-3 ${
            verifyResult.valid
              ? 'bg-emerald-50 border-emerald-300 text-emerald-900'
              : 'bg-rose-50 border-rose-300 text-rose-900'
          }`}
        >
          {verifyResult.valid ? (
            <ShieldCheck className="w-5 h-5 text-emerald-600 shrink-0 mt-0.5" />
          ) : (
            <ShieldAlert className="w-5 h-5 text-rose-600 shrink-0 mt-0.5" />
          )}
          <div className="text-sm">
            <div className="font-bold">
              {verifyResult.valid ? 'INTEGRITAS RANTAI VALID' : 'PERINGATAN: MANIPULASI TERDETEKSI'}
            </div>
            <div>{verifyResult.pesan}</div>
            <div className="text-xs mt-1 opacity-80">
              Terverifikasi: {verifyResult.terverifikasi} / {verifyResult.total} catatan
            </div>
          </div>
        </div>
      )}

      <form onSubmit={handleSearch} className="bg-white rounded-xl border border-slate-200 p-4 flex flex-wrap gap-3 items-center">
        <div className="relative flex-1 min-w-[180px]">
          <Search className="w-4 h-4 text-slate-400 absolute left-3 top-2.5" />
          <input
            type="text"
            value={filters.q}
            onChange={(e) => setFilters({ ...filters, q: e.target.value })}
            placeholder="Cari aksi, objek, peran, IP, atau hash..."
            className="w-full pl-9 pr-3 py-2 text-sm border border-slate-300 rounded-lg"
          />
        </div>
        <select
          value={filters.hasil}
          onChange={(e) => setFilters({ ...filters, hasil: e.target.value })}
          className="border border-slate-300 rounded-lg px-3 py-2 text-sm bg-white"
        >
          <option value="">Semua Hasil</option>
          <option value="BERHASIL">BERHASIL</option>
          <option value="GAGAL">GAGAL</option>
        </select>
        <input
          type="date"
          value={filters.dari}
          onChange={(e) => setFilters({ ...filters, dari: e.target.value })}
          className="border border-slate-300 rounded-lg px-3 py-2 text-sm"
        />
        <input
          type="date"
          value={filters.sampai}
          onChange={(e) => setFilters({ ...filters, sampai: e.target.value })}
          className="border border-slate-300 rounded-lg px-3 py-2 text-sm"
        />
        <button type="submit" className="px-4 py-2 rounded-lg bg-slate-800 text-white text-sm font-semibold cursor-pointer">
          Filter
        </button>
      </form>

      <div className="bg-white rounded-xl border border-slate-200 overflow-x-auto shadow-xs">
        <table className="min-w-full divide-y divide-slate-200 text-xs">
          <thead className="bg-slate-50 text-left font-semibold text-slate-600 uppercase">
            <tr>
              <th className="px-3 py-3">ID</th>
              <th className="px-3 py-3">Waktu</th>
              <th className="px-3 py-3">Pelaku / Peran</th>
              <th className="px-3 py-3">Aksi</th>
              <th className="px-3 py-3">Objek</th>
              <th className="px-3 py-3">Hasil</th>
              <th className="px-3 py-3">IP</th>
              <th className="px-3 py-3">Hash SHA-256</th>
            </tr>
          </thead>
          <tbody className="divide-y divide-slate-100">
            {loading ? (
              <tr>
                <td colSpan={8} className="px-4 py-8 text-center text-slate-500">
                  Memuat audit trail...
                </td>
              </tr>
            ) : (
              logs.map((log) => (
                <tr key={log.id} className="hover:bg-slate-50">
                  <td className="px-3 py-2.5 font-mono text-slate-500">#{log.id}</td>
                  <td className="px-3 py-2.5 whitespace-nowrap text-slate-600">
                    {new Date(log.waktu).toLocaleString('id-ID')}
                  </td>
                  <td className="px-3 py-2.5">
                    <div className="font-semibold text-slate-800">{log.user?.nama_pengguna || '-'}</div>
                    <div className="text-[11px] text-slate-500">{log.peran}</div>
                  </td>
                  <td className="px-3 py-2.5 font-mono font-semibold text-slate-800">{log.aksi}</td>
                  <td className="px-3 py-2.5 text-slate-600">
                    {log.objek || '-'} {log.objek_id ? `#${log.objek_id}` : ''}
                  </td>
                  <td className="px-3 py-2.5">
                    <span
                      className={`px-2 py-0.5 rounded font-bold text-[11px] ${
                        log.hasil === 'BERHASIL' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800'
                      }`}
                    >
                      {log.hasil}
                    </span>
                  </td>
                  <td className="px-3 py-2.5 font-mono text-slate-500">{log.ip}</td>
                  <td className="px-3 py-2.5 font-mono text-[11px] text-slate-500" title={log.hash}>
                    {log.hash?.slice(0, 14)}...
                  </td>
                </tr>
              ))
            )}
          </tbody>
        </table>
      </div>

      {meta.last_page > 1 && (
        <div className="flex items-center justify-between text-xs text-slate-600">
          <span>Halaman {meta.current_page} dari {meta.last_page}</span>
          <div className="space-x-2">
            <button
              type="button"
              disabled={page <= 1}
              onClick={() => setPage((p) => p - 1)}
              className="px-3 py-1.5 rounded border border-slate-300 bg-white disabled:opacity-40 cursor-pointer"
            >
              Sebelumnya
            </button>
            <button
              type="button"
              disabled={page >= meta.last_page}
              onClick={() => setPage((p) => p + 1)}
              className="px-3 py-1.5 rounded border border-slate-300 bg-white disabled:opacity-40 cursor-pointer"
            >
              Berikutnya
            </button>
          </div>
        </div>
      )}
    </div>
  );
}
