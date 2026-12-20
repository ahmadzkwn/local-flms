<?php

namespace App\Support;

/**
 * URLs for pictures uploaded to the "public" disk (team crests, league logos,
 * profile photos and cover photos).
 *
 * Normally these are served straight from public/storage, a link that
 * `php artisan storage:link` creates. When that link is missing (a fresh
 * clone, or a machine where the command was never run) the pictures would
 * not show, so we fall back to a small route that streams the file instead.
 */
class Media
{
    /** Folders on the public disk that may be shown on pages. */
    public const FOLDERS = ['crests', 'league-logos', 'avatars', 'covers'];

    private static ?bool $linked = null;

    public static function url(?string $path): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }

        if (self::$linked ??= is_dir(public_path('storage'))) {
            return asset('storage/' . $path);
        }

        return route('media.show', ['path' => $path]);
    }

    /** Only "folder/file.ext" inside one of the allowed folders, nothing else. */
    public static function isServable(string $path): bool
    {
        return (bool) preg_match('#^(' . implode('|', array_map('preg_quote', self::FOLDERS)) . ')/[A-Za-z0-9_.-]+$#', $path)
            && ! str_contains($path, '..');
    }

    /** For tests: forget whether the public/storage link exists. */
    public static function flush(): void
    {
        self::$linked = null;
    }
}
