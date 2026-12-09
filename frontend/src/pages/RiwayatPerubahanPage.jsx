import React, { useEffect, useState } from 'react';
import api from '../api/client';

export default function RiwayatPerubahanPage() {
  const [items, setItems] = useState([]);
  const [meta, setMeta] = useState({ current_page: 1, last_page: 1, total: 0 });
  const [page, setPage] = useState(1);
  const [tabel, setTabel] = useState('');
  const [kolom, setKolom] = useState('');
  const [loading, setLoading] = useState(true);

  const loadData = async () => {
    setLoading(true);
    try {
      const params = new URLSearchParams({ page: String(page), per_page: '20' });
      if (tabel) params.set('tabel', tabel);
      if (kolom) params.set('kolom', kolom);
      const res = await api.get(`/riwayat-perubahan?${params.toString()}`);
      setItems(res.data.data || []);
      setMeta(res.data.meta || { current_page: 1, last_page: 1, total: 0 });
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    loadData();
  }, [page, tabel]);

  const handleFilter = (e) => {
    e.preventDefault();
    setPage(1);
    loadData();
  };

  return (
    <div className="space-y-5">
      <div>
        <h1 className="text-2xl font-bold text-slate-900">Riwayat Perubahan Data (UC-11)</h1>
        <p className="text-sm text-slate-500">
          Catatan append-only nilai sebelum dan sesudah per kolom pada tabel permohonan dan pengguna (FR-08).
        </p>
      </div>

      <form onSubmit={handleFilter} className="bg-white rounded-xl border border-slate-200 p-4 flex flex-wrap gap-3 items-center">
        <select
          value={tabel}
          onChange={(e) => {
            setTabel(e.target.value);
            setPage(1);
          }}
          className="border border-slate-300 rounded-lg px-3 py-2 text-sm bg-white"
        >
          <option value="">Semua Tabel</option>
          <option value="permohonan">permohonan</option>
          <option value="users">users</option>
        </select>
        <input
          type="text"
          value={kolom}
          onChange={(e) => setKolom(e.target.value)}
          placeholder="Filter nama kolom (mis. status, urgensi)..."
          className="border border-slate-300 rounded-lg px-3 py-2 text-sm flex-1 min-w-[200px]"
        />
        <button type="submit" className="px-4 py-2 rounded-lg bg-slate-800 text-white text-sm font-semibold cursor-pointer">
          Terapkan
        </button>
      </form>

      <div className="bg-white rounded-xl border border-slate-200 overflow-x-auto shadow-xs">
        <table className="min-w-full divide-y divide-slate-200 text-xs">
          <thead className="bg-slate-50 text-left font-semibold text-slate-600 uppercase">
            <tr>
              <th className="px-4 py-3">Waktu</th>
              <th className="px-4 py-3">Tabel &amp; Record</th>
              <th className="px-4 py-3">Kolom</th>
              <th className="px-4 py-3">Nilai Lama</th>
              <th className="px-4 py-3">Nilai Baru</th>
              <th className="px-4 py-3">Pelaku</th>
            </tr>
          </thead>
          <tbody className="divide-y divide-slate-100">
            {loading ? (
              <tr>
                <td colSpan={6} className="px-4 py-8 text-center text-slate-500">
                  Memuat riwayat perubahan...
                </td>
              </tr>
            ) : items.length === 0 ? (
              <tr>
                <td colSpan={6} className="px-4 py-8 text-center text-slate-500">
                  Belum ada catatan perubahan yang cocok.
                </td>
              </tr>
            ) : (
              items.map((r) => (
                <tr key={r.id} className="hover:bg-slate-50">
                  <td className="px-4 py-2.5 whitespace-nowrap text-slate-600">
                    {new Date(r.waktu).toLocaleString('id-ID')}
                  </td>
                  <td className="px-4 py-2.5 font-mono font-semibold text-slate-800">
                    {r.tabel} #{r.record_id}
                  </td>
                  <td className="px-4 py-2.5 font-mono text-sky-700">{r.kolom}</td>
                  <td className="px-4 py-2.5 text-rose-700 bg-rose-50/50 font-mono">{r.nilai_lama ?? '-'}</td>
                  <td className="px-4 py-2.5 text-emerald-700 bg-emerald-50/50 font-mono">{r.nilai_baru ?? '-'}</td>
                  <td className="px-4 py-2.5 text-slate-700">
                    {r.pelaku ? `${r.pelaku.nama_lengkap} (${r.pelaku.role?.nama_peran || ''})` : 'SISTEM'}
                  </td>
                </tr>
              ))
            )}
          </tbody>
        </table>
      </div>
    </div>
  );
}
