<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use LogicException;

trait IsPortfolioSingleton
{
    protected static function bootIsPortfolioSingleton(): void
    {
        static::saving(function ($model): void {
            if ($model->getKey() === null && !$model->exists) {
                $model->setAttribute($model->getKeyName(), 1);
            }
            if ((int) $model->getKey() !== 1 || ($model->exists && $model->isDirty($model->getKeyName()))) {
                throw new LogicException('Portfolio singleton must retain ID 1.');
            }
        });
        static::deleting(function (): void {
            throw new LogicException('Portfolio singleton cannot be deleted.');
        });
    }
}
