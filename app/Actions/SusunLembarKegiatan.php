<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Kegiatan;
use App\Pdf\Lembar;
use App\Pdf\TataLetakPdf;

class SusunLembarKegiatan
{
    /**
     * PDF satu kegiatan: tiap kuitansi satu halaman penuh, lalu nota/struk dan foto menurut urutan berkas.
     *
     * @return list<Lembar>
     */
    public static function untuk(Kegiatan $kegiatan): array
    {
        return TataLetakPdf::susunPenuh([SusunBlokBulan::untukKegiatan($kegiatan)]);
    }
}
