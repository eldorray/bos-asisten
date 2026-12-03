<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\SimpanFoto;
use App\Http\Requests\SimpanFotoRequest;
use App\Models\Foto;
use App\Models\JenisBerkas;
use App\Models\Kegiatan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class FotoController extends Controller
{
    public function store(SimpanFotoRequest $request, Kegiatan $kegiatan, SimpanFoto $simpan): RedirectResponse|Response
    {
        $jenis = JenisBerkas::findOrFail($request->integer('jenis_berkas_id'));

        $simpan->jalankan(
            $kegiatan,
            $jenis,
            $request->file('foto'),
            $request->filled('kelompok') ? $request->string('kelompok')->toString() : null,
            $request->filled('nama_asli') ? $request->string('nama_asli')->toString() : null,
        );

        // Antrean foto mengirim di latar belakang, tanpa memindahkan halaman yang sedang dibuka.
        return $request->wantsJson() ? response()->noContent() : back();
    }

    public function show(Foto $foto): BinaryFileResponse
    {
        $disk = Storage::disk('local');

        abort_unless($disk->exists($foto->path), 404);

        return response()->file($disk->path($foto->path), [
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }

    public function destroy(Foto $foto): RedirectResponse
    {
        // Halaman satu PDF adalah satu berkas: hapus semuanya, tetapi hanya milik pemilik yang sama.
        $halaman = $foto->kelompok === null
            ? collect([$foto])
            : Foto::query()
                ->where('kelompok', $foto->kelompok)
                ->where('pemilik_type', $foto->pemilik_type)
                ->where('pemilik_id', $foto->pemilik_id)
                ->get();

        DB::transaction(fn () => $halaman->each->delete());

        return back();
    }
}
