<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import ChevronRight from '@lucide/svelte/icons/chevron-right';
    import Download from '@lucide/svelte/icons/download';
    import KegiatanController from '@/actions/App/Http/Controllers/KegiatanController';
    import PdfBulananController from '@/actions/App/Http/Controllers/PdfBulananController';
    import LembarBawah from '@/components/spj/LembarBawah.svelte';
    import { Button } from '@/components/ui/button';
    import { cn } from '@/lib/utils';
    import { namaBulan } from '@/types';
    import type { SekolahBulan } from '@/types';

    let {
        sekolah,
        bulan,
        label = 'Unduh PDF',
        class: className = '',
    }: {
        sekolah: SekolahBulan;
        bulan: string;
        label?: string;
        class?: string;
    } = $props();

    let terbuka = $state(false);
    let dipilih = $state<number[]>([]);
    let isi = $state<'lengkap' | 'kuitansi'>('lengkap');
    let gabungHonor = $state(true);

    const madrasah = $derived(sekolah.sistem === 'erkam');

    const menunggak = $derived(
        sekolah.kegiatan
            .filter((k) => k.status === 'kurang' || k.status === 'belum')
            .map((k) => ({
                id: k.id,
                uuid: k.uuid,
                nama: k.nama,
                kurang: k.berkas.filter((b) => !b.ada).map((b) => b.nama),
            })),
    );

    const diperiksa = $derived(sekolah.kegiatan.filter((k) => k.perluDiperiksa));

    function pilihBulan(b: number): void {
        dipilih = dipilih.includes(b) ? dipilih.filter((x) => x !== b) : [...dipilih, b].sort((x, y) => x - y);
    }

    function unduh(): void {
        terbuka = false;

        // Bukan kunjungan Inertia: hasilnya file, atau redirect biasa kalau bulan terpilih kosong.
        const url = PdfBulananController.url(
            { sekolah: sekolah.uuid, tahun: Number(bulan.slice(0, 4)) },
            {
                query: {
                    bulan: dipilih,
                    isi,
                    ...(madrasah && gabungHonor ? { gabung_honor: 1 } : {}),
                },
            },
        );

        // Aplikasi terpasang di iPhone membuka PDF di dalam jendelanya, tanpa tombol kembali.
        if (window.matchMedia('(display-mode: standalone)').matches) {
            window.open(url, '_blank');
        } else {
            window.location.href = url;
        }
    }

    function tekanUnduh(): void {
        dipilih = [Number(bulan.slice(5, 7))];
        terbuka = true;
    }
</script>

<Button class={cn(className)} onclick={tekanUnduh}>
    <Download class="size-4" />
    {label}
</Button>

<LembarBawah judul={`Unduh PDF ${sekolah.nama}`} {terbuka} ontutup={() => (terbuka = false)}>
    <fieldset class="grid gap-2">
        <legend class="mb-2 text-sm font-medium">Bulan</legend>
        <div class="grid grid-cols-4 gap-2 md:grid-cols-6">
            {#each namaBulan as nama, i (nama)}
                <Button
                    type="button"
                    size="sm"
                    variant={dipilih.includes(i + 1) ? 'default' : 'outline'}
                    aria-pressed={dipilih.includes(i + 1)}
                    onclick={() => pilihBulan(i + 1)}
                >
                    {nama.slice(0, 3)}
                </Button>
            {/each}
        </div>
    </fieldset>

    <fieldset class="grid gap-2">
        <legend class="mb-2 text-sm font-medium">Isi</legend>
        <label class="flex items-center gap-3 text-sm">
            <input type="radio" bind:group={isi} value="lengkap" class="size-4 accent-primary" />
            Kuitansi dengan bukti
        </label>
        <label class="flex items-center gap-3 text-sm">
            <input type="radio" bind:group={isi} value="kuitansi" class="size-4 accent-primary" />
            Kuitansi saja
        </label>
    </fieldset>

    {#if madrasah}
        <label class="flex items-start gap-3 text-sm">
            <input type="checkbox" bind:checked={gabungHonor} class="mt-0.5 size-4 accent-primary" />
            <span>
                Gabung honor guru jadi satu kuitansi
                <span class="block text-meta text-muted-foreground">
                    Honor semua bulan terpilih dijumlah dalam satu kuitansi.
                </span>
            </span>
        </label>
    {/if}

    {#if menunggak.length > 0 || diperiksa.length > 0}
        <p class="rounded-xl bg-kurang p-4 text-nama text-kurang-foreground">
            Bulan ini:
            {#if menunggak.length > 0}
                {menunggak.length} kegiatan masih kurang berkas.
            {/if}
            {#if diperiksa.length > 0}
                {diperiksa.length} kegiatan perlu diperiksa dan tetap ikut tercetak.
            {/if}
            PDF tetap bisa diunduh sebagai draf untuk diperiksa.
        </p>
    {/if}

    <ul class="max-h-[30dvh] divide-y overflow-y-auto rounded-2xl border empty:hidden">
        {#each diperiksa as k (k.id)}
            <li>
                <Link
                    href={KegiatanController.show(k.uuid)}
                    class="flex min-h-14 items-center gap-2 py-2 pr-3 pl-4 text-sm"
                >
                    <span class="min-w-0 flex-1">
                        <span class="block font-medium">{k.nama}</span>
                        <span class="block text-meta text-belum-foreground">
                            {k.perluDiperiksa}
                        </span>
                    </span>
                    <ChevronRight class="size-5 shrink-0 text-muted-foreground" />
                </Link>
            </li>
        {/each}
        {#each menunggak as k (k.id)}
            <li>
                <Link
                    href={KegiatanController.show(k.uuid)}
                    class="flex min-h-14 items-center gap-2 py-2 pr-3 pl-4 text-sm"
                >
                    <span class="min-w-0 flex-1">
                        <span class="block font-medium">{k.nama}</span>
                        <span class="block text-meta text-belum-foreground">
                            Kurang: {k.kurang.join(', ')}
                        </span>
                    </span>
                    <ChevronRight class="size-5 shrink-0 text-muted-foreground" />
                </Link>
            </li>
        {/each}
    </ul>

    <div class="grid gap-2 md:flex md:justify-end">
        <Button class="max-md:order-first max-md:h-14" disabled={dipilih.length === 0} onclick={unduh}>
            <Download class="size-5 md:size-4" />
            Unduh
        </Button>
        <Button variant="outline" class="md:order-first" onclick={() => (terbuka = false)}>
            Batal
        </Button>
    </div>
</LembarBawah>
