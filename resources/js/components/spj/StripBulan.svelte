<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import { dashboard } from '@/routes';
    import { Button } from '@/components/ui/button';
    import { namaBulan, rupiah } from '@/types';

    let {
        bulan,
        menunggakPerBulan,
        pdfBelumPerBulan,
        menunggakPerSekolah,
        pdfBelumPerSekolah,
        anggaranPerBulan,
        sekolah,
    }: {
        bulan: string;
        menunggakPerBulan: Record<string, number>;
        pdfBelumPerBulan: Record<string, boolean>;
        menunggakPerSekolah: Record<string, Record<string, number>>;
        pdfBelumPerSekolah: Record<string, Record<string, boolean>>;
        anggaranPerBulan: Record<string, Record<string, number>>;
        sekolah: { id: number; nama: string }[];
    } = $props();

    // Mode hitung: klik bulan menandai, bukan pindah halaman, lalu anggarannya dijumlahkan.
    let menghitung = $state(false);
    let terpilih = $state<number[]>([]);

    function ubahMode(): void {
        menghitung = !menghitung;
        terpilih = [];
    }

    function tandai(n: number): void {
        terpilih = terpilih.includes(n)
            ? terpilih.filter((b) => b !== n)
            : [...terpilih, n].sort((a, b) => a - b);
    }

    const perSekolah = $derived(
        sekolah.map((s) => ({
            nama: s.nama,
            jumlah: terpilih.reduce(
                (total, n) => total + (anggaranPerBulan[s.id]?.[n] ?? 0),
                0,
            ),
        })),
    );
    const jumlahTerpilih = $derived(
        perSekolah.reduce((total, s) => total + s.jumlah, 0),
    );

    const tahun = $derived(Number(bulan.slice(0, 4)));
    const nomor = $derived(Number(bulan.slice(5, 7)));

    const sekarang = new Date();
    const tahunIni = sekarang.getFullYear();
    const bulanIni = sekarang.getMonth() + 1;

    type Keadaan = { catatan: string; garis: string; teks: string };

    function keadaan(n: number, tunggak: number, pdfBelum: boolean): Keadaan {
        const sudahTiba =
            tahun < tahunIni || (tahun === tahunIni && n <= bulanIni);

        if (pdfBelum) {
            return {
                catatan: 'PDF belum',
                garis: 'bg-belum-foreground',
                teks: 'text-belum-foreground',
            };
        }

        if (tunggak > 0) {
            return {
                catatan: `${tunggak} belum`,
                garis: sudahTiba ? 'bg-kurang-foreground' : 'bg-input',
                teks: sudahTiba
                    ? 'text-kurang-foreground'
                    : 'text-muted-foreground',
            };
        }

        return sudahTiba
            ? {
                  catatan: 'Lengkap',
                  garis: 'bg-selesai-foreground',
                  teks: 'text-selesai-foreground',
              }
            : { catatan: '–', garis: 'bg-input', teks: 'text-muted-foreground' };
    }

    // Garis atas tetap gabungan (keadaan terburuk); teksnya dirinci per sekolah.
    const gabungan = (n: number): Keadaan =>
        keadaan(n, menunggakPerBulan[n] ?? 0, pdfBelumPerBulan[n] ?? false);

    // Label sekolah = kata pertama namanya (SMP, MI); nama lengkap bila dua sekolah berawalan sama.
    const awal = (nama: string): string => nama.split(' ')[0];
    const label = (nama: string): string =>
        sekolah.filter((s) => awal(s.nama) === awal(nama)).length > 1
            ? nama
            : awal(nama);

    const rincian = (n: number): { id: number; keadaan: Keadaan }[] =>
        sekolah.map((s) => ({
            id: s.id,
            keadaan: keadaan(
                n,
                menunggakPerSekolah[s.id]?.[n] ?? 0,
                pdfBelumPerSekolah[s.id]?.[n] ?? false,
            ),
        }));

    function judul(nama: string, n: number): string {
        const catatan = sekolah
            .map((s) => {
                const tunggak = menunggakPerSekolah[s.id]?.[n] ?? 0;
                const isi = [
                    pdfBelumPerSekolah[s.id]?.[n] ? 'PDF belum diunggah' : null,
                    tunggak > 0 ? `${tunggak} kegiatan belum selesai` : null,
                ].filter(Boolean);

                return isi.length > 0 ? `${s.nama} ${isi.join(', ')}` : null;
            })
            .filter(Boolean);

        return catatan.length > 0 ? `${nama}: ${catatan.join('; ')}` : nama;
    }
</script>

