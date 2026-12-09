import React, { useEffect, useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import { ArrowLeft, Download, Upload, Send, CheckCircle2, XCircle, ClipboardCheck, Clock } from 'lucide-react';
import api from '../api/client';
import { useAuth } from '../context/AuthContext';
import { StatusBadge, UrgensiBadge } from '../components/StatusBadge';

export default function PermohonanDetailPage() {
  const { id } = useParams();
  const { user, punyaHak } = useAuth();

  const [p, setP] = useState(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [message, setMessage] = useState('');

  // Upload state
  const [file, setFile] = useState(null);
  // Checklist state
  const [checklistDraft, setChecklistDraft] = useState([]);
  const [catatanPemeriksaan, setCatatanPemeriksaan] = useState('');
  // Persetujuan state
  const [alasanKeputusan, setAlasanKeputusan] = useState('');
  const [submitting, setSubmitting] = useState(false);

  const loadDetail = async () => {
    setLoading(true);
    setError('');
    try {
      const res = await api.get(`/permohonan/${id}`);
      const data = res.data.data;
      setP(data);
      setChecklistDraft(
        (data.checklist_items || []).map((c) => ({
          id: c.id,
          nama_item: c.nama_item,
          lengkap: c.lengkap,
          catatan: c.catatan || '',
        }))
      );
    } catch (err) {
      setError(err.response?.data?.pesan || 'Gagal memuat detail permohonan.');
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    loadDetail();
  }, [id]);

  const handleDownload = async (dok) => {
    try {
      const res = await api.get(`/dokumen/${dok.id}/unduh`, { responseType: 'blob' });
      const url = window.URL.createObjectURL(new Blob([res.data]));
      const a = document.createElement('a');
      a.href = url;
      a.download = dok.nama_berkas;
      a.click();
      window.URL.revokeObjectURL(url);
    } catch (err) {
      setError(err.response?.data?.pesan || 'Gagal mengunduh dokumen.');
    }
  };

  const handleUpload = async (e) => {
    e.preventDefault();
    if (!file) return;
    setError('');
    setMessage('');
    setSubmitting(true);
    try {
      const fd = new FormData();
      fd.append('berkas', file);
      await api.post(`/permohonan/${id}/dokumen`, fd, {
        headers: { 'Content-Type': 'multipart/form-data' },
      });
      setFile(null);
      setMessage('Dokumen pendukung berhasil diunggah.');
      await loadDetail();
    } catch (err) {
      setError(err.response?.data?.pesan || 'Gagal mengunggah dokumen.');
    } finally {
      setSubmitting(false);
    }
  };

  const handleAjukan = async () => {
    const label = p.status === 'DIKEMBALIKAN' ? 'mengajukan ulang' : 'mengajukan';
    if (!window.confirm(`Konfirmasi: apakah Anda yakin ingin ${label} permohonan ${p.nomor}?`)) return;
    setError('');
    setMessage('');
    setSubmitting(true);
    try {
      const endpoint = p.status === 'DIKEMBALIKAN' ? `/permohonan/${id}/ajukan-ulang` : `/permohonan/${id}/ajukan`;
      const res = await api.post(endpoint, {});
      setMessage(res.data.pesan);
      await loadDetail();
    } catch (err) {
      setError(err.response?.data?.pesan || 'Gagal mengajukan permohonan.');
    } finally {
      setSubmitting(false);
    }
  };

  const handleMulaiPemeriksaan = async () => {
    setError('');
    setMessage('');
    setSubmitting(true);
    try {
      const res = await api.post(`/permohonan/${id}/pemeriksaan/mulai`);
      setMessage(res.data.pesan);
      await loadDetail();
    } catch (err) {
      setError(err.response?.data?.pesan || 'Gagal memulai pemeriksaan.');
    } finally {
      setSubmitting(false);
    }
  };

  const handleSimpanChecklist = async () => {
    setError('');
    setMessage('');
    setSubmitting(true);
    try {
      const res = await api.put(`/permohonan/${id}/checklist`, {
        items: checklistDraft.map(({ id: itemId, lengkap, catatan }) => ({ id: itemId, lengkap, catatan })),
      });
      setMessage(res.data.pesan);
      await loadDetail();
    } catch (err) {
      setError(err.response?.data?.pesan || 'Gagal menyimpan checklist.');
    } finally {
      setSubmitting(false);
    }
  };

  const handleSelesaiPemeriksaan = async (keputusan) => {
    const label = keputusan === 'LENGKAP' ? 'meneruskan ke Penyetuju Level 1' : 'mengembalikan ke Pemohon';
    if (!window.confirm(`Konfirmasi: apakah Anda yakin ingin ${label}?`)) return;
    setError('');
    setMessage('');
    setSubmitting(true);
    try {
      // Simpan checklist terbaru terlebih dahulu
      await api.put(`/permohonan/${id}/checklist`, {
        items: checklistDraft.map(({ id: itemId, lengkap, catatan }) => ({ id: itemId, lengkap, catatan })),
      });
      const endpoint =
        keputusan === 'LENGKAP'
          ? `/permohonan/${id}/pemeriksaan/lengkap`
          : `/permohonan/${id}/pemeriksaan/kembalikan`;
      const res = await api.post(endpoint, { catatan: catatanPemeriksaan });
      setMessage(res.data.pesan);
      setCatatanPemeriksaan('');
      await loadDetail();
    } catch (err) {
      setError(err.response?.data?.pesan || 'Gagal menyelesaikan pemeriksaan.');
    } finally {
      setSubmitting(false);
    }
  };

  const handlePutuskan = async (level, keputusan) => {
    if (!alasanKeputusan.trim()) {
      setError('Alasan keputusan wajib diisi (BR-04).');
      return;
    }
    if (!window.confirm(`Konfirmasi Keputusan Level ${level}: ${keputusan} permohonan ${p.nomor}? Keputusan tidak dapat diubah.`)) {
      return;
    }
    setError('');
    setMessage('');
    setSubmitting(true);
    try {
      const res = await api.post(`/permohonan/${id}/persetujuan-l${level}`, {
        keputusan,
        alasan: alasanKeputusan,
      });
      setMessage(res.data.pesan);
      setAlasanKeputusan('');
      await loadDetail();
    } catch (err) {
      setError(err.response?.data?.pesan || 'Keputusan ditolak oleh server.');
    } finally {
      setSubmitting(false);
    }
  };

  if (loading) return <div className="text-sm text-slate-500">Memuat detail permohonan...</div>;
  if (!p) return <div className="rounded-lg bg-rose-50 border border-rose-200 p-4 text-sm text-rose-700">{error || 'Permohonan tidak ditemukan.'}</div>;

  const isOwner = Number(p.pemohon_id) === Number(user?.id);
  const canEditOwner = isOwner && punyaHak('uc03.buat_ubah_permohonan') && (p.status === 'DRAFT' || p.status === 'DIKEMBALIKAN');

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <div className="flex items-center gap-3">
          <Link to="/permohonan" className="p-2 rounded-lg border border-slate-200 bg-white hover:bg-slate-50">
            <ArrowLeft className="w-4 h-4 text-slate-600" />
          </Link>
          <div>
            <div className="flex items-center gap-2.5 flex-wrap">
              <h1 className="text-2xl font-bold font-mono text-slate-900">{p.nomor}</h1>
              <StatusBadge status={p.status} />
              <UrgensiBadge urgensi={p.urgensi} />
            </div>
            <p className="text-xs text-slate-500 mt-0.5">
              Diajukan oleh {p.pemohon?.nama_lengkap} · {p.instansi}
            </p>
          </div>
        </div>

        <div className="flex items-center gap-2">
          {canEditOwner && (
            <>
              <Link
                to={`/permohonan/${p.id}/ubah`}
                className="px-3.5 py-2 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50"
              >
                Ubah Data
              </Link>
              <button
                type="button"
                disabled={submitting}
                onClick={handleAjukan}
                className="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-sky-600 hover:bg-sky-700 text-white text-xs font-semibold cursor-pointer"
              >
                <Send className="w-3.5 h-3.5" />
                {p.status === 'DIKEMBALIKAN' ? 'Ajukan Ulang' : 'Ajukan Permohonan'}
              </button>
            </>
          )}
          {punyaHak('uc06.periksa_dokumen') && p.status === 'DIAJUKAN' && (
            <button
              type="button"
              disabled={submitting}
              onClick={handleMulaiPemeriksaan}
              className="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold cursor-pointer"
            >
              <ClipboardCheck className="w-4 h-4" />
              Mulai Pemeriksaan Dokumen
            </button>
          )}
        </div>
      </div>

      {error && <div role="alert" className="rounded-lg bg-rose-50 border border-rose-200 p-3.5 text-sm text-rose-700">{error}</div>}
      {message && <div className="rounded-lg bg-emerald-50 border border-emerald-200 p-3.5 text-sm text-emerald-700">{message}</div>}

      <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {/* Kolom utama */}
        <div className="lg:col-span-2 space-y-6">
          {/* Informasi Permohonan */}
          <div className="bg-white rounded-xl border border-slate-200 p-5 shadow-xs space-y-4">
            <h2 className="text-sm font-semibold text-slate-800 border-b border-slate-100 pb-2">
              Informasi Permohonan Simulasi
            </h2>
            <dl className="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
              <div>
                <dt className="text-xs text-slate-500">Instansi</dt>
                <dd className="font-medium text-slate-900">{p.instansi}</dd>
              </div>
              <div>
                <dt className="text-xs text-slate-500">Jenis Perkara</dt>
                <dd className="font-medium text-slate-900">{p.jenis_perkara}</dd>
              </div>
              <div>
                <dt className="text-xs text-slate-500">Nomor Perkara (Fiktif)</dt>
                <dd className="font-mono font-medium text-slate-900">{p.nomor_perkara}</dd>
              </div>
              <div>
                <dt className="text-xs text-slate-500">Pengenal Sasaran (Sintetis)</dt>
                <dd className="font-mono font-medium text-slate-900">{p.pengenal_sasaran}</dd>
              </div>
              <div>
                <dt className="text-xs text-slate-500">Periode Simulasi</dt>
                <dd className="font-medium text-slate-900">
                  {p.tgl_mulai} s.d. {p.tgl_selesai}
                </dd>
              </div>
              {p.dirujuk_dari && (
                <div>
                  <dt className="text-xs text-slate-500">Merujuk Permohonan Sebelumnya</dt>
                  <dd className="font-mono font-semibold text-sky-700">
                    <Link to={`/permohonan/${p.dirujuk_dari.id}`} className="hover:underline">
                      {p.dirujuk_dari.nomor}
                    </Link>
                  </dd>
                </div>
              )}
            </dl>
            <div>
              <div className="text-xs text-slate-500 mb-1">Alasan &amp; Uraian</div>
              <p className="text-sm text-slate-800 bg-slate-50 rounded-lg p-3 border border-slate-100 whitespace-pre-line">
                {p.alasan}
              </p>
            </div>
          </div>

          {/* Dokumen Pendukung */}
          <div className="bg-white rounded-xl border border-slate-200 p-5 shadow-xs space-y-4">
            <h2 className="text-sm font-semibold text-slate-800">Dokumen Pendukung ({p.dokumen?.length || 0})</h2>
            {canEditOwner && (
              <form onSubmit={handleUpload} className="flex flex-wrap items-center gap-3 bg-slate-50 p-3 rounded-lg border border-slate-200">
                <input
                  type="file"
                  accept=".pdf,.jpg,.jpeg,.png"
                  onChange={(e) => setFile(e.target.files?.[0] || null)}
                  className="text-xs text-slate-600"
                />
                <button
                  type="submit"
                  disabled={!file || submitting}
                  className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-800 text-white text-xs font-semibold disabled:opacity-50 cursor-pointer"
                >
                  <Upload className="w-3.5 h-3.5" />
                  Unggah (PDF/JPG/PNG, maks 5 MB)
                </button>
              </form>
            )}
            {p.dokumen?.length ? (
              <ul className="divide-y divide-slate-100 text-sm">
                {p.dokumen.map((d) => (
                  <li key={d.id} className="py-2.5 flex items-center justify-between gap-2">
                    <div>
                      <div className="font-medium text-slate-800">{d.nama_berkas}</div>
                      <div className="text-xs text-slate-500">
                        {d.tipe.toUpperCase()} · {(d.ukuran / 1024).toFixed(1)} KB · diunggah oleh {d.pengunggah?.nama_lengkap}
                      </div>
                    </div>
                    <button
                      type="button"
                      onClick={() => handleDownload(d)}
                      className="inline-flex items-center gap-1 text-xs font-semibold text-sky-600 hover:underline cursor-pointer"
                    >
                      <Download className="w-3.5 h-3.5" />
                      Unduh
                    </button>
                  </li>
                ))}
              </ul>
            ) : (
              <div className="text-xs text-slate-500">Belum ada dokumen pendukung yang diunggah.</div>
            )}
          </div>

          {/* Checklist Pemeriksaan (UC-06) */}
          {checklistDraft.length > 0 && (
            <div className="bg-white rounded-xl border border-slate-200 p-5 shadow-xs space-y-4">
              <h2 className="text-sm font-semibold text-slate-800">Checklist Kelengkapan Dokumen (UC-06)</h2>
              <div className="space-y-3">
                {checklistDraft.map((item, idx) => {
                  const editable = punyaHak('uc06.periksa_dokumen') && p.status === 'PEMERIKSAAN_DOKUMEN';
                  return (
                    <div key={item.id} className="rounded-lg border border-slate-200 p-3 space-y-2">
                      <div className="flex flex-wrap items-center justify-between gap-2">
                        <span className="text-sm font-medium text-slate-800">{item.nama_item}</span>
                        {editable ? (
                          <div className="flex items-center gap-2 text-xs">
                            <label className="inline-flex items-center gap-1 cursor-pointer">
                              <input
                                type="radio"
                                name={`chk_${item.id}`}
                                checked={item.lengkap === true}
                                onChange={() => {
                                  const next = [...checklistDraft];
                                  next[idx] = { ...next[idx], lengkap: true };
                                  setChecklistDraft(next);
                                }}
                              />
                              <span className="text-emerald-700 font-semibold">Lengkap</span>
                            </label>
                            <label className="inline-flex items-center gap-1 cursor-pointer">
                              <input
                                type="radio"
                                name={`chk_${item.id}`}
                                checked={item.lengkap === false}
                                onChange={() => {
                                  const next = [...checklistDraft];
                                  next[idx] = { ...next[idx], lengkap: false };
                                  setChecklistDraft(next);
                                }}
                              />
                              <span className="text-rose-700 font-semibold">Tidak Lengkap</span>
                            </label>
                          </div>
                        ) : (
                          <span className="text-xs font-semibold">
                            {item.lengkap === true && <span className="text-emerald-700">Lengkap</span>}
                            {item.lengkap === false && <span className="text-rose-700">Tidak Lengkap</span>}
                            {item.lengkap === null && <span className="text-slate-400">Belum diperiksa</span>}
                          </span>
                        )}
                      </div>
                      {editable ? (
                        <input
                          type="text"
                          value={item.catatan}
                          onChange={(e) => {
                            const next = [...checklistDraft];
                            next[idx] = { ...next[idx], catatan: e.target.value };
                            setChecklistDraft(next);
                          }}
                          placeholder="Catatan item (opsional)"
                          className="w-full rounded border border-slate-200 px-2.5 py-1.5 text-xs"
                        />
                      ) : (
                        item.catatan && <div className="text-xs text-slate-600">Catatan: {item.catatan}</div>
                      )}
                    </div>
                  );
                })}
              </div>

              {punyaHak('uc06.periksa_dokumen') && p.status === 'PEMERIKSAAN_DOKUMEN' && (
                <div className="pt-3 border-t border-slate-100 space-y-3">
                  <div>
                    <label className="block text-xs font-semibold text-slate-700 mb-1">
                      Catatan Pemeriksaan (wajib diisi jika mengembalikan ke Pemohon)
                    </label>
                    <textarea
                      rows={2}
                      value={catatanPemeriksaan}
                      onChange={(e) => setCatatanPemeriksaan(e.target.value)}
                      placeholder="Tuliskan ringkasan hasil pemeriksaan atau kekurangan dokumen..."
                      className="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs"
                    />
                  </div>
                  <div className="flex flex-wrap gap-2 justify-end">
                    <button
                      type="button"
                      disabled={submitting}
                      onClick={handleSimpanChecklist}
                      className="px-3.5 py-2 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700 cursor-pointer"
                    >
                      Simpan Draft Checklist
                    </button>
                    <button
                      type="button"
                      disabled={submitting}
                      onClick={() => handleSelesaiPemeriksaan('DIKEMBALIKAN')}
                      className="px-3.5 py-2 rounded-lg bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold cursor-pointer"
                    >
                      Kembalikan ke Pemohon
                    </button>
                    <button
                      type="button"
                      disabled={submitting}
                      onClick={() => handleSelesaiPemeriksaan('LENGKAP')}
                      className="px-3.5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold cursor-pointer"
                    >
                      Nyatakan Lengkap (Lanjut L1)
                    </button>
                  </div>
                </div>
              )}
            </div>
          )}

          {/* Panel Persetujuan Level 1 (UC-07) & Level 2 (UC-08) */}
          {((punyaHak('uc07.persetujuan_l1') && p.status === 'MENUNGGU_L1') ||
            (punyaHak('uc08.persetujuan_l2') && p.status === 'MENUNGGU_L2')) && (
            <div className="bg-white rounded-xl border-2 border-sky-200 p-5 shadow-xs space-y-4">
              <h2 className="text-sm font-bold text-slate-900">
                Keputusan Persetujuan {p.status === 'MENUNGGU_L1' ? 'Level 1 (UC-07)' : 'Level 2 (UC-08)'}
              </h2>
              <p className="text-xs text-slate-600">
                Alasan keputusan wajib diisi (BR-04). Keputusan bersifat permanen (append-only) dan diperiksa terhadap aturan Separation of Duties (BR-01, BR-02).
              </p>
              <textarea
                rows={3}
                required
                value={alasanKeputusan}
                onChange={(e) => setAlasanKeputusan(e.target.value)}
                placeholder="Tuliskan pertimbangan dan alasan keputusan secara jelas..."
                className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
              />
              <div className="flex gap-2 justify-end">
                <button
                  type="button"
                  disabled={submitting}
                  onClick={() => handlePutuskan(p.status === 'MENUNGGU_L1' ? 1 : 2, 'TOLAK')}
                  className="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold cursor-pointer"
                >
                  <XCircle className="w-4 h-4" />
                  Tolak Permohonan
                </button>
                <button
                  type="button"
                  disabled={submitting}
                  onClick={() => handlePutuskan(p.status === 'MENUNGGU_L1' ? 1 : 2, 'SETUJU')}
                  className="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold cursor-pointer"
                >
                  <CheckCircle2 className="w-4 h-4" />
                  Setujui Permohonan
                </button>
              </div>
            </div>
          )}

          {/* Riwayat Persetujuan Tercatat */}
          {p.persetujuan?.length > 0 && (
            <div className="bg-white rounded-xl border border-slate-200 p-5 shadow-xs space-y-3">
              <h2 className="text-sm font-semibold text-slate-800">Keputusan Persetujuan Tercatat (Append-Only)</h2>
              {p.persetujuan.map((per) => (
                <div key={per.id} className="rounded-lg border border-slate-200 p-3 bg-slate-50 text-xs space-y-1">
                  <div className="flex items-center justify-between">
                    <span className="font-bold text-slate-800">
                      Level {per.level} — {per.penyetuju?.nama_lengkap}
                    </span>
                    <span
                      className={`px-2 py-0.5 rounded font-bold ${
                        per.keputusan === 'SETUJU' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800'
                      }`}
                    >
                      {per.keputusan}
                    </span>
                  </div>
                  <div className="text-slate-700">{per.alasan}</div>
                  <div className="text-[11px] text-slate-400">{new Date(per.waktu).toLocaleString('id-ID')}</div>
                </div>
              ))}
            </div>
          )}
        </div>

        {/* Kolom kanan: Linimasa Status (UC-09) */}
        <div className="bg-white rounded-xl border border-slate-200 p-5 shadow-xs h-fit space-y-4">
          <div className="flex items-center gap-2">
            <Clock className="w-4 h-4 text-sky-600" />
            <h2 className="text-sm font-semibold text-slate-800">Linimasa Status (UC-09)</h2>
          </div>

          {p.riwayat_status?.length ? (
            <ol className="relative border-l-2 border-slate-200 ml-2 space-y-5">
              {p.riwayat_status.map((r) => (
                <li key={r.id} className="ml-4">
                  <span className="absolute -left-[9px] w-4 h-4 rounded-full bg-sky-600 border-2 border-white" />
                  <div className="flex items-center gap-1.5 flex-wrap">
                    <StatusBadge status={r.status_baru} />
                  </div>
                  <div className="text-xs text-slate-600 mt-1">
                    {r.pelaku ? `${r.pelaku.nama_lengkap} (${r.pelaku.role?.nama_peran || ''})` : 'SISTEM OTOMATIS'}
                  </div>
                  {r.alasan && <div className="text-xs text-slate-700 mt-0.5 bg-slate-50 p-2 rounded border border-slate-100">{r.alasan}</div>}
                  <div className="text-[11px] text-slate-400 mt-1">
                    {new Date(r.waktu).toLocaleString('id-ID')}
                  </div>
                </li>
              ))}
            </ol>
          ) : (
            <div className="text-xs text-slate-500">Permohonan masih berada pada status awal DRAFT.</div>
          )}
        </div>
      </div>
    </div>
  );
}
