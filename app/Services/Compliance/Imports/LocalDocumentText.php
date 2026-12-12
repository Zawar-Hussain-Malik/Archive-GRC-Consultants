<?php

namespace App\Services\Compliance\Imports;

use DOMDocument;
use DOMXPath;
use Symfony\Component\Process\Process;

class LocalDocumentText
{
    public function __construct(private readonly SafeArchive $archives) {}

    public function extract(string $path, string $extension): array
    {
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        $units = [];
        $bytes = 0;
        if (in_array($extension, ['txt', 'csv'], true)) {
            if (! in_array($mime, ['text/plain', 'text/csv', 'application/csv', 'application/octet-stream'], true)) {
                throw new ImportRejected('The detected file type does not match text.');
            }
            $stream = fopen($path, 'rb');
            $i = 0;
            if (! $stream) {
                throw new ImportRejected('The text file could not be read.');
            }
            try {
                while (($line = fgets($stream, config('imports.max_text_bytes') + 2)) !== false) {
                    if (str_contains($line, "\0") || ! mb_check_encoding($line, 'UTF-8')) {
                        throw new ImportRejected('Only readable UTF-8 text is supported.');
                    }
                    if ($extension === 'csv') {
                        $cells = str_getcsv($line, ',', '"', '');
                        $line = count($cells) >= 2 ? array_shift($cells).': '.implode('; ', $cells) : $line;
                    }
                    $this->append($units, ['locator' => 'line '.(++$i), 'text' => rtrim($line, "\r\n")], $bytes);
                }
            } finally {
                fclose($stream);
            }
        } elseif (in_array($extension, ['docx', 'xlsx'], true)) {
            if (! in_array($mime, ['application/zip', 'application/octet-stream', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'], true)) {
                throw new ImportRejected('This is not a supported Office package.');
            }
            $members = $this->archives->read($path);
            foreach ($members as $name => $body) {
                if (preg_match('/vbaProject|activeX|embeddings\//i', $name)) {
                    throw new ImportRejected('Active or embedded Office content is not supported.');
                }
            }
            if ($extension === 'docx') {
                if (! isset($members['word/document.xml'])) {
                    throw new ImportRejected('The Word document is invalid.');
                }
                $xpath = $this->xml($members['word/document.xml']);
                foreach ($xpath->query('//*[local-name()="tr"]') as $i => $row) {
                    $cells = [];
                    foreach ($xpath->query('./*[local-name()="tc"]', $row) as $cell) {
                        $value = '';
                        foreach ($xpath->query('.//*[local-name()="t"]', $cell) as $node) {
                            $value .= $node->textContent.' ';
                        }
                        $cells[] = trim($value);
                    }
                    if (count($cells) >= 2) {
                        $this->append($units, ['locator' => 'table row '.($i + 1), 'text' => array_shift($cells).': '.implode('; ', $cells)], $bytes);
                    }
                }
                foreach ($xpath->query('//*[local-name()="p" and not(ancestor::*[local-name()="tc"])]') as $i => $paragraph) {
                    $text = '';
                    foreach ($xpath->query('.//*[local-name()="t"]', $paragraph) as $node) {
                        $text .= $node->textContent;
                    }
                    $this->append($units, ['locator' => 'paragraph '.($i + 1), 'text' => $text], $bytes);
                }
            } else {
                if (! isset($members['xl/workbook.xml'])) {
                    throw new ImportRejected('The spreadsheet is invalid.');
                }
                $strings = [];
                if (isset($members['xl/sharedStrings.xml'])) {
                    foreach ($this->xml($members['xl/sharedStrings.xml'])->query('//*[local-name()="si"]') as $node) {
                        $strings[] = $node->textContent;
                    }
                }
                foreach ($members as $name => $body) {
                    if (! preg_match('~^xl/worksheets/sheet[0-9]+\.xml$~', $name)) {
                        continue;
                    }
                    $xpath = $this->xml($body);
                    foreach ($xpath->query('//*[local-name()="row"]') as $row) {
                        $cells = [];
                        $cellBytes = 0;
                        $coords = [];
                        foreach ($xpath->query('./*[local-name()="c"]', $row) as $cell) {
                            // Never execute formulas or use their possibly stale cached values.
                            if ($xpath->query('./*[local-name()="f"]', $cell)->length) {
                                continue;
                            }
                            $value = $xpath->evaluate('string(./*[local-name()="v"])', $cell);
                            if ($cell->getAttribute('t') === 's') {
                                $value = $strings[(int) $value] ?? '';
                            }
                            if ($cell->getAttribute('t') === 'inlineStr') {
                                $value = $xpath->evaluate('string(./*[local-name()="is"])', $cell);
                            }
                            $cellBytes += strlen($value);
                            if ($cellBytes > config('imports.max_text_bytes')) {
                                throw new ImportRejected('The spreadsheet row exceeds text limits.');
                            }
                            $cells[] = $value;
                            $coords[] = $cell->getAttribute('r');
                        }
                        $this->append($units, ['locator' => basename($name).' '.implode(',', $coords), 'text' => count($cells) > 1 ? array_shift($cells).': '.implode('; ', $cells) : implode('', $cells)], $bytes);
                    }
                }
            }
        } elseif ($extension === 'pdf') {
            if ($mime !== 'application/pdf') {
                throw new ImportRejected('The detected file type is not PDF.');
            }
            $text = $this->run([config('imports.pdftotext'), '-layout', '-enc', 'UTF-8', $path, '-']);
            $pages = explode("\f", rtrim($text, "\f"));
            if (count($pages) > config('imports.max_pages')) {
                throw new ImportRejected('The PDF exceeds the page limit.');
            }
            foreach ($pages as $i => $page) {
                $this->append($units, ['locator' => 'page '.($i + 1), 'text' => trim($page)], $bytes);
            }
        } elseif (in_array($extension, ['png', 'jpg', 'jpeg'], true)) {
            if (! in_array($mime, ['image/png', 'image/jpeg'], true)) {
                throw new ImportRejected('The detected file type does not match the image.');
            }
            $size = getimagesize($path);
            if (! $size || $size[0] * $size[1] > 20000000) {
                throw new ImportRejected('The image exceeds the pixel limit.');
            }
            $this->append($units, ['locator' => 'image OCR', 'text' => $this->run([config('imports.tesseract'), $path, 'stdout', '-l', 'eng'])], $bytes);
        } else {
            throw new ImportRejected('Unsupported format. Use PDF, DOCX, XLSX, CSV, UTF-8 TXT, PNG or JPEG. Legacy Office files, nested archives and macro formats require conversion.');
        }
        $bytes = array_sum(array_map(fn ($u) => strlen($u['text']), $units));
        if ($bytes > config('imports.max_text_bytes') || count($units) > config('imports.max_units')) {
            throw new ImportRejected('Extracted text exceeds the review limit.');
        }
        if (! trim(implode('', array_column($units, 'text')))) {
            throw new ImportRejected('No readable text found. Scanned PDFs need a text/OCR export before upload.');
        }

        return $units;
    }

    private function append(array &$units, array $unit, int &$bytes): void
    {
        $bytes += strlen($unit['text']);
        if ($bytes > config('imports.max_text_bytes') || count($units) >= config('imports.max_units')) {
            throw new ImportRejected('Extracted text exceeds safe review limits.');
        }
        $units[] = $unit;
    }

    private function xml(string $xml): DOMXPath
    {
        if (strlen($xml) > config('imports.max_text_bytes')) {
            throw new ImportRejected('The Office XML part exceeds safe parser limits. Split or export it as text.');
        }
        if (preg_match('/<!DOCTYPE|<!ENTITY/i', $xml)) {
            throw new ImportRejected('XML declarations and external entities are not supported.');
        }
        $dom = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        try {
            if (! $dom->loadXML($xml, LIBXML_NONET | LIBXML_COMPACT)) {
                throw new ImportRejected('An Office XML part is unreadable.');
            }
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        return new DOMXPath($dom);
    }

    private function run(array $args): string
    {
        if (! $args[0] || ! is_file($args[0])) {
            throw new ImportRejected('The local PDF/OCR tool is unavailable. Supply a text export or ask your administrator to configure it.');
        }
        $process = new Process($args);
        $process->setTimeout(10);
        $bytes = 0;
        $process->run(function ($type, $output) use (&$bytes): void {
            $bytes += strlen($output);
            if ($bytes > config('imports.max_text_bytes')) {
                throw new ImportRejected('Parser output exceeds the review limit.');
            }
        });
        if (! $process->isSuccessful()) {
            throw new ImportRejected('The local parser could not read this source. Password-protected files must be exported without encryption.');
        }

        return $process->getOutput();
    }
}
