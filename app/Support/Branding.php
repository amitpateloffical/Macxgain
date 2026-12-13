<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class Branding
{
    public const DEFAULT_NAME = 'Good Trade';
    public const DEFAULT_TITLE = 'Good Trade - Trading with AI and Gain Profit';
    public const DEFAULT_LOGO = '/logo.png';

    public static function name(): string
    {
        $name = trim(self::get('site_name'));
        return $name !== '' ? $name : self::DEFAULT_NAME;
    }

    public static function title(): string
    {
        $title = trim(self::get('site_title'));
        return $title !== '' ? $title : self::DEFAULT_TITLE;
    }

    public static function logoPath(): string
    {
        return trim(self::get('site_logo'));
    }

    public static function logoUrl(): string
    {
        $path = self::logoPath();
        if ($path === '') {
            return self::DEFAULT_LOGO;
        }

        $url = Storage::disk('public')->url($path);
        if (!str_starts_with($url, 'http') && !str_starts_with($url, '/')) {
            $url = '/' . ltrim($url, '/');
        }

        return $url;
    }

    /** Absolute filesystem path for embedding logo in emails */
    public static function logoAbsolutePath(): ?string
    {
        $path = self::logoPath();
        if ($path !== '') {
            $abs = Storage::disk('public')->path($path);
            if (is_file($abs)) {
                return $abs;
            }
        }

        $fallback = public_path('logo.png');
        return is_file($fallback) ? $fallback : null;
    }

    public static function toArray(): array
    {
        return [
            'site_name' => self::name(),
            'site_title' => self::title(),
            'site_logo' => self::logoPath(),
            'site_logo_url' => self::logoUrl(),
            'defaults' => [
                'site_name' => self::DEFAULT_NAME,
                'site_title' => self::DEFAULT_TITLE,
                'site_logo_url' => self::DEFAULT_LOGO,
            ],
        ];
    }

    /** Absolute https URL for email <img src> (avoids CID embed spam flags) */
    public static function logoAbsoluteUrl(): string
    {
        $url = self::logoUrl();
        if (str_starts_with($url, 'http://') || str_starts_with($url, 'https://')) {
            return $url;
        }
        $base = rtrim((string) config('app.url'), '/');
        return $base . '/' . ltrim($url, '/');
    }

    /** Variables shared into mail Blade views */
    public static function mailData(): array
    {
        return [
            'siteName' => self::name(),
            'siteTitle' => self::title(),
            'siteLogoPath' => self::logoAbsolutePath(),
            'siteLogoUrl' => self::logoAbsoluteUrl(),
        ];
    }

    private static function get(string $key): string
    {
        try {
            if (!Schema::hasTable('app_settings')) {
                return '';
            }
            $raw = DB::table('app_settings')->where('key', $key)->value('value');
            return $raw === null ? '' : (string) $raw;
        } catch (\Throwable $e) {
            return '';
        }
    }
}
