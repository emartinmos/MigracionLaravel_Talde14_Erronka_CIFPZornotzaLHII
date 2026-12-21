<?php

namespace App\Services;

use App\Enums\EgoeraArtikulua;
use App\Enums\EgoeraErreklamazioa;
use App\Models\Artikulua;
use App\Models\Erreklamazioa;
use Illuminate\Support\Collection;

class ErreklamazioaMatchingService
{
    /**
     * Erreklamazio batekiko bateragarriak diren biltegiko artikuluak bilatzen ditu.
     *
     * @param  Collection<int, Artikulua>  $artikuluak
     * @return Collection<int, Artikulua>
     */
    public function bilatuBateragarriak(Erreklamazioa $erreklamazioa, Collection $artikuluak): Collection
    {
        $hitzak = $this->ateraHitzak((string) $erreklamazioa->deskribapen_bilatua);
        if ($hitzak === []) {
            return collect();
        }

        return $artikuluak->filter(function (Artikulua $artikulua) use ($hitzak): bool {
            if ($artikulua->egoera !== EgoeraArtikulua::AURKITUA) {
                return false;
            }

            return $this->batDator($hitzak, $artikulua);
        })->values();
    }

    /**
     * Artikulu berri batekiko bat datozen erreklamazio irekiak itzultzen ditu.
     *
     * @return Collection<int, Erreklamazioa>
     */
    public function bilatuErreklamazioBateragarriak(Artikulua $artikulua): Collection
    {
        if ($artikulua->egoera !== EgoeraArtikulua::AURKITUA) {
            return collect();
        }

        $irekiak = Erreklamazioa::with(['hartzailea.jabea', 'kategoria'])
            ->where('errek_egoera', EgoeraErreklamazioa::IREKITA->value)
            ->orderByDesc('erreklamazio_data')
            ->get();

        return $irekiak->filter(function (Erreklamazioa $err) use ($artikulua): bool {
            $hitzak = $this->ateraHitzak((string) $err->deskribapen_bilatua);

            return $hitzak !== [] && $this->batDator($hitzak, $artikulua);
        })->values();
    }

    /**
     * @return array<int, string>
     */
    public function ateraHitzak(string $testua): array
    {
        $garbia = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', mb_strtolower($testua)) ?? '';
        $zatiak = preg_split('/\s+/u', trim($garbia)) ?: [];

        return array_values(array_unique(array_filter(
            $zatiak,
            static fn (string $h): bool => mb_strlen($h) >= 4
        )));
    }

    /**
     * @param  array<int, string>  $hitzak
     */
    private function batDator(array $hitzak, Artikulua $artikulua): bool
    {
        $izenburua = (string) ($artikulua->a_izena ?? '');
        $desk = (string) ($artikulua->a_deskribapena ?? '');
        if ($desk === '—') {
            $desk = '';
        }

        $testuArtikulua = mb_strtolower(trim($izenburua.' '.$desk));
        if ($testuArtikulua === '') {
            return false;
        }

        foreach ($hitzak as $hitza) {
            if (mb_strpos($testuArtikulua, $hitza) !== false) {
                return true;
            }
        }

        return false;
    }
}
