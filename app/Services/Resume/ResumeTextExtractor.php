<?php

namespace App\Services\Resume;

use RuntimeException;
use Smalot\PdfParser\Parser as PdfParser;
use ZipArchive;

/**
 * Plain-text extraction (thesis Process 2.0). PdfPig -> smalot/pdfparser,
 * OpenXML SDK -> ZipArchive + word/document.xml.
 */
class ResumeTextExtractor
{
    public const MIN_TEXT_LENGTH = 40;

    public function extract(string $absolutePath, string $extension): string
    {
        $text = match (strtolower($extension)) {
            'pdf' => $this->fromPdf($absolutePath),
            'docx' => $this->fromDocx($absolutePath),
            default => throw new RuntimeException('Only text-based PDF and DOCX resumes are supported.'),
        };

        $text = $this->normalize($text);

        if (mb_strlen($text) < self::MIN_TEXT_LENGTH) {
            throw new RuntimeException('No readable text was found. Scanned or image-only resumes are not supported (no OCR).');
        }

        return $text;
    }

    private function fromPdf(string $path): string
    {
        try {
            return (new PdfParser)->parseFile($path)->getText();
        } catch (\Throwable $e) {
            throw new RuntimeException('The PDF could not be read: '.$e->getMessage(), 0, $e);
        }
    }

    private function fromDocx(string $path): string
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new RuntimeException('The DOCX file could not be opened.');
        }
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();

        if ($xml === false) {
            throw new RuntimeException('The DOCX file has no document body.');
        }

        // Drop content that is not visible text: drawing positions/alignment, field codes, deleted
        // revisions and the duplicate copy of text boxes kept for older Word versions (mc:Fallback).
        $xml = preg_replace([
            '~<mc:Fallback\b.*?</mc:Fallback>~s',
            '~<(wp:posOffset|wp:align|wp14:pctWidth|wp14:pctHeight|w:instrText|w:delText)\b[^>]*>.*?</\1>~s',
        ], '', $xml) ?? $xml;
        // Paragraph, line-break and tab markers become whitespace before tags are stripped.
        $xml = preg_replace(['~</w:p>~', '~<w:br[^>]*/>~', '~<w:tab[^>]*/>~'], ["\n", "\n", "\t"], $xml);

        return html_entity_decode(strip_tags($xml), ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    private function normalize(string $text): string
    {
        $text = str_replace(["\r\n", "\r", "\u{00A0}"], ["\n", "\n", ' '], $text);
        $text = preg_replace('/[^\P{C}\n\t]/u', '', $text) ?? $text;
        $text = preg_replace('/[ \t]+/', ' ', $text);
        $text = preg_replace("/\n{3,}/", "\n\n", $text);

        return trim($text);
    }
}
