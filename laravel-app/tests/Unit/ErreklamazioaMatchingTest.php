<?php

namespace Tests\Unit;

use App\Enums\EgoeraArtikulua;
use App\Models\Artikulua;
use App\Models\Erreklamazioa;
use App\Services\ErreklamazioaMatchingService;
use PHPUnit\Framework\TestCase as PhpUnitTestCase;

class ErreklamazioaMatchingTest extends PhpUnitTestCase
{
    public function test_matches_words_with_at_least_4_unicode_chars_only_on_in_stock_items(): void
    {
        $service = new ErreklamazioaMatchingService();

        $err = new Erreklamazioa([
            'deskribapen_bilatua' => 'Una kartera de piel, azul (con tarjetas)',
        ]);

        $a1 = new Artikulua([
            'id_artikulua' => 'G-001-26',
            'a_izena' => 'Kartera oria',
            'a_deskribapena' => 'Larruzkoa',
            'egoera' => EgoeraArtikulua::AURKITUA->value,
        ]);

        $a2 = new Artikulua([
            'id_artikulua' => 'G-002-26',
            'a_izena' => 'Kartera itzulita',
            'a_deskribapena' => 'Jabeak jaso du',
            'egoera' => EgoeraArtikulua::BUELTATUA->value,
        ]);

        $a3 = new Artikulua([
            'id_artikulua' => 'G-003-26',
            'a_izena' => 'Giltzak',
            'a_deskribapena' => 'Etxeko giltzak',
            'egoera' => EgoeraArtikulua::AURKITUA->value,
        ]);

        $matches = $service->bilatuBateragarriak($err, collect([$a1, $a2, $a3]));

        $this->assertCount(1, $matches);
        $this->assertSame('G-001-26', $matches->first()->id_artikulua);
    }

    public function test_ignores_short_words_under_4_characters(): void
    {
        $service = new ErreklamazioaMatchingService();
        $hitzak = $service->ateraHitzak('el de la un con dos');

        $this->assertSame([], $hitzak);
    }
}
