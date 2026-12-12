<?php

namespace App\Services\Compliance\Imports;

use ZipArchive;

class SafeArchive
{
    /** Never extract paths supplied by an archive onto disk. Inspect every member before reading any. */
    public function read(string $path): array
    {
        if (! class_exists(ZipArchive::class)) {
            throw new ImportRejected('ZIP support is unavailable; enable the PHP zip extension.');
        }
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            throw new ImportRejected('The archive is invalid or unreadable.');
        }
        try {
            if ($zip->numFiles > config('imports.max_members')) {
                throw new ImportRejected('The archive has too many entries.');
            }
            $total = 0;
            $entries = [];
            $names = [];
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                $name = $stat['name'];
                if (strlen($name) > 500 || preg_match('/[\x00-\x1f\\\\:]/', $name) || str_starts_with($name, '/') || in_array('..', explode('/', $name), true) || isset($names[strtolower($name)])) {
                    throw new ImportRejected('The archive contains unsafe or duplicate paths.');
                }
                $names[strtolower($name)] = true;
                $opsys = 0;
                $attributes = 0;
                $zip->getExternalAttributesIndex($i, $opsys, $attributes);
                $type = ($attributes >> 16) & 0170000;
                if ($opsys === ZipArchive::OPSYS_UNIX && ! in_array($type, [0, 0100000, 0040000], true)) {
                    throw new ImportRejected('Archive links and special files are not permitted.');
                }
                if (($stat['encryption_method'] ?? 0) !== 0) {
                    throw new ImportRejected('Encrypted archive entries are not supported.');
                }
                $total += $stat['size'];
                if ($stat['size'] > config('imports.max_member_bytes') || $total > config('imports.max_expanded_bytes') || ($stat['size'] / max(1, $stat['comp_size'])) > config('imports.max_ratio')) {
                    throw new ImportRejected('The archive exceeds safe expansion limits.');
                }
                if (! str_ends_with($name, '/')) {
                    $entries[$i] = $stat;
                }
            }
            $result = [];
            foreach ($entries as $i => $stat) {
                $body = $zip->getFromIndex($i, config('imports.max_member_bytes') + 1);
                if ($body === false || strlen($body) !== $stat['size'] || hash('crc32b', $body) !== sprintf('%08x', $stat['crc'])) {
                    throw new ImportRejected('An archive entry could not be verified.');
                }
                $result[$stat['name']] = $body;
            }

            return $result;
        } finally {
            $zip->close();
        }
    }
}
