import React, { useEffect, useState } from 'react';
import { Download } from 'lucide-react';
import { ResponsiveContainer, BarChart, Bar, XAxis, YAxis, Tooltip, CartesianGrid } from 'recharts';
import api from '../api/client';
import { StatusBadge, UrgensiBadge } from '../components/StatusBadge';

export default function LaporanPage() {
  const [filters, setFilters] = useState({ dari: '', sampai: '', status: '', instansi: '', urgensi: '' });
  const [data, setData] = useState(null);
  const [loading, setLoading] = useState(true);
  const [exporting, setExporting] = useState('');

  const buildParams = () => {
    const p = new URLSearchParams();
    Object.entries(filters).forEach(([k, v]) => {
      if (v) p.set(k, v);
    });
    return p;
  };

  const loadLaporan = async () => {
    setLoading(true);
    try {
      const res = await api.get(`/laporan?${buildParams().toString()}`);
      setData(res.data.data);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    loadLaporan();
  }, []);

  const handleExport = async (format) => {
    setExporting(format);
    try {
      const p = buildParams();
      p.set('format', format);
      const res = await api.get(`/laporan/ekspor?${p.toString()}`, { responseType: 'blob' });
      const url = window.URL.createObjectURL(new Blob([res.data]));
      const a = document.createElement('a');
      a.href = url;
      a.download = `laporan_liasim.${format}`;
      a.click();
      window.URL.revokeObjectURL(url);
    } finally {
      setExporting('');
    }
  };

  const instansiChart = Object.entries(data?.ringkasan_instansi || {}).map(([instansi, jumlah]) => ({
    instansi,
    jumlah,
  }));

  return (
    <div className="space-y-6">
      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
          <h1 className="text-2xl font-bold text-slate-900">Laporan Administrasi &amp; Ekspor (UC-12)</h1>
          <p className="text-sm text-slate-500">
            Rekapitulasi permohonan simulasi berdasarkan periode, status, instansi, dan urgensi.
          </p>
        </div>
        <div className="flex gap-2">
          <button
            type="button"
            disabled={Boolean(exporting)}
            onClick={() => handleExport('csv')}
            className="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold cursor-pointer"
          >
            <Download className="w-4 h-4" />
            {exporting === 'csv' ? 'Mengekspor...' : 'Ekspor CSV'}
          </button>
          <button
            type="button"
            disabled={Boolean(exporting)}
            onClick={() => handleExport('pdf')}
            className="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold cursor-pointer"
          >
            <Download className="w-4 h-4" />
            {exporting === 'pdf' ? 'Mengekspor...' : 'Ekspor PDF'}
          </button>
        </div>
      </div>

      <form
        onSubmit={(e) => {
          e.preventDefault();
          loadLaporan();
        }}
        className="bg-white rounded-xl border border-slate-200 p-4 flex flex-wrap gap-3 items-center"
      >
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
        <input
          type="text"
          value={filters.instansi}
          onChange={(e) => setFilters({ ...filters, instansi: e.target.value })}
          placeholder="Filter instansi..."
          className="border border-slate-300 rounded-lg px-3 py-2 text-sm"
        />
        <select
          value={filters.status}
          onChange={(e) => setFilters({ ...filters, status: e.target.value })}
          className="border border-slate-300 rounded-lg px-3 py-2 text-sm bg-white"
        >
          <option value="">Semua Status</option>
          {['DRAFT', 'DIAJUKAN', 'PEMERIKSAAN_DOKUMEN', 'DIKEMBALIKAN', 'MENUNGGU_L1', 'MENUNGGU_L2', 'DISETUJUI', 'DITOLAK', 'KEDALUWARSA'].map((s) => (
            <option key={s} value={s}>{s}</option>
          ))}
        </select>
        <button type="submit" className="px-4 py-2 rounded-lg bg-slate-800 text-white text-sm font-semibold cursor-pointer">
          Terapkan Filter
        </button>
      </form>

      {!loading && data && (
        <>
          <div className="bg-white rounded-xl border border-slate-200 p-5 shadow-xs">
            <h2 className="text-sm font-semibold text-slate-800 mb-3">
              Ringkasan per Instansi (Total: {data.total} permohonan)
            </h2>
            <div className="h-56">
              <ResponsiveContainer width="100%" height="100%">
                <BarChart data={instansiChart}>
                  <CartesianGrid strokeDasharray="3 3" stroke="#e2e8f0" />
                  <XAxis dataKey="instansi" tick={{ fontSize: 11 }} />
                  <YAxis allowDecimals={false} tick={{ fontSize: 11 }} />
                  <Tooltip />
                  <Bar dataKey="jumlah" name="Jumlah" fill="#0369a1" radius={[4, 4, 0, 0]} />
                </BarChart>
              </ResponsiveContainer>
            </div>
          </div>

          <div className="bg-white rounded-xl border border-slate-200 overflow-x-auto shadow-xs">
            <table className="min-w-full divide-y divide-slate-200 text-xs">
              <thead className="bg-slate-50 text-left font-semibold text-slate-600 uppercase">
                <tr>
                  <th className="px-4 py-3">Nomor</th>
                  <th className="px-4 py-3">Pemohon</th>
                  <th className="px-4 py-3">Instansi</th>
                  <th className="px-4 py-3">Perkara</th>
                  <th className="px-4 py-3">Urgensi</th>
                  <th className="px-4 py-3">Status</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {data.items.map((p) => (
                  <tr key={p.id} className="hover:bg-slate-50">
                    <td className="px-4 py-2.5 font-mono font-bold text-slate-800">{p.nomor}</td>
                    <td className="px-4 py-2.5 text-slate-700">{p.pemohon?.nama_lengkap}</td>
                    <td className="px-4 py-2.5 text-slate-700">{p.instansi}</td>
                    <td className="px-4 py-2.5 text-slate-700">{p.jenis_perkara}</td>
                    <td className="px-4 py-2.5"><UrgensiBadge urgensi={p.urgensi} /></td>
                    <td className="px-4 py-2.5"><StatusBadge status={p.status} /></td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </>
      )}
    </div>
  );
}
