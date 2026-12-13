<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class FacebookLink implements ValidationRule
{
    public function __construct(private readonly string $type) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $parts = is_string($value) ? parse_url($value) : false;
        $host = strtolower($parts['host'] ?? '');
        $path = $parts['path'] ?? '';
        $isFacebook = $host === 'facebook.com' || str_ends_with($host, '.facebook.com');
        $valid = match ($this->type) {
            'group' => $isFacebook && preg_match('~^/(?:groups|share/g)/[A-Za-z0-9._-]+/?$~', $path),
            'reel' => ($isFacebook && (
                preg_match('~^/(?:reels?|share/(?:r|v))/[A-Za-z0-9._-]+/?$~', $path)
                || preg_match('~^/[^/]+/videos/[0-9]+/?$~', $path)
                || (rtrim($path, '/') === '/watch' && self::videoId($parts) !== null)
            )) || ($host === 'fb.watch' && preg_match('~^/[A-Za-z0-9._-]+/?$~', $path)),
            'post' => $isFacebook && $path !== '' && $path !== '/',
        };

        if (! $valid || strtolower($parts['scheme'] ?? '') !== 'https'
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])) {
            $fail("Enter a valid HTTPS Facebook {$this->type} link.");
        }
    }

    public static function reelKey(string $url): string
    {
        $parts = parse_url($url);
        $path = rtrim($parts['path'], '/');
        if (preg_match('~^/(?:reels?|[^/]+/videos)/([0-9]+)$~', $path, $matches)) {
            return hash('sha256', 'video:'.$matches[1]);
        }
        if ($path === '/watch' && ($videoId = self::videoId($parts)) !== null) {
            return hash('sha256', 'video:'.$videoId);
        }

        $host = strtolower($parts['host']) === 'fb.watch' ? 'fb.watch' : 'facebook.com';

        return hash('sha256', $host.$path);
    }

    public static function groupKey(string $url): string
    {
        $path = rtrim(parse_url($url, PHP_URL_PATH), '/');

        return hash('sha256', str_starts_with($path, '/groups/') ? strtolower($path) : $path);
    }

    private static function videoId(array $parts): ?string
    {
        parse_str($parts['query'] ?? '', $query);
        $id = $query['v'] ?? null;

        return is_string($id) && ctype_digit($id) ? $id : null;
    }
}
