<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\SistemAnggaran;
use App\Models\Kegiatan;
use App\Models\Kuitansi;
use App\Models\Sekolah;
use App\Pdf\BlokPdf;
use App\Pdf\Lembar;
use App\Pdf\TataLetakPdf;
use Illuminate\Support\Collection;

class SusunPdfBulanan
{
    /**
     * PDF beberapa bulan sekaligus, bulan demi bulan. Madrasah memakai kuitansi satu halaman penuh,
     * sekolah tetap tiga kuitansi per lembar.
     *
     * @param  list<int>  $bulan  Urut naik, tanpa duplikat.
     * @param  bool  $gabungHonor  Khusus madrasah: semua honor di bulan terpilih menjadi satu kuitansi di depan.
     * @return list<Lembar>
     */
    public static function untuk(Sekolah $sekolah, int $tahun, array $bulan, bool $denganBukti, bool $gabungHonor): array
    {
        $madrasah = $sekolah->sistem === SistemAnggaran::Erkam;
        $gabungHonor = $gabungHonor && $madrasah;
        $honor = new Collection;
        $blok = [];

        foreach ($bulan as $satu) {
            $kegiatan = SusunBlokBulan::kegiatan($sekolah, $tahun, $satu);

            if ($gabungHonor) {
                [$bagianHonor, $kegiatan] = $kegiatan->partition(self::honor(...));
                $honor = $honor->concat($bagianHonor);
            }

            array_push($blok, ...SusunBlokBulan::dari($kegiatan));
        }

        if ($honor->isNotEmpty()) {
            array_unshift($blok, new BlokPdf([self::kuitansiHonor($sekolah, $tahun, $honor)], SusunBlokBulan::lampiran($honor)));
        }

        if (! $denganBukti) {
            $blok = array_map(fn (BlokPdf $b): BlokPdf => new BlokPdf($b->kuitansi, []), $blok);
        }

        return $madrasah ? TataLetakPdf::susunPenuh($blok) : TataLetakPdf::susun($blok);
    }

    /**
     * ponytail: dikenali dari nama jenis kegiatan ("Gaji/Honor"); pakai penanda di jenis kegiatan kalau nama itu diganti.
     */
    private static function honor(Kegiatan $kegiatan): bool
    {
        return str_contains(mb_strtolower($kegiatan->jenisKegiatan->nama), 'honor');
    }

    /**
     * Kuitansi cetak saja, tidak disimpan. Jumlah = kuitansi honor yang sudah ada ditambah anggaran
     * baris honor yang belum berkuitansi. Nomor, penerima, tanggal, dan sumber dana ikut kuitansi
     * honor terakhir; kalau belum ada sama sekali, ikut isian awal kuitansi baru.
     *
     * @param  Collection<int, Kegiatan>  $honor
     */
    private static function kuitansiHonor(Sekolah $sekolah, int $tahun, Collection $honor): Kuitansi
    {
        $ada = $honor->flatMap(fn (Kegiatan $k): Collection => $k->kuitansi)->unique('id')->values();
        $terakhir = $ada->sortBy(fn (Kuitansi $k): array => [$k->bulan, $k->nomor_urut])->last();
        $urut = $honor->sortBy(fn (Kegiatan $k): int => $k->bulanKerja() ?? 0)->values();
        $awal = NilaiAwalKuitansi::untuk($urut->last(), array_values($urut->all()));

        $kuitansi = new Kuitansi([
            'sekolah_id' => $sekolah->id,
            'tahun' => $tahun,
            'bulan' => $terakhir->bulan ?? $urut->last()->bulanKerja(),
            'nomor' => $terakhir->nomor ?? $awal['nomor'],
            'untuk_pembayaran' => $awal['untuk_pembayaran'],
            'sumber_dana' => $terakhir->sumber_dana ?? $awal['sumber_dana'],
            'penerima' => $terakhir->penerima ?? $awal['penerima'] ?? '',
            'tanggal_lunas' => $terakhir->tanggal_lunas ?? today(),
            'jumlah' => (int) $ada->sum('jumlah') + (int) $honor->filter(fn (Kegiatan $k): bool => $k->kuitansi->isEmpty())->sum('jumlah'),
        ]);
        $kuitansi->setRelation('kegiatans', $urut);

        return $kuitansi;
    }
}
