<?php

namespace App\Services\Compliance\Imports;

/** Controlled client-facing message; infrastructure exceptions must never be exposed. */
class ImportRejected extends \RuntimeException {}
