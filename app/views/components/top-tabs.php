<?php

if (!function_exists('topTabsConfig')) {
    function topTabsConfig(string $group): array {
        $groups = [
            'meal' => [
                'history' => ['label' => 'Zgodovina', 'path' => 'history?tab=seznam'],
                'week' => ['label' => 'Teden', 'path' => topTabsEjedilnikPath('week')],
                'month' => ['label' => 'Mesec', 'path' => topTabsEjedilnikPath('month')],
                'add-meal' => ['label' => 'Dodaj obrok', 'path' => topTabsEjedilnikAddPath()],
                'kitchen' => ['label' => 'Ročni vnos', 'path' => 'kitchen'],
                'scale' => ['label' => 'Pametna tehtnica', 'path' => 'scale'],
            ],
            'planning' => [
                'ejedilnik' => ['label' => 'eJedilnik', 'path' => 'e-jedilnik'],
                'recipes' => ['label' => 'eRecepti', 'path' => 'e-recipes'],
                'spajza' => ['label' => 'eŠpajza', 'path' => 'spajza'],
            ],
            'recipes' => [
                'list' => ['label' => 'Baza receptov', 'path' => 'e-recipes'],
                'saved' => ['label' => 'Shranjeni recepti', 'path' => 'e-recipes/saved'],
                'owned' => ['label' => 'Moji recepti', 'path' => 'e-recipes/owned'],
            ],
            'admin' => [
                'users' => ['label' => 'Uporabniki', 'path' => 'users'],
                'cantinas' => ['label' => 'Delilnice', 'path' => 'cantinas'],
                'profile' => ['label' => 'Nastavitve', 'path' => 'profile'],
            ],
            'analytics' => [
                'statistics' => ['label' => 'Statistika porabe', 'path' => 'statistika-porabe'],
                'predictabite' => ['label' => 'PredictaBite (beta)', 'path' => 'predictabite'],
            ],
        ];

        return $groups[$group] ?? [];
    }
}

if (!function_exists('topTabsEjedilnikPath')) {
    function topTabsEjedilnikPath(string $view): string {
        $params = ['view' => $view];

        if (!empty($_GET['date'])) {
            $params['date'] = (string) $_GET['date'];
        }

        if (!empty($_GET['cantina'])) {
            $params['cantina'] = (string) $_GET['cantina'];
        }

        return 'e-jedilnik?' . http_build_query($params);
    }
}

if (!function_exists('topTabsEjedilnikAddPath')) {
    function topTabsEjedilnikAddPath(): string {
        $params = ['add' => 'meal'];

        if (!empty($_GET['view'])) {
            $params['view'] = (string) $_GET['view'];
        }

        if (!empty($_GET['date'])) {
            $params['date'] = (string) $_GET['date'];
        }

        if (!empty($_GET['cantina'])) {
            $params['cantina'] = (string) $_GET['cantina'];
        }

        return 'e-jedilnik?' . http_build_query($params);
    }
}

if (!function_exists('inferTopTabsActiveKey')) {
    function inferTopTabsActiveKey(string $group): string {
        $path = trim(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?? '', '/');
        $segments = explode('/', $path);
        $last = end($segments) ?: '';

        if ($group === 'recipes') {
            if (str_contains($path, 'e-recipes/saved')) {
                return 'saved';
            }

            if (
                str_contains($path, 'e-recipes/owned')
                || str_contains($path, 'e-recipes/add')
                || str_contains($path, 'e-recipes/edit')
                || str_contains($path, 'e-recipes/steps')
                || str_contains($path, 'e-recipes/upload')
            ) {
                return 'owned';
            }

            return 'list';
        }

        if ($group === 'meal') {
            if ($last === 'history') {
                return 'history';
            }

            if ($last === 'e-jedilnik') {
                if (($_GET['add'] ?? '') === 'meal') {
                    return 'add-meal';
                }

                return ($_GET['view'] ?? 'week') === 'month' ? 'month' : 'week';
            }

            if ($last === 'kitchen') {
                return 'kitchen';
            }

            if ($last === 'scale') {
                return 'scale';
            }
        }

        if ($group === 'admin') {
            if ($last === 'users') {
                return 'users';
            }

            if ($last === 'cantinas') {
                return 'cantinas';
            }

            if ($last === 'profile') {
                return 'profile';
            }
        }

        if ($group === 'analytics') {
            if ($last === 'statistika-porabe') {
                return 'statistics';
            }

            if ($last === 'predictabite') {
                return 'predictabite';
            }
        }

        return '';
    }
}

if (!function_exists('topTabsVisibleKeys')) {
    function topTabsVisibleKeys(string $group, string $activeKey): array {
        if ($group !== 'meal') {
            return [];
        }

        return match ($activeKey) {
            'week', 'month', 'add-meal' => ['week', 'month', 'add-meal'],
            'history', 'scale', 'kitchen' => ['scale', 'history', 'kitchen'],
            default => [],
        };
    }
}

if (!function_exists('orderedTopTabs')) {
    function orderedTopTabs(array $tabs, array $keys): array {
        if (!$keys) {
            return $tabs;
        }

        $orderedTabs = [];

        foreach ($keys as $key) {
            if (isset($tabs[$key])) {
                $orderedTabs[$key] = $tabs[$key];
            }
        }

        return $orderedTabs;
    }
}

if (!function_exists('renderTopTabs')) {
    function renderTopTabs(string $group, ?string $activeKey = null): void {
        $tabs = topTabsConfig($group);

        if (!$tabs) {
            return;
        }

        $activeKey = $activeKey ?: inferTopTabsActiveKey($group);
        $tabs = orderedTopTabs($tabs, topTabsVisibleKeys($group, $activeKey));
        ?>
        <div class="top-tabs">
            <?php foreach ($tabs as $key => $tab): ?>
                <a href="<?= BASE_URL . htmlspecialchars($tab['path'], ENT_QUOTES, 'UTF-8') ?>"
                   class="tab <?= $key === $activeKey ? 'active' : '' ?>">
                    <?= htmlspecialchars($tab['label'], ENT_QUOTES, 'UTF-8') ?>
                </a>
            <?php endforeach; ?>
        </div>
        <?php
    }
}
