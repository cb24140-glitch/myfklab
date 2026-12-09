<?php

namespace App\Support;

use Illuminate\Support\Facades\Route;

/**
 * Builds the shell navigation for a role from config/navigation.php.
 *
 * Pure presentation logic: it reads configuration only and never touches
 * the database.
 */
final class Navigation
{
    /**
     * Grouped navigation for a role, in config order.
     *
     * @param  callable(array): (string|null)|null  $url  Resolves an item's URL. Defaults to its named route.
     * @return array<int, array{key: string, label: string, items: array<int, array<string, mixed>>}>
     */
    public static function for(string $role, ?callable $url = null): array
    {
        $url ??= static fn (array $item): ?string => $item['route'] && Route::has($item['route'])
            ? route($item['route'])
            : null;

        $groups = [];

        foreach (config("navigation.roles.{$role}", []) as $item) {
            $item['url'] = $url($item);

            if ($item['url'] === null) {
                continue;
            }

            $groups[$item['group']][] = $item;
        }

        return collect(config('navigation.groups', []))
            ->filter(fn (string $label, string $key): bool => isset($groups[$key]))
            ->map(fn (string $label, string $key): array => [
                'key' => $key,
                'label' => $label,
                'items' => $groups[$key],
            ])
            ->values()
            ->all();
    }

    /** URL of one of a role's items, or null while its page does not exist yet. */
    public static function url(string $role, string $key): ?string
    {
        $item = collect(config("navigation.roles.{$role}", []))->firstWhere('key', $key);

        return $item && $item['route'] && Route::has($item['route']) ? route($item['route']) : null;
    }
}
