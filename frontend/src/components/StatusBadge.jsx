import React from 'react';

const STATUS_STYLES = {
  DRAFT: 'bg-slate-100 text-slate-700 border-slate-300',
  DIAJUKAN: 'bg-sky-100 text-sky-800 border-sky-300',
  PEMERIKSAAN_DOKUMEN: 'bg-indigo-100 text-indigo-800 border-indigo-300',
  DIKEMBALIKAN: 'bg-orange-100 text-orange-800 border-orange-300',
  MENUNGGU_L1: 'bg-amber-100 text-amber-800 border-amber-300',
  MENUNGGU_L2: 'bg-purple-100 text-purple-800 border-purple-300',
  DISETUJUI: 'bg-emerald-100 text-emerald-800 border-emerald-300',
  DITOLAK: 'bg-rose-100 text-rose-800 border-rose-300',
  KEDALUWARSA: 'bg-zinc-200 text-zinc-700 border-zinc-400',
};

const STATUS_LABELS = {
  DRAFT: 'Draft',
  DIAJUKAN: 'Diajukan',
  PEMERIKSAAN_DOKUMEN: 'Pemeriksaan Dokumen',
  DIKEMBALIKAN: 'Dikembalikan',
  MENUNGGU_L1: 'Menunggu L1',
  MENUNGGU_L2: 'Menunggu L2',
  DISETUJUI: 'Disetujui',
  DITOLAK: 'Ditolak',
  KEDALUWARSA: 'Kedaluwarsa',
};

export function StatusBadge({ status }) {
  const style = STATUS_STYLES[status] || 'bg-slate-100 text-slate-700 border-slate-300';
  const label = STATUS_LABELS[status] || status;
  return (
    <span className={`inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border ${style}`}>
      {label}
    </span>
  );
}

const URGENSI_STYLES = {
  RENDAH: 'bg-slate-100 text-slate-700',
  SEDANG: 'bg-amber-100 text-amber-800',
  TINGGI: 'bg-rose-100 text-rose-800',
};

export function UrgensiBadge({ urgensi }) {
  return (
    <span className={`inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold ${URGENSI_STYLES[urgensi] || 'bg-slate-100 text-slate-700'}`}>
      {urgensi}
    </span>
  );
}
