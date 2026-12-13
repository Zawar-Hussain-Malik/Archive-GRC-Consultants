<?php

namespace App\Services\Compliance\Evidence;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use ZipArchive;

class EvidenceFile
{
    public function inspect(UploadedFile $file): array
    {
        $pairs = ['pdf' => ['application/pdf'], 'txt' => ['text/plain'], 'csv' => ['text/plain', 'text/csv', 'application/csv'], 'png' => ['image/png'], 'jpg' => ['image/jpeg'], 'jpeg' => ['image/jpeg'], 'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'], 'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip']];
        $extension = strtolower($file->getClientOriginalExtension());
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file->getPathname());
        if (! in_array($mime, $pairs[$extension] ?? [], true) || $file->getSize() < 1) {
            $this->reject('File contents must match a supported PDF, Office, CSV, text or image extension. Empty files are not evidence.');
        }
        if (in_array($extension, ['docx', 'xlsx'], true)) {
            $this->office($file->getPathname(), $extension);
        }
        $original = basename(str_replace('\\', '/', $file->getClientOriginalName()));
        $stem = mb_substr($original, 0, -mb_strlen($file->getClientOriginalExtension()) - 1);
        $stem = preg_replace('/[\p{Cc}\p{Cf}]/u', '_', $stem) ?? 'evidence';
        $stem = trim(mb_substr($stem, 0, 190), " .\t\n\r\0\x0B");

        return [$mime, ($stem === '' ? 'evidence' : $stem).'.'.$extension];
    }

    private function reject(string $message): never
    {
        throw ValidationException::withMessages(['document' => $message]);
    }

    private function office(string $path, string $extension): void
    {
        if (! class_exists(ZipArchive::class)) {
            $this->reject('Local ZIP support is required to validate Office package structure.');
        }
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            $this->reject('Office package cannot be read.');
        }
        try {
            if ($zip->numFiles > 2000) {
                $this->reject('Office package contains too many entries.');
            }
            $names = [];
            $total = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                if (! $stat) {
                    $this->reject('Office package directory is unreadable.');
                }
                $name = $stat['name'];
                if (strlen($name) > 500 || preg_match('/[\x00-\x1f\\\\:]/', $name) || str_starts_with($name, '/') || in_array('..', explode('/', $name), true) || isset($names[strtolower($name)])) {
                    $this->reject('Office package contains unsafe or duplicate entries.');
                }
                $names[strtolower($name)] = true;
                $opsys = 0;
                $attributes = 0;
                $zip->getExternalAttributesIndex($i, $opsys, $attributes);
                if ($opsys === ZipArchive::OPSYS_UNIX && ! in_array(($attributes >> 16) & 0170000, [0, 0100000, 0040000], true)) {
                    $this->reject('Office package links and special files are not permitted.');
                }
                $total += $stat['size'];
                if (($stat['encryption_method'] ?? 0) !== 0 || $stat['size'] > 20 * 1024 * 1024 || $total > 100 * 1024 * 1024 || $stat['size'] / max(1, $stat['comp_size']) > 200) {
                    $this->reject('Office package exceeds supported encrypted/expansion limits.');
                }
            }
            $main = $extension === 'docx' ? 'word/document.xml' : 'xl/workbook.xml';
            $type = $extension === 'docx' ? 'application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml' : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml';
            if ($zip->locateName($main) === false) {
                $this->reject('Office package does not match its document extension.');
            }
            $types = $this->metadata($zip, '[Content_Types].xml');
            $xpath = new \DOMXPath($types);
            $xpath->registerNamespace('ct', 'http://schemas.openxmlformats.org/package/2006/content-types');
            $overrides = $xpath->query('/ct:Types/ct:Override[@PartName="/'.$main.'"]');
            if ($overrides->length !== 1 || $overrides->item(0)->getAttribute('ContentType') !== $type) {
                $this->reject('Office package content types do not match its document extension.');
            }
            $relationships = $this->metadata($zip, '_rels/.rels');
            $xpath = new \DOMXPath($relationships);
            $xpath->registerNamespace('r', 'http://schemas.openxmlformats.org/package/2006/relationships');
            $relationships = $xpath->query('/r:Relationships/r:Relationship');
            $matches = 0;
            foreach ($relationships as $rel) {
                if (in_array($rel->getAttribute('Type'), ['http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument', 'http://purl.oclc.org/ooxml/officeDocument/relationships/officeDocument'], true)) {
                    if (ltrim($rel->getAttribute('Target'), '/') !== $main || $rel->getAttribute('TargetMode') === 'External') {
                        $this->reject('Office package has an invalid main-document relationship.');
                    }
                    $matches++;
                }
            }
            if ($matches !== 1) {
                $this->reject('Office package needs one valid main-document relationship.');
            }
        } finally {
            $zip->close();
        }
    }

    private function metadata(ZipArchive $zip, string $name): \DOMDocument
    {
        $stat = $zip->statName($name);
        if (! $stat || $stat['size'] < 1 || $stat['size'] > 262144) {
            $this->reject('Office package metadata is missing or exceeds the local limit.');
        }
        $body = $zip->getFromName($name, 262145);
        if ($body === false || strlen($body) !== $stat['size'] || hash('crc32b', $body) !== sprintf('%08x', $stat['crc']) || preg_match('/<!DOCTYPE|<!ENTITY/i', $body)) {
            $this->reject('Office package metadata is unsafe or unreadable.');
        }
        $xml = new \DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $loaded = false;
        try {
            $loaded = $xml->loadXML($body, LIBXML_NONET);
        } catch (\ValueError) {
            $loaded = false;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
        if (! $loaded || $xml->doctype) {
            $this->reject('Office package metadata is not valid XML.');
        }

        return $xml;
    }
}
