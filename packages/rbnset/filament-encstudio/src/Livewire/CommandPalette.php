<?php

namespace Rbnset\FilamentEncstudio\Livewire;

use BackedEnum;
use Filament\Facades\Filament;
use Illuminate\Support\HtmlString;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Rbnset\FilamentEncstudio\Support\IconResolver;
use Rbnset\FilamentEncstudio\Support\Performance;

class CommandPalette extends Component
{
    public string $query = '';

    public string $scope = 'all';

    public string $recordScope = 'all';

    /** @var array<string, array<int, array<string, mixed>>> */
    public array $recordResults = [];

    /** @var array<int, string> */
    public array $recentUrls = [];

    /** @var array<int, string> */
    public array $favoriteUrls = [];

    protected string $lastSearchSignature = '';

    /**
     * Navigation/resource metadata is derived from Filament and must not be
     * public Livewire state. Public arrays are dehydrated into the browser on
     * every Livewire request; computed properties keep this metadata server-
     * side and memoize it for the current request.
     */
    #[Computed]
    public function menuEntries(): array
    {
        return $this->buildMenuEntries();
    }

    #[Computed]
    public function quickActions(): array
    {
        return $this->buildQuickActions();
    }

    #[Computed]
    public function entryIndex(): array
    {
        return Performance::remember('command-palette.entry-index', function (): array {
            $index = [];

            foreach (array_merge($this->menuEntries, $this->quickActions) as $entry) {
                if (! empty($entry['url'])) {
                    $index[$entry['url']] = $entry;
                }
            }

            return $index;
        });
    }

    #[Computed]
    public function menuMatches(): array
    {
        return $this->filterNavigationEntries($this->menuEntries, (int) config('filament-encstudio.command_palette.menu_initial_limit', 6), (int) config('filament-encstudio.command_palette.menu_search_limit', 8));
    }

    #[Computed]
    public function actionMatches(): array
    {
        return $this->filterNavigationEntries($this->quickActions, (int) config('filament-encstudio.command_palette.action_initial_limit', 4), (int) config('filament-encstudio.command_palette.action_search_limit', 6));
    }

    #[Computed]
    public function recentEntries(): array
    {
        $entries = [];
        $limit = (int) config('filament-encstudio.command_palette.recent_limit', 4);

        foreach ($this->recentUrls as $url) {
            if (in_array($url, $this->favoriteUrls, true)) {
                continue;
            }
            if (! isset($this->entryIndex[$url])) {
                continue;
            }
            $entries[] = $this->entryIndex[$url];
            if (count($entries) >= $limit) {
                break;
            }
        }

        return $entries;
    }

    #[Computed]
    public function favoriteEntries(): array
    {
        $entries = [];
        $limit = (int) config('filament-encstudio.command_palette.favorite_limit', 6);

        foreach ($this->favoriteUrls as $url) {
            if (! isset($this->entryIndex[$url])) {
                continue;
            }
            $entries[] = $this->entryIndex[$url];
            if (count($entries) >= $limit) {
                break;
            }
        }

        return $entries;
    }

    #[Computed]
    public function resourceMeta(): array
    {
        $meta = [];

        foreach (Filament::getResources() as $resource) {
            if (! method_exists($resource, 'canViewAny') || ! $resource::canViewAny()) {
                continue;
            }

            $label = method_exists($resource, 'getPluralModelLabel')
                ? $resource::getPluralModelLabel()
                : class_basename($resource);

            $icon = method_exists($resource, 'getNavigationIcon')
                ? $resource::getNavigationIcon()
                : null;

            $icon = $icon instanceof BackedEnum ? $icon->value : (is_string($icon) ? $icon : null);
            $icon = IconResolver::normalize($icon, 'heroicon-m-document-text');

            $meta[mb_strtolower($label)] = [
                'icon' => $icon,
                'label' => $label,
            ];
        }

        return $meta;
    }

    #[Computed]
    public function recordCategories(): array
    {
        return collect($this->resourceMeta)
            ->map(fn (array $meta, string $key): array => [
                'key' => $key,
                'label' => $meta['label'],
                'icon' => $meta['icon'],
            ])
            ->sortBy('label', SORT_NATURAL | SORT_FLAG_CASE)
            ->values()
            ->all();
    }

