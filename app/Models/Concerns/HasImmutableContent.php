<?php

namespace App\Models\Concerns;

use LogicException;

trait HasImmutableContent
{
    protected static function bootHasImmutableContent(): void
    {
        static::updating(fn () => throw new LogicException('Approved baseline records cannot be edited in place.'));
        static::deleting(fn () => throw new LogicException('Approved baselines require an authorised retention/disposal workflow.'));
    }
}
