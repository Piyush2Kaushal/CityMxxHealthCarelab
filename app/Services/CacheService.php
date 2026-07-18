<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

/**
 * The public API caches aggressively. Every admin write funnels through
 * here so a saved change is visible on the live site immediately — no
 * "why isn't my edit showing" support tickets.
 */
class CacheService
{
    private const KEYS = [
        'public.bootstrap',
        'public.tests.all',
        'public.categories',
        'public.specialties',
        'public.gallery',
        'public.coupons',
        'public.working_hours',
        'public.page.home',
        'public.page.about',
        'public.page.service',
        'public.page.contact',
        'public.page.global',
        'public.faqs.home',
        'public.faqs.about',
        'public.faqs.service',
        'public.faqs.contact',
        'settings.all',
    ];

    public static function flushPublic(): void
    {
        foreach (self::KEYS as $key) {
            Cache::forget($key);
        }
    }

    public static function forget(string ...$keys): void
    {
        foreach ($keys as $key) {
            Cache::forget($key);
        }
    }
}
