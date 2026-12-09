<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\SusunPdfBulanan;
use App\Http\Requests\UnduhPdfBulananRequest;
use App\Models\Sekolah;
use App\Pdf\PdfBulanan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Inertia\Inertia;

class PdfBulananController extends Controller
{
    public function __invoke(UnduhPdfBulananRequest $request, Sekolah $sekolah, int $tahun): Response|RedirectResponse
    {
        $bulan = $request->daftarBulan();
        $denganBukti = $request->input('isi', 'lengkap') === 'lengkap';
        $lembar = SusunPdfBulanan::untuk($sekolah, $tahun, $bulan, $denganBukti, $request->boolean('gabung_honor'));

        if ($lembar === []) {
            Inertia::flash('toast', ['type' => 'warning', 'message' => 'Belum ada berkas untuk bulan yang dipilih']);

            return to_route('dashboard', ['bulan' => sprintf('%04d-%02d', $tahun, $bulan[0])]);
        }

        $kode = preg_replace('/[^A-Za-z0-9_-]+/', '-', $sekolah->kode_bukti);
        $rentang = count($bulan) === 1 ? sprintf('%02d', $bulan[0]) : sprintf('%02d-%02d', $bulan[0], $bulan[count($bulan) - 1]);
        $namaFile = sprintf('SPJ-%s-%04d-%s%s.pdf', $kode, $tahun, $rentang, $denganBukti ? '' : '-kuitansi');

        return response(PdfBulanan::buat($sekolah, $lembar), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$namaFile}\"",
        ]);
    }
}
