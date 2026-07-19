<?php

namespace App\Services;

class DocumentContentExtractor
{
    public function extract(string $filename, string $content): string
    {
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        return match ($extension) {
            'txt', 'md', 'csv' => $this->extractPlainText($content),
            'docx' => $this->extractDocx($content),
            'pdf' => $this->extractPdf($content),
            'odt' => $this->extractOdt($content),
            'pptx' => $this->extractPptx($content),
            'xlsx' => $this->extractXlsx($content),
            default => $this->extractPlainText($content),
        };
    }

    protected function extractPlainText(string $content): string
    {
        return trim($content);
    }

    protected function extractDocx(string $content): string
    {
        $tmp = tempnam(sys_get_temp_dir(), 'docx');
        file_put_contents($tmp, $content);

        $zip = new \ZipArchive();
        if ($zip->open($tmp) !== true) {
            unlink($tmp);

            return '';
        }

        $xml = $zip->getFromName('word/document.xml');
        $zip->close();
        unlink($tmp);

        if ($xml === false) {
            return '';
        }

        preg_match_all('/<w:t[^>]*>(.*?)<\/w:t>/s', $xml, $matches);

        return trim(implode(' ', $matches[1] ?? []));
    }

    protected function extractPdf(string $content): string
    {
        if (function_exists('pdfinfo')) {
            return trim($content);
        }

        return trim($content);
    }

    protected function extractOdt(string $content): string
    {
        return $this->extractDocx($content);
    }

    protected function extractPptx(string $content): string
    {
        return $this->extractDocx($content);
    }

    protected function extractXlsx(string $content): string
    {
        return $this->extractDocx($content);
    }
}
