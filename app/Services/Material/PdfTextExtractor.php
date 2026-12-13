<?php

namespace App\Services\Material;

use App\Exceptions\UnreadableMaterial;
use Smalot\PdfParser\Config;
use Smalot\PdfParser\Parser;
use Throwable;

class PdfTextExtractor
{
    public function __construct(private PdfWordGaps $wordGaps) {}

    /**
     * @return array<int, string> the raw text of each page, keyed by page number (from 1)
     *
     * @throws UnreadableMaterial
     */
    public function extract(string $path): array
    {
        $config = new Config;
        $config->setRetainImageContent(false);
        $config->setDataTmFontInfoHasToBeIncluded(true); // PdfWordGaps needs the fonts

        try {
            $pages = (new Parser([], $config))->parseFile($path)->getPages();
        } catch (Throwable $e) {
            report($e);

            throw UnreadableMaterial::notAReadablePdf();
        }

        $maxPages = config()->integer('groundwork.max_pages');

        if (count($pages) > $maxPages) {
            throw UnreadableMaterial::tooManyPages(count($pages), $maxPages);
        }

        $texts = [];

        foreach (array_values($pages) as $index => $page) {
            try {
                $texts[$index + 1] = $this->wordGaps->repair($page, $page->getText());
            } catch (Throwable $e) {
                // One broken page should not cost the learner the rest of the document.
                report($e);
                $texts[$index + 1] = '';
            }
        }

        return $texts;
    }
}
