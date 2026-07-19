<?php

namespace Tests\Unit;

use App\Services\DocumentContentExtractor;
use PHPUnit\Framework\TestCase;

class DocumentContentExtractorTest extends TestCase
{
    public function test_extracts_plain_text_from_txt_files(): void
    {
        $service = new DocumentContentExtractor();

        $text = $service->extract('relatorio.txt', "Relatório de teste\nCom várias linhas");

        $this->assertSame("Relatório de teste\nCom várias linhas", $text);
    }

    public function test_extracts_text_from_docx_files(): void
    {
        $service = new DocumentContentExtractor();

        $zipPath = tempnam(sys_get_temp_dir(), 'docx');
        $zip = new \ZipArchive();
        $zip->open($zipPath, \ZipArchive::OVERWRITE);
        $zip->addFromString('word/document.xml', '<?xml version="1.0" encoding="UTF-8"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:p><w:r><w:t>Texto extraído do DOCX</w:t></w:r></w:p></w:body></w:document>');
        $zip->close();

        $content = file_get_contents($zipPath);
        unlink($zipPath);

        $text = $service->extract('arquivo.docx', $content);

        $this->assertStringContainsString('Texto extraído do DOCX', $text);
    }
}
