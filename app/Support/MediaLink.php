<?php

namespace App\Support;

final class MediaLink
{
    public static function allowed(mixed $value, bool $bundledImage = false): bool
    {
        if (!is_string($value)) {
            return false;
        }

        if ($bundledImage && preg_match('~^/play-art/teh-jadeh/[a-z0-9-]+\.webp$~D', $value)) {
            return is_file(public_path(ltrim($value, '/')));
        }

        if (!filter_var($value, FILTER_VALIDATE_URL)) {
            return false;
        }

        $parts = parse_url($value);
        $scheme = strtolower($parts['scheme'] ?? '');
        if ($scheme === 'https') {
            return true;
        }

        return app()->environment('local') && $scheme === 'http'
            && in_array(strtolower($parts['host'] ?? ''), ['localhost', '127.0.0.1', '[::1]'], true);
    }

    public static function rule(bool $bundledImage = false): \Closure
    {
        return function ($attribute, $value, $fail) use ($bundledImage) {
            if (!self::allowed($value, $bundledImage)) {
                $fail(app()->environment('local')
                    ? 'نشانی رسانه باید HTTPS یا آدرس HTTP محلی مثل localhost یا 127.0.0.1 باشد.'
                    : 'نشانی رسانه باید HTTPS باشد.');
            }
        };
    }
}
