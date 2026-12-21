<?php

namespace App\Services;

use App\Enums\EgoeraArtikulua;
use App\Models\Artikulua;
use DOMDocument;
use DOMElement;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;

class XmlImportService
{
    public function __construct(
        private readonly XmlExportService $xmlExportService,
    ) {}

    /**
     * XML edukia irakurri eta existitzen diren artikuluen egoera eguneratzen du (XXE babesarekin).
     *
     * @return array{eguneratuak: int, saltaturak: int, mezuak: array<int, string>}
     */
    public function inportatuEdukia(string $xmlContent): array
    {
        $eguneratuak = 0;
        $saltaturak = 0;
        $mezuak = [];

        if (preg_match('/<!\s*DOCTYPE/i', $xmlContent) || preg_match('/<!\s*ENTITY/i', $xmlContent)) {
            return [
                'eguneratuak' => 0,
                'saltaturak' => 1,
                'mezuak' => ['ERROREA: DOCTYPE / ENTITY deklarazioak debekatuta daude segurtasunagatik (XXE).'],
            ];
        }

        $previousErrors = libxml_use_internal_errors(true);

        try {
            $dom = new DOMDocument('1.0', 'UTF-8');
            $loaded = $dom->loadXML($xmlContent, LIBXML_NONET | LIBXML_NOCDATA);
            if (! $loaded) {
                $errors = array_map(static fn ($e) => trim($e->message), libxml_get_errors());
                libxml_clear_errors();

                return [
                    'eguneratuak' => 0,
                    'saltaturak' => 1,
                    'mezuak' => ['ERROREA: XML formatu baliogabea — '.implode('; ', $errors)],
                ];
            }

            $nodes = $dom->getElementsByTagName('artikulua');
            $existingIds = Artikulua::pluck('id_artikulua')->flip();

            for ($i = 0; $i < $nodes->length; $i++) {
                $el = $nodes->item($i);
                if (! $el instanceof DOMElement) {
                    continue;
                }

                $id = $this->testua($el, 'id');
                $xmlEgoera = $this->testua($el, 'egoera');

                if ($id === '') {
                    $saltaturak++;
                    $mezuak[] = "Saltatu: ID hutsa [{$i}]";

                    continue;
                }

                if (! $existingIds->has($id)) {
                    $saltaturak++;
                    $mezuak[] = "Saltatu (ez da existitzen): {$id}";

                    continue;
                }

                $dbEgoera = EgoeraArtikulua::fromXml($xmlEgoera);
                if ($dbEgoera === null) {
                    $saltaturak++;
                    $mezuak[] = "Saltatu (egoera ezezaguna): {$id} → {$xmlEgoera}";

                    continue;
                }

                try {
                    $artikulua = Artikulua::find($id);
                    if ($artikulua && $artikulua->egoera === $dbEgoera) {
                        $eguneratuak++;
                        $mezuak[] = "OK (aldaketarik ez): {$id} → {$dbEgoera->value}";

                        continue;
                    }

                    Artikulua::where('id_artikulua', $id)->update(['egoera' => $dbEgoera->value]);
                    $eguneratuak++;
                    $mezuak[] = "OK: {$id} → {$dbEgoera->value}";
                } catch (QueryException $e) {
                    $saltaturak++;
                    $msg = $e->errorInfo[2] ?? $e->getMessage();
                    $mezuak[] = "HUTS DB-n ({$id}): {$msg}";
                    Log::warning("XmlImportService: DB errorea {$id} — {$msg}");
                }
            }

            if ($eguneratuak > 0) {
                $this->xmlExportService->exportatu();
            }
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousErrors);
        }

        return [
            'eguneratuak' => $eguneratuak,
            'saltaturak' => $saltaturak,
            'mezuak' => $mezuak,
        ];
    }

    private function testua(DOMElement $el, string $tag): string
    {
        $list = $el->getElementsByTagName($tag);
        if ($list->length === 0) {
            return '';
        }

        return trim((string) $list->item(0)?->textContent);
    }
}