    public function updatedQuery(): void
    {
        $this->searchRecords();
    }

    /**
     * Sync browser-local command palette state. Recent/favorite state is
     * intentionally not persisted in the database: it is a UX preference
     * scoped to the current browser, not application data.
     */
    public function syncClientState(array $recentUrls = [], array $favoriteUrls = []): void
    {
        $knownUrls = $this->entryIndex;

        $this->recentUrls = [];
        foreach ($recentUrls as $url) {
            if (! is_string($url) || ! isset($knownUrls[$url]) || in_array($url, $this->recentUrls, true)) {
                continue;
            }
            $this->recentUrls[] = $url;
            if (count($this->recentUrls) >= 8) {
                break;
            }
        }

        $this->favoriteUrls = [];
        foreach ($favoriteUrls as $url) {
            if (! is_string($url) || ! isset($knownUrls[$url]) || in_array($url, $this->favoriteUrls, true)) {
                continue;
            }
            $this->favoriteUrls[] = $url;
            if (count($this->favoriteUrls) >= 30) {
                break;
            }
        }
    }

    public function toggleFavorite(string $url): void
    {
        if (! isset($this->entryIndex[$url])) {
            return;
        }

        if (in_array($url, $this->favoriteUrls, true)) {
            $this->favoriteUrls = array_values(array_diff($this->favoriteUrls, [$url]));

            return;
        }

        array_unshift($this->favoriteUrls, $url);
        $this->favoriteUrls = array_slice(array_values(array_unique($this->favoriteUrls)), 0, 30);
    }

    public function markRecent(string $url): void
    {
        if (! isset($this->entryIndex[$url])) {
            return;
        }

        $this->recentUrls = array_slice(
            array_values(array_unique(array_merge([$url], array_diff($this->recentUrls, [$url])))),
            0,
            8
        );
    }

    public function setScope(string $scope): void
    {
        if (! in_array($scope, ['all', 'menu', 'records'], true)) {
            return;
        }

        $this->scope = $scope;
        $this->searchRecords();
    }

    public function setRecordScope(string $scope): void
    {
        $valid = $scope === 'all' || collect($this->recordCategories)->contains('key', $scope);

        if (! $valid) {
            return;
        }

        $this->recordScope = $scope;
        $this->searchRecords();
    }

    public function render()
    {
        return view('filament-encstudio::livewire.command-palette');
    }

    /** @return array<int, array<string, mixed>> */
    protected function buildMenuEntries(): array
    {
        $entries = [];

        foreach (Filament::getNavigation() as $group) {
            foreach ($group->getItems() as $item) {
                $this->appendNavigationItem($entries, $item, $group->getLabel());
            }
        }

        return $entries;
    }

    protected function appendNavigationItem(array &$entries, mixed $item, ?string $group): void
    {
        if (! method_exists($item, 'isVisible') || ! $item->isVisible()) {
            return;
        }

        $url = $item->getUrl();
        $label = trim($item->getLabel());

        if ($label !== '' && filled($url)) {
            $icon = $item->getIcon();
            $icon = $icon instanceof BackedEnum ? $icon->value : (is_string($icon) ? $icon : null);
            $icon = IconResolver::normalize($icon, 'heroicon-m-arrow-right');

            $entries[] = [
                'label' => $label,
                'url' => $url,
                'group' => $group ?: 'Menu',
                'icon' => $icon,
                'keywords' => mb_strtolower($label.' '.($group ?: '')),
            ];
        }

        foreach ($item->getChildItems() as $child) {
            $this->appendNavigationItem($entries, $child, $group ?: $label);
        }
    }

