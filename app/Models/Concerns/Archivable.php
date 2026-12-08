<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

trait Archivable
{
    protected static function bootArchivable(): void
    {
        static::addGlobalScope('archived', function (Builder $query) {
            $query->where($query->getModel()->getTable().'.archived', 0);
        });
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where($query->getModel()->getTable().'.archived', 0);
    }

    public function scopeWithArchived(Builder $query): Builder
    {
        return $query->withoutGlobalScope('archived');
    }
}
