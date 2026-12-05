<?php

namespace App\Livewire\Concerns;

use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Livewire actions all share one HTTP endpoint, so route middleware cannot
 * limit them individually. This limits per action and per client.
 */
trait ThrottlesActions
{
    protected function throttle(string $action, int $maxAttempts, int $decaySeconds = 60, string $errorKey = 'throttle'): void
    {
        $key = 'livewire:'.$action.':'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
            throw ValidationException::withMessages([
                $errorKey => __('common.errors.slow_down', ['seconds' => RateLimiter::availableIn($key)]),
            ]);
        }

        RateLimiter::hit($key, $decaySeconds);
    }
}
