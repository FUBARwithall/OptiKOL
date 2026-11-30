<?php

namespace App\Auth;

use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Cache;

class CachedEloquentUserProvider extends EloquentUserProvider
{
    /**
     * Retrieve a user by their unique identifier with local cache.
     * Caches raw attributes array to avoid PHP serialization/unserialization __PHP_Incomplete_Class issues.
     */
    public function retrieveById($identifier): ?Authenticatable
    {
        $cacheKey = "auth_user_attrs_{$identifier}";

        $attributes = Cache::remember($cacheKey, 3600, function () use ($identifier) {
            $user = parent::retrieveById($identifier);
            return $user ? $user->getAttributes() : null;
        });

        if (! is_array($attributes)) {
            Cache::forget($cacheKey);
            $user = parent::retrieveById($identifier);
            if ($user) {
                Cache::put($cacheKey, $user->getAttributes(), 3600);
            }
            return $user;
        }

        return $this->createModel()->newFromBuilder($attributes);
    }
}

