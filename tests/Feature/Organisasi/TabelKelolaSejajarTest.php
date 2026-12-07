<?php

namespace Tests\Feature\Organisasi;

use Illuminate\Foundation\Testing\DatabaseTruncation;
use Tests\TestCase;

/**
 * Dua tabel di /kelola/perangkat (Kelas dan Organisasi) harus memakai lebar
 * kolom yang sama supaya tepi kolomnya sejajar saat ditumpuk vertikal.
 */
class TabelKelolaSejajarTest extends TestCase
{
    use DatabaseTruncation;
    use OrganisasiTestSupport;

    private function htmlKelola(): string
    {
        $d = $this->seedPerangkat();

        return $this->actingAs($this->userDari($d['id_admin']))
            ->get(route('perangkat.kelola.index'))
            ->assertOk()
            ->getContent();
    }

    public function test_kedua_tabel_memakai_lebar_kolom_yang_sama(): void
    {
        $html = $this->htmlKelola();

        preg_match_all('/<colgroup>(.*?)<\/colgroup>/s', $html, $cocok);

        $this->assertCount(2, $cocok[1], 'Kedua tabel harus punya <colgroup> agar lebarnya terkendali.');

        $lebar = array_map(function (string $isi): array {
            preg_match_all('/width:\s*([\d.]+%)/i', $isi, $m);

            return $m[1];
        }, $cocok[1]);

        $this->assertSame(
            $lebar[0],
            $lebar[1],
            'Lebar kolom tabel Kelas dan tabel Organisasi harus identik.'
        );

        $this->assertCount(4, $lebar[0], 'Harus ada empat kolom yang lebarnya ditetapkan.');
    }

    public function test_tabel_memakai_tata_letak_tetap(): void
    {
        $html = $this->htmlKelola();

        $this->assertMatchesRegularExpression(
            '/\.tabel-sejajar\s*\{[^}]*table-layout\s*:\s*fixed/',
            $html,
            'Tabel butuh table-layout:fixed agar lebar kolom mengikuti colgroup, bukan panjang isi.'
        );
    }
}