{#snippet isi(nama: string, n: number)}
    {@const k = gabungan(n)}
    <span class={`h-1 rounded-full ${k.garis}`}></span>
    <span class="flex items-center gap-1 text-sm font-medium">
        {nama.slice(0, 3)}
        {#if n === bulanIni && tahun === tahunIni}
            <span class="size-1.5 rounded-full bg-foreground"></span>
        {/if}
    </span>
    {#if sekolah.length > 1}
        {#each rincian(n) as r (r.id)}
            <span class={`text-xs whitespace-nowrap tabular-nums ${r.keadaan.teks}`}>
                {r.keadaan.catatan}
            </span>
        {/each}
    {:else}
        <span class={`text-xs whitespace-nowrap tabular-nums ${k.teks}`}>
            {k.catatan}
        </span>
    {/if}
{/snippet}

<!-- Label sekolah sekali di kiri; barisnya sejajar dengan baris status di tiap bulan. -->
{#snippet labelSekolah(kelas: string)}
    <div aria-hidden="true" class={`grid content-start gap-1 py-2 pl-2 ${kelas}`}>
        <span class="h-1"></span>
        <span class="text-sm">&nbsp;</span>
        {#each sekolah as s (s.id)}
            <span class="text-xs font-medium whitespace-nowrap text-muted-foreground">
                {label(s.nama)}
            </span>
        {/each}
    </div>
{/snippet}

<div class="hidden gap-2 md:grid">
    <div class="flex justify-end">
        <Button
            type="button"
            size="sm"
            variant={menghitung ? 'default' : 'outline'}
            aria-pressed={menghitung}
            onclick={ubahMode}
        >
            {menghitung ? 'Selesai menghitung' : 'Hitung beberapa bulan'}
        </Button>
    </div>

    <nav
        aria-label="Pilih bulan"
        class={[
            'grid gap-1 rounded-xl bg-accent p-1',
            sekolah.length > 1
                ? 'grid-cols-[auto_repeat(6,minmax(0,1fr))] lg:grid-cols-[auto_repeat(12,minmax(0,1fr))]'
                : 'grid-cols-6 lg:grid-cols-12',
        ]}
    >
        {#each namaBulan as nama, i (nama)}
            {@const n = i + 1}
            {#if sekolah.length > 1 && i % 6 === 0}
                {@render labelSekolah(i === 0 ? '' : 'lg:hidden')}
            {/if}
            {#if menghitung}
                <button
                    type="button"
                    aria-pressed={terpilih.includes(n)}
                    aria-label={judul(nama, n)}
                    title={judul(nama, n)}
                    class={[
                        'grid gap-1 rounded-md p-2 text-left transition-[background-color,transform] duration-150 ease-tenang active:scale-[0.98] focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none',
                        terpilih.includes(n)
                            ? 'bg-card shadow-xs ring-2 ring-primary'
                            : 'hover:bg-card/60',
                    ]}
                    onclick={() => tandai(n)}
                >
                    {@render isi(nama, n)}
                </button>
            {:else}
                <Link
                    href={dashboard({
                        query: {
                            bulan: `${tahun}-${String(n).padStart(2, '0')}`,
                        },
                    })}
                    aria-current={n === nomor ? 'date' : undefined}
                    aria-label={judul(nama, n)}
                    title={judul(nama, n)}
                    class={[
                        'grid gap-1 rounded-md p-2 transition-[background-color,transform] duration-150 ease-tenang active:scale-[0.98] focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none',
                        n === nomor ? 'bg-card shadow-xs' : 'hover:bg-card/60',
                    ]}
                >
                    {@render isi(nama, n)}
                </Link>
            {/if}
        {/each}
    </nav>

    {#if menghitung}
        <div
            aria-live="polite"
            class="flex flex-wrap items-center justify-between gap-x-6 gap-y-2 rounded-xl border bg-card px-4 py-3"
        >
            {#if terpilih.length === 0}
                <p class="text-sm text-muted-foreground">
                    Klik beberapa bulan untuk menjumlahkan anggarannya.
                </p>
            {:else}
                <div class="grid gap-0.5">
                    <p class="text-sm text-muted-foreground">
                        Anggaran {terpilih
                            .map((n) => namaBulan[n - 1])
                            .join(', ')}
                        {tahun}
                    </p>
                    {#if perSekolah.length > 1}
                        <p class="text-meta text-muted-foreground tabular-nums">
                            {perSekolah
                                .map((s) => `${s.nama}: Rp ${rupiah(s.jumlah)}`)
                                .join(' · ')}
                        </p>
                    {/if}
                </div>
                <div class="flex items-center gap-3">
                    <strong class="text-lg font-semibold tabular-nums">
                        Rp {rupiah(jumlahTerpilih)}
                    </strong>
                    <Button
                        type="button"
                        size="sm"
                        variant="ghost"
                        onclick={() => (terpilih = [])}
                    >
                        Kosongkan
                    </Button>
                </div>
            {/if}
        </div>
    {/if}
</div>
