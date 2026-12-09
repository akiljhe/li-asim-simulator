import React, { useEffect, useState } from 'react';
import { UserPlus, RefreshCw, ShieldAlert } from 'lucide-react';
import api from '../api/client';

export default function UsersPage() {
  const [users, setUsers] = useState([]);
  const [roles, setRoles] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [message, setMessage] = useState('');
  const [showForm, setShowForm] = useState(false);
  const [editing, setEditing] = useState(null);
  const [form, setForm] = useState({
    nama_pengguna: '',
    nama_lengkap: '',
    email: '',
    kata_sandi: '',
    role_id: '',
  });

  const loadData = async () => {
    setLoading(true);
    try {
      const [uRes, rRes] = await Promise.all([api.get('/users?per_page=50'), api.get('/roles')]);
      setUsers(uRes.data.data || []);
      setRoles(rRes.data.data || []);
    } catch (err) {
      setError(err.response?.data?.pesan || 'Gagal memuat daftar pengguna.');
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    loadData();
  }, []);

  const openCreate = () => {
    setEditing(null);
    setForm({ nama_pengguna: '', nama_lengkap: '', email: '', kata_sandi: '', role_id: roles[1]?.id || '' });
    setShowForm(true);
    setError('');
    setMessage('');
  };

  const openEdit = (u) => {
    setEditing(u);
    setForm({
      nama_pengguna: u.nama_pengguna,
      nama_lengkap: u.nama_lengkap,
      email: u.email,
      kata_sandi: '',
      role_id: u.role_id,
    });
    setShowForm(true);
    setError('');
    setMessage('');
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    setError('');
    setMessage('');
    try {
      if (editing) {
        await api.put(`/users/${editing.id}`, {
          nama_lengkap: form.nama_lengkap,
          email: form.email,
          role_id: Number(form.role_id),
          kata_sandi: form.kata_sandi || null,
        });
        setMessage('Data pengguna berhasil diperbarui.');
      } else {
        await api.post('/users', {
          ...form,
          role_id: Number(form.role_id),
        });
        setMessage('Pengguna baru berhasil ditambahkan.');
      }
      setShowForm(false);
      await loadData();
    } catch (err) {
      setError(err.response?.data?.pesan || 'Gagal menyimpan pengguna.');
    }
  };

  const handleToggleStatus = async (u) => {
    const aksi = u.status_aktif ? 'menonaktifkan' : 'mengaktifkan';
    if (!window.confirm(`Yakin ingin ${aksi} akun ${u.nama_pengguna}?`)) return;
    try {
      await api.patch(`/users/${u.id}/status`);
      setMessage(`Status akun ${u.nama_pengguna} berhasil diperbarui.`);
      await loadData();
    } catch (err) {
      setError(err.response?.data?.pesan || 'Gagal mengubah status pengguna.');
    }
  };

  const handleUnlock = async (u) => {
    try {
      await api.put(`/users/${u.id}`, { buka_kunci: true });
      setMessage(`Kunci akun ${u.nama_pengguna} berhasil dibuka.`);
      await loadData();
    } catch (err) {
      setError(err.response?.data?.pesan || 'Gagal membuka kunci akun.');
    }
  };

  return (
    <div className="space-y-6">
      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
          <h1 className="text-2xl font-bold text-slate-900">Manajemen Pengguna &amp; Peran (UC-02)</h1>
          <p className="text-sm text-slate-500">
            Pengguna dinonaktifkan secara logis dan tidak pernah dihapus untuk menjaga integritas audit.
          </p>
        </div>
        <button
          type="button"
          onClick={openCreate}
          className="inline-flex items-center gap-2 rounded-lg bg-sky-600 hover:bg-sky-700 text-white px-4 py-2 text-sm font-semibold cursor-pointer"
        >
          <UserPlus className="w-4 h-4" />
          Tambah Pengguna
        </button>
      </div>

      {error && <div className="rounded-lg bg-rose-50 border border-rose-200 p-3 text-sm text-rose-700">{error}</div>}
      {message && <div className="rounded-lg bg-emerald-50 border border-emerald-200 p-3 text-sm text-emerald-700">{message}</div>}

      {showForm && (
        <form onSubmit={handleSubmit} className="bg-white rounded-xl border border-slate-200 p-5 shadow-xs space-y-4">
          <h2 className="text-base font-semibold text-slate-800">
            {editing ? `Ubah Pengguna: ${editing.nama_pengguna}` : 'Tambah Pengguna Baru'}
          </h2>
          <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
            {!editing && (
              <div>
                <label className="block text-xs font-semibold text-slate-700 mb-1">Nama Pengguna</label>
                <input
                  required
                  value={form.nama_pengguna}
                  onChange={(e) => setForm({ ...form, nama_pengguna: e.target.value })}
                  className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                />
              </div>
            )}
            <div>
              <label className="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap (Sintetis)</label>
              <input
                required
                value={form.nama_lengkap}
                onChange={(e) => setForm({ ...form, nama_lengkap: e.target.value })}
                className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
              />
            </div>
            <div>
              <label className="block text-xs font-semibold text-slate-700 mb-1">Email</label>
              <input
                type="email"
                required
                value={form.email}
                onChange={(e) => setForm({ ...form, email: e.target.value })}
                className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
              />
            </div>
            <div>
              <label className="block text-xs font-semibold text-slate-700 mb-1">Peran RBAC</label>
              <select
                required
                value={form.role_id}
                onChange={(e) => setForm({ ...form, role_id: e.target.value })}
                className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white"
              >
                <option value="">Pilih peran...</option>
                {roles.map((r) => (
                  <option key={r.id} value={r.id}>
                    {r.nama_peran}
                  </option>
                ))}
              </select>
            </div>
            <div>
              <label className="block text-xs font-semibold text-slate-700 mb-1">
                Kata Sandi {editing ? '(kosongkan jika tidak diubah)' : '(min. 8 karakter)'}
              </label>
              <input
                type="password"
                required={!editing}
                minLength={8}
                value={form.kata_sandi}
                onChange={(e) => setForm({ ...form, kata_sandi: e.target.value })}
                className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
              />
            </div>
          </div>
          <div className="flex gap-2 justify-end">
            <button
              type="button"
              onClick={() => setShowForm(false)}
              className="px-4 py-2 rounded-lg border border-slate-300 text-sm text-slate-700 cursor-pointer"
            >
              Batal
            </button>
            <button
              type="submit"
              className="px-4 py-2 rounded-lg bg-sky-600 hover:bg-sky-700 text-white text-sm font-semibold cursor-pointer"
            >
              Simpan
            </button>
          </div>
        </form>
      )}

      <div className="bg-white rounded-xl border border-slate-200 overflow-x-auto shadow-xs">
        <table className="min-w-full divide-y divide-slate-200 text-sm">
          <thead className="bg-slate-50 text-left text-xs font-semibold text-slate-600 uppercase">
            <tr>
              <th className="px-4 py-3">Pengguna</th>
              <th className="px-4 py-3">Email</th>
              <th className="px-4 py-3">Peran</th>
              <th className="px-4 py-3">MFA</th>
              <th className="px-4 py-3">Status</th>
              <th className="px-4 py-3 text-right">Aksi</th>
            </tr>
          </thead>
          <tbody className="divide-y divide-slate-100">
            {loading ? (
              <tr>
                <td colSpan={6} className="px-4 py-6 text-center text-slate-500">
                  Memuat data pengguna...
                </td>
              </tr>
            ) : (
              users.map((u) => {
                const locked = u.terkunci_hingga && new Date(u.terkunci_hingga) > new Date();
                return (
                  <tr key={u.id} className="hover:bg-slate-50">
                    <td className="px-4 py-3">
                      <div className="font-semibold text-slate-900">{u.nama_lengkap}</div>
                      <div className="text-xs text-slate-500 font-mono">@{u.nama_pengguna}</div>
                    </td>
                    <td className="px-4 py-3 text-slate-600">{u.email}</td>
                    <td className="px-4 py-3">
                      <span className="px-2 py-0.5 rounded bg-slate-100 text-slate-800 text-xs font-semibold">
                        {u.role?.nama_peran}
                      </span>
                    </td>
                    <td className="px-4 py-3 text-xs">
                      {u.totp_enabled ? (
                        <span className="text-emerald-700 font-semibold">Aktif</span>
                      ) : (
                        <span className="text-amber-700">Belum</span>
                      )}
                    </td>
                    <td className="px-4 py-3">
                      <div className="flex flex-col gap-1">
                        <span
                          className={`inline-flex w-fit px-2 py-0.5 rounded-full text-xs font-semibold ${
                            u.status_aktif ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600'
                          }`}
                        >
                          {u.status_aktif ? 'Aktif' : 'Nonaktif'}
                        </span>
                        {locked && (
                          <span className="inline-flex items-center gap-1 text-[11px] text-rose-700 font-semibold">
                            <ShieldAlert className="w-3 h-3" /> Terkunci
                          </span>
                        )}
                      </div>
                    </td>
                    <td className="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                      <button
                        type="button"
                        onClick={() => openEdit(u)}
                        className="text-xs font-semibold text-sky-600 hover:underline cursor-pointer"
                      >
                        Ubah
                      </button>
                      {locked && (
                        <button
                          type="button"
                          onClick={() => handleUnlock(u)}
                          className="text-xs font-semibold text-amber-600 hover:underline cursor-pointer"
                        >
                          Buka Kunci
                        </button>
                      )}
                      <button
                        type="button"
                        onClick={() => handleToggleStatus(u)}
                        className={`text-xs font-semibold hover:underline cursor-pointer ${
                          u.status_aktif ? 'text-rose-600' : 'text-emerald-600'
                        }`}
                      >
                        {u.status_aktif ? 'Nonaktifkan' : 'Aktifkan'}
                      </button>
                    </td>
                  </tr>
                );
              })
            )}
          </tbody>
        </table>
      </div>
    </div>
  );
}