    /** @return array<int, array<string, mixed>> */
    protected function buildQuickActions(): array
    {
        $actions = [];

        foreach (Filament::getResources() as $resource) {
            if ((method_exists($resource, 'canViewAny') && ! $resource::canViewAny())
                || ! method_exists($resource, 'canCreate')
                || ! $resource::canCreate()) {
                continue;
            }

            if (! method_exists($resource, 'getUrl')) {
                continue;
            }

            try {
                $url = $resource::getUrl('create');
            } catch (\Throwable) {
                continue;
            }

            if (! filled($url)) {
                continue;
            }

            $label = method_exists($resource, 'getModelLabel')
                ? $resource::getModelLabel()
                : class_basename($resource);

            $plural = method_exists($resource, 'getPluralModelLabel')
                ? $resource::getPluralModelLabel()
                : $label;

            $icon = method_exists($resource, 'getNavigationIcon')
                ? $resource::getNavigationIcon()
                : null;
            $icon = $icon instanceof BackedEnum ? $icon->value : (is_string($icon) ? $icon : null);
            $icon = IconResolver::normalize($icon, 'heroicon-m-plus');

            $actions[] = [
                'label' => __('Buat :label', ['label' => $label]),
                'url' => $url,
                'group' => __('Aksi · :label', ['label' => $plural]),
                'icon' => $icon,
                'keywords' => mb_strtolower(__('buat').' '.$label.' '.$plural),
            ];
        }

        return $actions;
    }

    /** @param array<int, array<string, mixed>> $entries */
    protected function filterNavigationEntries(array $entries, int $initialLimit, int $searchLimit): array
    {
        $q = mb_strtolower(trim($this->query));
        $limit = $q === '' ? $initialLimit : $searchLimit;
        $matches = [];

        foreach ($entries as $entry) {
            if ($this->scope === 'records') {
                continue;
            }
            if ($q !== '' && ! str_contains($entry['keywords'], $q)) {
                continue;
            }
            $matches[] = $entry;
        }

        usort($matches, function (array $a, array $b) use ($q): int {
            $aStarts = $q !== '' && str_starts_with(mb_strtolower($a['label']), $q);
            $bStarts = $q !== '' && str_starts_with(mb_strtolower($b['label']), $q);
            if ($aStarts !== $bStarts) {
                return $aStarts ? -1 : 1;
            }

            return strnatcasecmp($a['label'], $b['label']);
        });

        return array_slice($matches, 0, max(0, $limit));
    }

    protected function normalizeSearchQuery(string $query): string
    {
        return Performance::clampQuery($query);
    }

    protected function searchRecords(): void
    {
        $this->recordResults = [];
        $query = $this->normalizeSearchQuery($this->query);
        $this->query = $query;
        $signature = $this->scope.'|'.$this->recordScope.'|'.$query;

        if ($signature === $this->lastSearchSignature) {
            return;
        }

        $this->lastSearchSignature = $signature;

        if ($this->scope === 'menu' || mb_strlen($query) < (int) config('filament-encstudio.performance.command_palette.min_query_chars', 2)) {
            return;
        }

        $provider = Filament::getGlobalSearchProvider();

        if (! $provider) {
            return;
        }

        $results = $provider->getResults($query);

        if (! $results) {
            return;
        }

        $resourceMeta = $this->resourceMeta;
        $categoryAliases = collect($this->recordCategories)
            ->mapWithKeys(fn (array $category): array => [$category['key'] => mb_strtolower($category['label'])]);

        foreach ($results->getCategories() as $category => $items) {
            $categoryKey = (string) $category;
            $normalizedCategory = mb_strtolower($categoryKey);
            $filterKey = $categoryAliases->search($normalizedCategory);

            if ($this->recordScope !== 'all' && $filterKey !== $this->recordScope) {
                continue;
            }

            $meta = $resourceMeta[$normalizedCategory] ?? [
                'icon' => 'heroicon-m-document-text',
                'label' => $categoryKey,
            ];

            foreach (Performance::take($items, min((int) config('filament-encstudio.performance.command_palette.max_results_per_category', 3), (int) config('filament-encstudio.command_palette.record_per_category_limit', 3))) as $item) {
                $title = $item->title;
                $title = $title instanceof HtmlString ? $title->toHtml() : (string) $title;

                $details = [];
                foreach ($item->details as $label => $value) {
                    $details[] = $label.': '.$value;
                }

                $this->recordResults[$categoryKey][] = [
                    'title' => strip_tags($title),
                    'details' => implode(' · ', $details),
                    'url' => $item->url,
                    'icon' => $meta['icon'],
                    'category' => $categoryKey,
                ];

                $totalResults = 0;
                foreach ($this->recordResults as $categoryResults) {
                    $totalResults += count($categoryResults);
                }
                if ($totalResults >= min((int) config('filament-encstudio.performance.command_palette.max_record_results', 12), (int) config('filament-encstudio.command_palette.record_total_limit', 12))) {
                    break 2;
                }
            }
        }
    }
}
