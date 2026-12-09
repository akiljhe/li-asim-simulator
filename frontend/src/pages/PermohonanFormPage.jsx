import React, { useEffect, useState } from 'react';
import { useNavigate, useParams, Link } from 'react-router-dom';
import { Upload, ArrowLeft, Save } from 'lucide-react';
import api from '../api/client';

export default function PermohonanFormPage() {
  const { id } = useParams();
  const isEdit = Boolean(id);
  const navigate = useNavigate();

  const [form, setForm] = useState({
    instansi: '',
    jenis_perkara: '',
    nomor_perkara: '',
    pengenal_sasaran: '',
    alasan: '',
    tgl_mulai: '',
    tgl_selesai: '',
    urgensi: 'SEDANG',
    dirujuk_dari_id: '',
  });
  const [dokumenList, setDokumenList] = useState([]);
  const [existingPermohonan, setExistingPermohonan] = useState([]);
  const [file, setFile] = useState(null);
  const [error, setError] = useState('');
  const [message, setMessage] = useState('');
  const [saving, setSaving] = useState(false);
  const [uploading, setUploading] = useState(false);

  useEffect(() => {
    api.get('/permohonan?per_page=50').then((res) => {
      setExistingPermohonan(res.data.data || []);
    }).catch(() => {});

    if (isEdit) {
      api
        .get(`/permohonan/${id}`)
        .then((res) => {
          const p = res.data.data;
          setForm({
            instansi: p.instansi || '',
            jenis_perkara: p.jenis_perkara || '',
            nomor_perkara: p.nomor_perkara || '',
            pengenal_sasaran: p.pengenal_sasaran || '',
            alasan: p.alasan || '',
            tgl_mulai: p.tgl_mulai || '',
            tgl_selesai: p.tgl_selesai || '',
            urgensi: p.urgensi || 'SEDANG',
            dirujuk_dari_id: p.dirujuk_dari_id || '',
          });
          setDokumenList(p.dokumen || []);
        })
        .catch((err) => setError(err.response?.data?.pesan || 'Gagal memuat permohonan.'));
    }
  }, [id, isEdit]);

  const handleSubmit = async (e) => {
    e.preventDefault();
    setError('');
    setMessage('');
    if (form.tgl_selesai < form.tgl_mulai) {
      setError('Tanggal selesai tidak boleh lebih awal dari tanggal mulai (FR-02.6).');
      return;
    }
    setSaving(true);
    try {
      const payload = {
        ...form,
        dirujuk_dari_id: form.dirujuk_dari_id ? Number(form.dirujuk_dari_id) : null,
      };
      if (isEdit) {
        await api.put(`/permohonan/${id}`, payload);
        setMessage('Perubahan permohonan berhasil disimpan.');
      } else {
        const res = await api.post('/permohonan', payload);
        const createdId = res.data.data.id;
        navigate(`/permohonan/${createdId}`, { replace: true });
      }
    } catch (err) {
      setError(err.response?.data?.pesan || 'Gagal menyimpan permohonan.');
    } finally {
      setSaving(false);
    }
  };

  const handleUpload = async (e) => {
    e.preventDefault();
    if (!file || !isEdit) return;
    if (file.size > 5242880) {
      setError('Ukuran berkas melebihi batas maksimum 5 MB.');
      return;
    }
    setError('');
    setMessage('');
    setUploading(true);
    try {
      const fd = new FormData();
      fd.append('berkas', file);
      const res = await api.post(`/permohonan/${id}/dokumen`, fd, {
        headers: { 'Content-Type': 'multipart/form-data' },
      });
      setDokumenList((prev) => [res.data.data, ...prev]);
      setFile(null);
      setMessage('Dokumen pendukung berhasil diunggah.');
    } catch (err) {
      setError(err.response?.data?.pesan || 'Gagal mengunggah dokumen.');
    } finally {
      setUploading(false);
    }
  };

  return (
    <div className="max-w-3xl space-y-6">
      <div className="flex items-center gap-3">
        <Link to="/permohonan" className="p-2 rounded-lg border border-slate-200 bg-white hover:bg-slate-50">
          <ArrowLeft className="w-4 h-4 text-slate-600" />
        </Link>
        <div>
          <h1 className="text-2xl font-bold text-slate-900">
            {isEdit ? 'Ubah Permohonan Simulasi' : 'Buat Permohonan Simulasi Baru (UC-03)'}
          </h1>
          <p className="text-xs text-slate-500">
            Seluruh isian wajib menggunakan data sintetis/fiktif (bukan data pribadi nyata).
          </p>
        </div>
      </div>

      {error && <div className="rounded-lg bg-rose-50 border border-rose-200 p-3 text-sm text-rose-700">{error}</div>}
      {message && <div className="rounded-lg bg-emerald-50 border border-emerald-200 p-3 text-sm text-emerald-700">{message}</div>}

      <form onSubmit={handleSubmit} className="bg-white rounded-xl border border-slate-200 p-6 shadow-xs space-y-4">
        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label className="block text-xs font-semibold text-slate-700 mb-1">Instansi (Sintetis)</label>
            <input
              required
              value={form.instansi}
              onChange={(e) => setForm({ ...form, instansi: e.target.value })}
              placeholder="contoh: Unit Simulasi Siber A"
              className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
            />
          </div>
          <div>
            <label className="block text-xs font-semibold text-slate-700 mb-1">Jenis Perkara (Simulasi)</label>
            <input
              required
              value={form.jenis_perkara}
              onChange={(e) => setForm({ ...form, jenis_perkara: e.target.value })}
              placeholder="contoh: Tindak Pidana Siber (Simulasi)"
              className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
            />
          </div>
          <div>
            <label className="block text-xs font-semibold text-slate-700 mb-1">Nomor Perkara (Fiktif)</label>
            <input
              required
              value={form.nomor_perkara}
              onChange={(e) => setForm({ ...form, nomor_perkara: e.target.value })}
              placeholder="contoh: SIM-PKR-2026/0999"
              className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono"
            />
          </div>
          <div>
            <label className="block text-xs font-semibold text-slate-700 mb-1">Pengenal Sasaran (Sintetis)</label>
            <input
              required
              value={form.pengenal_sasaran}
              onChange={(e) => setForm({ ...form, pengenal_sasaran: e.target.value })}
              placeholder="contoh: SIM-TARGET-0888"
              className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono"
            />
          </div>
          <div>
            <label className="block text-xs font-semibold text-slate-700 mb-1">Tanggal Mulai</label>
            <input
              type="date"
              required
              value={form.tgl_mulai}
              onChange={(e) => setForm({ ...form, tgl_mulai: e.target.value })}
              className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
            />
          </div>
          <div>
            <label className="block text-xs font-semibold text-slate-700 mb-1">Tanggal Selesai</label>
            <input
              type="date"
              required
              value={form.tgl_selesai}
              onChange={(e) => setForm({ ...form, tgl_selesai: e.target.value })}
              className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
            />
          </div>
          <div>
            <label className="block text-xs font-semibold text-slate-700 mb-1">Urgensi</label>
            <select
              value={form.urgensi}
              onChange={(e) => setForm({ ...form, urgensi: e.target.value })}
              className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white"
            >
              <option value="RENDAH">RENDAH</option>
              <option value="SEDANG">SEDANG</option>
              <option value="TINGGI">TINGGI</option>
            </select>
          </div>
          <div>
            <label className="block text-xs font-semibold text-slate-700 mb-1">
              Rujukan Permohonan Sebelumnya (Opsional, FR-04.6)
            </label>
            <select
              value={form.dirujuk_dari_id}
              onChange={(e) => setForm({ ...form, dirujuk_dari_id: e.target.value })}
              className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white"
            >
              <option value="">-- Tidak merujuk permohonan lain --</option>
              {existingPermohonan
                .filter((p) => String(p.id) !== String(id))
                .map((p) => (
                  <option key={p.id} value={p.id}>
                    {p.nomor} ({p.status})
                  </option>
                ))}
            </select>
          </div>
        </div>

        <div>
          <label className="block text-xs font-semibold text-slate-700 mb-1">Alasan &amp; Uraian Permohonan (Simulasi)</label>
          <textarea
            required
            rows={4}
            minLength={10}
            value={form.alasan}
            onChange={(e) => setForm({ ...form, alasan: e.target.value })}
            placeholder="Jelaskan dasar urgensi, ruang lingkup simulasi, dan alasan administrasi..."
            className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
          />
        </div>

        <div className="flex justify-end gap-2">
          <Link to="/permohonan" className="px-4 py-2 rounded-lg border border-slate-300 text-sm text-slate-700">
            Batal
          </Link>
          <button
            type="submit"
            disabled={saving}
            className="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-sky-600 hover:bg-sky-700 text-white text-sm font-semibold cursor-pointer"
          >
            <Save className="w-4 h-4" />
            {saving ? 'Menyimpan...' : isEdit ? 'Simpan Perubahan' : 'Simpan sebagai DRAFT'}
          </button>
        </div>
      </form>

      {isEdit && (
        <div className="bg-white rounded-xl border border-slate-200 p-6 shadow-xs space-y-4">
          <h2 className="text-base font-semibold text-slate-800">Unggah Dokumen Pendukung (UC-04)</h2>
          <p className="text-xs text-slate-500">
            Format diperbolehkan: PDF, JPG, PNG. Ukuran maksimal 5 MB. Berkas disimpan pada penyimpanan non-publik.
          </p>
          <form onSubmit={handleUpload} className="flex flex-wrap items-center gap-3">
            <input
              type="file"
              accept=".pdf,.jpg,.jpeg,.png"
              onChange={(e) => setFile(e.target.files?.[0] || null)}
              className="text-xs text-slate-600"
            />
            <button
              type="submit"
              disabled={!file || uploading}
              className="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-slate-800 hover:bg-slate-900 disabled:opacity-50 text-white text-xs font-semibold cursor-pointer"
            >
              <Upload className="w-4 h-4" />
              {uploading ? 'Mengunggah...' : 'Unggah Berkas'}
            </button>
          </form>

          {dokumenList.length > 0 && (
            <ul className="divide-y divide-slate-100 text-xs">
              {dokumenList.map((d) => (
                <li key={d.id} className="py-2 flex items-center justify-between">
                  <span className="font-medium text-slate-700">{d.nama_berkas}</span>
                  <span className="text-slate-500">
                    {d.tipe.toUpperCase()} · {(d.ukuran / 1024).toFixed(1)} KB
                  </span>
                </li>
              ))}
            </ul>
          )}
        </div>
      )}
    </div>
  );
}
