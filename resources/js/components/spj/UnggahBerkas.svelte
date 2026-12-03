<script lang="ts">
    import Camera from '@lucide/svelte/icons/camera';
    import Image from '@lucide/svelte/icons/image';
    import { Button } from '@/components/ui/button';
    import { antreanFoto } from '@/lib/antreanFoto.svelte';
    import type { ItemAntrean } from '@/lib/antreanFoto.svelte';

    let {
        kegiatanUuid,
        jenisBerkasId,
        onpilih,
    }: {
        kegiatanUuid: string;
        jenisBerkasId: number;
        onpilih?: () => void;
    } = $props();

    // Satu baris per file: halaman satu PDF digabung.
    const antrean = $derived.by(() => {
        const baris = new Map<string | number, ItemAntrean[]>();

        for (const item of antreanFoto.untuk(kegiatanUuid, jenisBerkasId)) {
            const kunci = item.kelompok ?? item.kunci;
            baris.set(kunci, [...(baris.get(kunci) ?? []), item]);
        }

        return [...baris.values()];
    });

    let inputKamera: HTMLInputElement;
    let inputBerkas: HTMLInputElement;

    function tambah(event: Event): void {
        const input = event.currentTarget as HTMLInputElement;
        const berkas = Array.from(input.files ?? []);

        input.value = '';

        if (berkas.length > 0) {
            void antreanFoto.tambah(kegiatanUuid, jenisBerkasId, berkas);
            onpilih?.();
        }
    }
</script>

<div class="grid gap-2">
    <div class="flex flex-wrap gap-2">
        <Button
            type="button"
            variant="outline"
            class="max-md:h-15 max-md:w-full max-md:border-0 max-md:bg-primary max-md:text-base max-md:font-semibold max-md:text-primary-foreground"
            onclick={() => inputKamera.click()}
        >
            <Camera class="size-5 md:size-4" />
            Ambil foto
        </Button>
        <Button
            type="button"
            variant="outline"
            class="max-md:h-13 max-md:w-full max-md:font-semibold"
            onclick={() => inputBerkas.click()}
        >
            <Image class="size-5 md:size-4" />
            <span class="md:hidden">Pilih foto atau PDF</span>
            <span class="max-md:hidden">Pilih file</span>
        </Button>
        <input
            bind:this={inputKamera}
            type="file"
            accept="image/*"
            capture="environment"
            class="hidden"
            onchange={tambah}
        />
        <input
            bind:this={inputBerkas}
            type="file"
            accept="image/*,application/pdf"
            multiple
            class="hidden"
            onchange={tambah}
        />
    </div>

    {#each antrean as halaman (halaman[0].kunci)}
        {@const gagal = halaman.filter((a) => a.status === 'gagal')}
        <div class="flex flex-wrap items-center gap-2 text-sm">
            <span class="max-w-48 truncate">
                {halaman[0].namaAsli ?? halaman[0].namaFile}
            </span>
            {#if halaman[0].kelompok}
                <span class="text-muted-foreground">
                    sisa {halaman.length} halaman
                </span>
            {/if}
            {#if gagal.length > 0}
                <span class="text-belum-foreground">{gagal[0].pesan}</span>
                <Button
                    type="button"
                    size="sm"
                    variant="outline"
                    onclick={() => gagal.forEach((a) => antreanFoto.ulangi(a))}
                >
                    Coba lagi
                </Button>
                <Button
                    type="button"
                    size="sm"
                    variant="ghost"
                    onclick={() => halaman.forEach((a) => antreanFoto.buang(a))}
                >
                    Buang
                </Button>
            {:else if halaman.some((a) => a.status === 'mengunggah')}
                <span class="text-muted-foreground">Mengunggah…</span>
            {:else}
                <span class="text-kurang-foreground">Menunggu dikirim</span>
            {/if}
        </div>
    {/each}
</div>
