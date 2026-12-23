<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Route;

/**
 * Builds the sidebar menu from config/navigation.php, filtered by the user's permissions
 * and decorated with resolved URLs + active state.
 */
class Navigation
{
    /** @return array<int, array<string, mixed>> */
    public static function for(?User $user): array
    {
        if (! $user) {
            return [];
        }

        $menu = [];

        foreach (config('navigation', []) as $item) {
            if (isset($item['children'])) {
                $children = array_values(array_filter(
                    array_map(fn ($child) => self::resolve($child, $user), $item['children'])
                ));

                if ($children === []) {
                    continue;
                }

                $item['children'] = $children;
                $item['isActive'] = collect($children)->contains('isActive', true);
                $item['key'] = str($item['label'])->slug()->toString();
                $menu[] = $item;

                continue;
            }

            if ($resolved = self::resolve($item, $user)) {
                $menu[] = $resolved;
            }
        }

        return $menu;
    }

    /** @return array<string, mixed>|null */
    private static function resolve(array $item, User $user): ?array
    {
        if (isset($item['role']) && ! $user->hasRole($item['role'])) {
            return null;
        }

        if (isset($item['can'])) {
            $permissions = is_array($item['can']) ? $item['can'] : [$item['can']];
            if (! $user->canAny($permissions)) {
                return null;
            }
        }

        $item['url'] = isset($item['route']) && Route::has($item['route']) ? route($item['route']) : '#';
        $item['isActive'] = request()->routeIs($item['active'] ?? $item['route'] ?? '');

        return $item;
    }
}
