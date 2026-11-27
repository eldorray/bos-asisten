<?php

declare(strict_types=1);

namespace App\Pdf;

use FPDF;

/**
 * FPDF tidak punya transparansi bawaan. Kelas ini menambah satu keadaan grafis (ExtGState)
 * supaya tanda air bisa digambar tembus pandang di atas isi halaman.
 */
class FpdfTransparan extends FPDF
{
    /** @var array<int, array{alfa: float, n: int}> */
    private array $keadaan = [];

    /**
     * Berlaku untuk semua yang digambar sesudahnya, sampai dipanggil lagi dengan 1.0.
     */
    public function aturAlfa(float $alfa): void
    {
        $nomor = count($this->keadaan) + 1;
        $this->keadaan[$nomor] = ['alfa' => $alfa, 'n' => 0];
        $this->_out(sprintf('/GS%d gs', $nomor));
    }

    protected function _putresourcedict(): void
    {
        parent::_putresourcedict();

        $this->_put('/ExtGState <<');
        foreach ($this->keadaan as $nomor => $k) {
            $this->_put(sprintf('/GS%d %d 0 R', $nomor, $k['n']));
        }
        $this->_put('>>');
    }

    protected function _putresources(): void
    {
        foreach ($this->keadaan as $nomor => $k) {
            $this->_newobj();
            $this->keadaan[$nomor]['n'] = $this->n;
            $this->_put(sprintf('<</Type /ExtGState /ca %.3F /CA %.3F /BM /Normal>>', $k['alfa'], $k['alfa']));
            $this->_put('endobj');
        }

        parent::_putresources();
    }

    protected function _enddoc(): void
    {
        // Transparansi baru ada sejak PDF 1.4.
        if ($this->keadaan !== [] && version_compare($this->PDFVersion, '1.4', '<')) {
            $this->PDFVersion = '1.4';
        }

        parent::_enddoc();
    }
}
