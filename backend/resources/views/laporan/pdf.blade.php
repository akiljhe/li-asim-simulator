<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Administrasi LI-ASIM</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1e293b; }
        .banner { background: #fef3c7; border: 1px solid #d97706; padding: 6px 10px; margin-bottom: 12px; font-weight: bold; color: #92400e; text-align: center; }
        h1 { font-size: 15px; margin: 0 0 4px 0; color: #0f172a; }
        .meta { font-size: 9px; color: #475569; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #cbd5e1; padding: 5px 6px; text-align: left; }
        th { background: #0f172a; color: #ffffff; font-weight: bold; }
        tr:nth-child(even) { background: #f8fafc; }
    </style>
</head>
<body>
    <div class="banner">SIMULATOR PEMBELAJARAN – Data sintetis. Bukan pengganti prosedur hukum yang sebenarnya.</div>
    <h1>Laporan Administrasi Permohonan Simulasi — LI-ASIM</h1>
    <div class="meta">
        Dicetak oleh: {{ $dicetakOleh }} | Waktu Cetak: {{ $waktuCetak }} | Total Data: {{ count($items) }} permohonan
    </div>

    <table>
        <thead>
            <tr>
                <th>No.</th>
                <th>Nomor Permohonan</th>
                <th>Pemohon</th>
                <th>Instansi</th>
                <th>Jenis &amp; No. Perkara</th>
                <th>Sasaran (Sintetis)</th>
                <th>Periode</th>
                <th>Urgensi</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($items as $idx => $p)
            <tr>
                <td>{{ $idx + 1 }}</td>
                <td>{{ $p->nomor }}</td>
                <td>{{ $p->pemohon?->nama_lengkap ?? '-' }}</td>
                <td>{{ $p->instansi }}</td>
                <td>{{ $p->jenis_perkara }}<br><small>{{ $p->nomor_perkara }}</small></td>
                <td>{{ $p->pengenal_sasaran }}</td>
                <td>{{ $p->tgl_mulai?->format('d/m/Y') }} - {{ $p->tgl_selesai?->format('d/m/Y') }}</td>
                <td>{{ $p->urgensi }}</td>
                <td><strong>{{ is_object($p->status) ? $p->status->value : $p->status }}</strong></td>
            </tr>
            @empty
            <tr>
                <td colspan="9" style="text-align:center;">Tidak ada data permohonan sesuai filter.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
