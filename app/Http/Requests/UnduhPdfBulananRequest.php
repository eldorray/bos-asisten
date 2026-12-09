<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UnduhPdfBulananRequest extends FormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'bulan' => ['required', 'array', 'min:1', 'max:12'],
            'bulan.*' => ['integer', 'between:1,12', 'distinct'],
            'isi' => ['sometimes', Rule::in(['lengkap', 'kuitansi'])],
            'gabung_honor' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return list<int>
     */
    public function daftarBulan(): array
    {
        $bulan = array_map(intval(...), (array) $this->validated('bulan'));
        sort($bulan);

        return $bulan;
    }
}
