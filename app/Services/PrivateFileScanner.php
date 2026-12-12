<?php

namespace App\Services;

use Symfony\Component\Process\Process;
use Throwable;

class PrivateFileScanner
{
    public function scan(string $path): array
    {
        $stream = fopen($path, 'rb');
        if (! $stream) {
            return ['status' => 'error', 'message' => 'The private file could not be read.'];
        }
        $tail = '';
        try {
            while (! feof($stream)) {
                $chunk = $tail.fread($stream, 65536);
                if (str_contains($chunk, 'EICAR-STANDARD-ANTIVIRUS-TEST-FILE')) {
                    return ['status' => 'failed', 'message' => 'Known antivirus test signature detected.'];
                }
                $tail = substr($chunk, -64);
            }
        } finally {
            fclose($stream);
        }
        if (! config('documents.scanner_path')) {
            return ['status' => 'unavailable', 'message' => 'No local malware scanner is configured.'];
        }
        try {
            $process = new Process([config('documents.scanner_path'), '--no-summary', $path]);
            $process->setTimeout(15);
            $process->disableOutput();
            $process->run();

            return match ($process->getExitCode()) {
                0 => ['status' => 'passed', 'message' => 'No malware detected.'],
                1 => ['status' => 'failed', 'message' => 'Malware detected.'],
                default => ['status' => 'error', 'message' => 'The malware scan could not be completed.'],
            };
        } catch (Throwable) {
            return ['status' => 'error', 'message' => 'The malware scanner could not be started.'];
        }
    }
}
