<?php

namespace App\Tenancy;

use RuntimeException;

class MissingTenantException extends RuntimeException
{
    public static function forModel(string $model): self
    {
        return new self("Cannot create [{$model}] without an active factory (tenant) context.");
    }

    public static function mismatch(string $model): self
    {
        return new self("Refusing to write [{$model}] belonging to another factory (tenant).");
    }
}
