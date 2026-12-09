import React, { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { Plus, Search } from 'lucide-react';
import api from '../api/client';
import { useAuth } from '../context/AuthContext';
import { StatusBadge, UrgensiBadge } from '../components/StatusBadge';

const ALL_STATUSES = [
  'DRAFT',
  'DIAJUKAN',
  'PEMERIKSAAN_DOKUMEN',
  'DIKEMBALIKAN',
  'MENUNGGU_L1',
  'MENUNGGU_L2',
  'DISETUJUI',
  'DITOLAK',
  'KEDALUWARSA',
];

export default function PermohonanListPage() {
  const { punyaHak } = useAuth();
  const [items, setItems] = useState([]);
  const [meta, setMeta] = useState({ current_page: 1, last_page: 1, total: 0 });
  const [status, setStatus] = useState('');
  const [urgensi, setUrgensi] = useState('');
  const [q, setQ] = useState('');
  const [page, setPage] = useState(1);
  const [loading, setLoading] = useState(true);

  const loadItems = async () => {
    setLoading(true);
    try {
      const params = new URLSearchParams({ page: String(page), per_page: '12' });
      if (status) params.set('status', status);
      if (urgensi) params.set('urgensi', urgensi);
      if (q) params.set('q', q);
      const res = await api.get(`/permohonan?${params.toString()}`);
      setItems(res.data.data || []);
      setMeta(res.data.meta || { current_page: 1, last_page: 1, total: 0 });
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    loadItems();
  }, [page, status, urgensi]);

  const handleSearch = (e) => {
    e.preventDefault();
    setPage(1);
    loadItems();
  };

  return (
    <div className="space-y-5">
      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
          <h1 className="text-2xl font-bold text-slate-900">Daftar Permohonan Simulasi</h1>
          <p className="text-sm text-slate-500">Total {meta.total} permohonan tercatat (seluruh data sintetis).</p>
        </div>
        {punyaHak('uc03.buat_ubah_permohonan') && (
          <Link
            to="/permohonan/baru"
            className="inline-flex items-center gap-2 rounded-lg bg-sky-600 hover:bg-sky-700 text-white px-4 py-2 text-sm font-semibold"
          >
            <Plus className="w-4 h-4" />
            Buat Permohonan
          </Link>
        )}
      </div>

      {/* Filter bar */}
      <form onSubmit={handleSearch} className="bg-white rounded-xl border border-slate-200 p-4 flex flex-wrap gap-3 items-center">
        <div className="relative flex-1 min-w-[200px]">
          <Search className="w-4 h-4 text-slate-400 absolute left-3 top-2.5" />
          <input
            type="text"
            value={q}
            onChange={(e) => setQ(e.target.value)}
            placeholder="Cari nomor LI, nomor perkara, instansi, sasaran..."
            className="w-full pl-9 pr-3 py-2 text-sm border border-slate-300 rounded-lg"
          />
        </div>
        <select
          value={status}
          onChange={(e) => {
            setStatus(e.target.value);
            setPage(1);
          }}
          className="border border-slate-300 rounded-lg px-3 py-2 text-sm bg-white"
        >
          <option value="">Semua Status</option>
          {ALL_STATUSES.map((s) => (
            <option key={s} value={s}>
              {s}
            </option>
          ))}
        </select>
        <select
          value={urgensi}
          onChange={(e) => {
            setUrgensi(e.target.value);
            setPage(1);
          }}
          className="border border-slate-300 rounded-lg px-3 py-2 text-sm bg-white"
        >
          <option value="">Semua Urgensi</option>
          <option value="TINGGI">TINGGI</option>
          <option value="SEDANG">SEDANG</option>
          <option value="RENDAH">RENDAH</option>
        </select>
        <button
          type="submit"
          className="px-4 py-2 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-sm font-semibold cursor-pointer"
        >
          Cari
        </button>
      </form>

      {/* Tabel */}
      <div className="bg-white rounded-xl border border-slate-200 overflow-x-auto shadow-xs">
        <table className="min-w-full divide-y divide-slate-200 text-sm">
          <thead className="bg-slate-50 text-left text-xs font-semibold text-slate-600 uppercase">
            <tr>
              <th className="px-4 py-3">Nomor</th>
              <th className="px-4 py-3">Perkara &amp; Instansi</th>
              <th className="px-4 py-3">Pemohon</th>
              <th className="px-4 py-3">Periode</th>
              <th className="px-4 py-3">Urgensi</th>
              <th className="px-4 py-3">Status</th>
              <th className="px-4 py-3 text-right">Aksi</th>
            </tr>
          </thead>
          <tbody className="divide-y divide-slate-100">
            {loading ? (
              <tr>
                <td colSpan={7} className="px-4 py-8 text-center text-slate-500">
                  Memuat daftar permohonan...
                </td>
              </tr>
            ) : items.length === 0 ? (
              <tr>
                <td colSpan={7} className="px-4 py-8 text-center text-slate-500">
                  Tidak ada permohonan yang cocok dengan filter.
                </td>
              </tr>
            ) : (
              items.map((p) => (
                <tr key={p.id} className="hover:bg-slate-50">
                  <td className="px-4 py-3 font-mono text-xs font-bold text-slate-900 whitespace-nowrap">
                    {p.nomor}
                    <div className="text-[11px] font-normal text-slate-500">{p.dokumen_count ?? 0} berkas</div>
                  </td>
                  <td className="px-4 py-3">
                    <div className="font-medium text-slate-900">{p.jenis_perkara}</div>
                    <div className="text-xs text-slate-500">
                      {p.instansi} · <span className="font-mono">{p.nomor_perkara}</span>
                    </div>
                  </td>
                  <td className="px-4 py-3 text-xs text-slate-700">{p.pemohon?.nama_lengkap}</td>
                  <td className="px-4 py-3 text-xs text-slate-600 whitespace-nowrap">
                    {p.tgl_mulai} s.d. {p.tgl_selesai}
                  </td>
                  <td className="px-4 py-3">
                    <UrgensiBadge urgensi={p.urgensi} />
                  </td>
                  <td className="px-4 py-3">
                    <StatusBadge status={p.status} />
                  </td>
                  <td className="px-4 py-3 text-right whitespace-nowrap space-x-2">
                    <Link
                      to={`/permohonan/${p.id}`}
                      className="text-xs font-semibold text-sky-600 hover:underline"
                    >
                      Detail
                    </Link>
                    {punyaHak('uc03.buat_ubah_permohonan') &&
                      (p.status === 'DRAFT' || p.status === 'DIKEMBALIKAN') && (
                        <Link
                          to={`/permohonan/${p.id}/ubah`}
                          className="text-xs font-semibold text-amber-600 hover:underline"
                        >
                          Ubah
                        </Link>
                      )}
                  </td>
                </tr>
              ))
            )}
          </tbody>
        </table>
      </div>

      {/* Pagination */}
      {meta.last_page > 1 && (
        <div className="flex items-center justify-between text-xs text-slate-600">
          <span>
            Halaman {meta.current_page} dari {meta.last_page}
          </span>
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
