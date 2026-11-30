<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

trait ScopesCurrentSite
{
    protected static function bootScopesCurrentSite(): void
    {
        static::addGlobalScope('current_site', function (Builder $query) {
            $user = auth()->user();
            if ($user) {
                $siteId = $user->activeSiteId();
                static::restrictToPartner($query, $siteId ? [$siteId] : []);
            }
        });
    }
}
