<?php

namespace Tests\Feature;

use App\Http\Controllers\CatalogController;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as Routes;
use Tests\TestCase;

/** Menü, Sitemap und Routen haben dieselbe Quelle (resources/js/lib/pages.json); hier fehlt keine Seite. */
class SitemapTest extends TestCase
{
    /** Adressen ohne eigene Seite: Betrieb und Schnittstellen */
    private const TECHNICAL = ['up', 'health', '.well-known/', 'api/', 'openapi/', 'sanctum/', 'storage/', '_', 'admin/eduksx', 'eduksx/', 'robots.txt', 'sitemap.xml', 'metrics', 'version.json'];

    public function test_every_page_is_listed(): void
    {
        $listed = array_column($this->pages(), 'path');
        $missing = [];
        foreach (Routes::getRoutes()->getRoutes() as $route) {
            foreach ($this->paths($route) as $path) {
                if (! in_array($path, $listed, true)) {
                    $missing[] = $path;
                }
            }
        }

        $this->assertSame([], $missing, 'Diese Seiten fehlen in resources/js/lib/pages.json.');
    }

    public function test_every_listed_page_exists(): void
    {
        foreach ($this->pages() as $page) {
            $path = str_replace(['{run}', '{template}'], ['0193b0a0-0000-7000-8000-000000000000', 'onboarding'], $page['path']);
            $route = Routes::getRoutes()->match(Request::create($path));
            $this->assertFalse($route->isFallback, "{$page['path']} führt ins Leere.");
        }
    }

    /** @return list<array{id: string, path: string}> */
    private function pages(): array
    {
        return json_decode((string) file_get_contents(resource_path('js/lib/pages.json')), true);
    }

    /** @return list<string> */
    private function paths(Route $route): array
    {
        if (! in_array('GET', $route->methods(), true) || $route->isFallback) {
            return [];
        }
        $uri = $route->uri();
        if ($uri !== 'api/docs' && $uri !== 'openapi/flow-v1.json' && array_any(self::TECHNICAL, fn (string $prefix): bool => str_starts_with($uri, $prefix))) {
            return [];
        }
        if ($uri === 'einstellungen/{catalog}') {
            return array_map(fn (string $catalog): string => "/einstellungen/{$catalog}", array_keys(CatalogController::CATALOGS));
        }
        $path = '/'.ltrim((string) preg_replace(['#/\{\w+\?\}#', '#\{template:code\}#'], ['', '{template}'], $uri), '/');

        return [$path];
    }
}
