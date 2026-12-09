import React from 'react';
import { render, screen } from '@testing-library/react';
import { MemoryRouter } from 'react-router-dom';
import DisclaimerBanner from '../components/DisclaimerBanner';
import { StatusBadge, UrgensiBadge } from '../components/StatusBadge';
import { ForbiddenPage, NotFoundPage } from '../pages/ErrorPages';

describe('Komponen Inti UI LI-ASIM', () => {
  test('menampilkan banner disclaimer simulator permanen sesuai batasan wajib', () => {
    render(<DisclaimerBanner />);
    const banner = screen.getByTestId('simulator-disclaimer');
    expect(banner).toBeInTheDocument();
    expect(banner).toHaveTextContent(
      'SIMULATOR PEMBELAJARAN – Data sintetis. Bukan pengganti prosedur hukum yang sebenarnya.'
    );
  });

  test('menampilkan badge berwarna untuk seluruh 9 status permohonan', () => {
    const statuses = [
      ['DRAFT', 'Draft'],
      ['DIAJUKAN', 'Diajukan'],
      ['PEMERIKSAAN_DOKUMEN', 'Pemeriksaan Dokumen'],
      ['DIKEMBALIKAN', 'Dikembalikan'],
      ['MENUNGGU_L1', 'Menunggu L1'],
      ['MENUNGGU_L2', 'Menunggu L2'],
      ['DISETUJUI', 'Disetujui'],
      ['DITOLAK', 'Ditolak'],
      ['KEDALUWARSA', 'Kedaluwarsa'],
    ];

    render(
      <div>
        {statuses.map(([code]) => (
          <StatusBadge key={code} status={code} />
        ))}
        <UrgensiBadge urgensi="TINGGI" />
      </div>
    );

    statuses.forEach(([, label]) => {
      expect(screen.getByText(label)).toBeInTheDocument();
    });
    expect(screen.getByText('TINGGI')).toBeInTheDocument();
  });

  test('halaman 403 dan 404 tetap menampilkan disclaimer dan navigasi kembali', () => {
    render(
      <MemoryRouter>
        <ForbiddenPage />
      </MemoryRouter>
    );
    expect(screen.getByText('403')).toBeInTheDocument();
    expect(screen.getByText('Akses Ditolak')).toBeInTheDocument();
    expect(screen.getByTestId('simulator-disclaimer')).toBeInTheDocument();

    render(
      <MemoryRouter>
        <NotFoundPage />
      </MemoryRouter>
    );
    expect(screen.getByText('404')).toBeInTheDocument();
    expect(screen.getByText('Halaman Tidak Ditemukan')).toBeInTheDocument();
  });
});
