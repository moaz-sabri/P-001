<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Cache;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Repositories\CategoryRepository;
use App\Repositories\ItemRepository;
use App\Services\InquiryService;
use App\Services\SectionService;
use App\Services\SeoService;

final class SiteController extends BaseController
{
    public function home(Request $r): Response
    {
        $sections = Cache::remember('home', 600, function (): array {
            $items = new ItemRepository();
            return array_map(function (array $sec) use ($items) {
                if ($sec['type'] === 'items') {
                    $sec['items'] = $items->list(true, null, ($sec['data']['source'] ?? 'all') === 'featured', (int) ($sec['data']['limit'] ?? 6));
                }
                return $sec;
            }, (new SectionService())->visible());
        });
        $s = $this->settings->all();
        $graph = [SeoService::website($s)];
        foreach ($sections as $sec) {
            if ($sec['type'] === 'items' && !empty($sec['items'])) {
                $graph[] = SeoService::itemList($sec['items'], $this->settings->siteType()['items']);
                break;
            }
        }
        if ($faq = SeoService::faq($sections)) {
            $graph[] = $faq;
        }
        $hero = array_values(array_filter($sections, fn ($x) => $x['type'] === 'hero'))[0]['data']['image'] ?? '';
        return $this->render('pages/home', [
            'sections' => $sections,
            'title' => $s['name'],
            'seo' => SeoService::page(['path' => '/', 'graph' => $graph, 'image' => $hero ?: null]),
        ]);
    }

    public function items(Request $r): Response
    {
        $cat = (int) $r->input('cat', 0);
        $q = $r->str('q', 80);
        $label = $this->settings->siteType()['items'];
        $items = Cache::remember("items:$cat:" . md5($q), 300, fn () => (new ItemRepository())->list(true, $cat ?: null, false, null, $q));
        $categories = Cache::remember('categories', 600, fn () => (new CategoryRepository())->all());
        $name = $this->settings->get('name');

        // Search results are thin/duplicate pages: noindex them and point to the clean listing.
        $seo = SeoService::page([
            'title' => $label . ' | ' . $name,
            'description' => $label . ' ' . $name . ($this->settings->get('tagline') !== '' ? ' — ' . $this->settings->get('tagline') : ''),
            'path' => '/items' . ($cat && $q === '' ? '?cat=' . $cat : ''),
            'robots' => $q !== '' ? 'noindex,follow' : 'index,follow,max-image-preview:large,max-snippet:-1',
            'graph' => $q !== '' ? [] : array_filter([
                SeoService::breadcrumb([[$name, SeoService::abs('/')], [$label, SeoService::abs('/items')]]),
                $items ? SeoService::itemList($items, $label) : null,
            ]),
        ]);
        return $this->render('pages/items', ['items' => $items, 'categories' => $categories, 'cat' => $cat, 'q' => $q, 'title' => $label, 'seo' => $seo]);
    }

    public function item(Request $r, string $id): Response
    {
        $item = (new ItemRepository())->find((int) $id);
        if (!$item || !$item['active']) {
            return $this->render('pages/404', ['seo' => SeoService::noindex()], 404);
        }
        $s = $this->settings->all();
        $type = $this->settings->siteType();
        $path = '/items/' . (int) $item['id'];
        $seo = SeoService::page([
            'title' => $item['title'] . ' | ' . $s['name'],
            'description' => SeoService::excerpt((string) $item['description']) ?: $s['tagline'],
            'path' => $path,
            'image' => $item['image'] ?: null,
            'og_type' => ($type['schema'] ?? '') === 'Product' ? 'product' : 'website',
            'graph' => [
                SeoService::item($item, $s, $type),
                SeoService::breadcrumb([
                    [$s['name'], SeoService::abs('/')],
                    [$type['items'], SeoService::abs('/items')],
                    [$item['title'], SeoService::abs($path)],
                ]),
            ],
        ]);
        return $this->render('pages/item', ['item' => $item, 'title' => $item['title'], 'seo' => $seo]);
    }

    public function robots(Request $r): Response
    {
        $body = "User-agent: *\nAllow: /\nDisallow: /admin\nDisallow: /inquire\nDisallow: /items?q=\n\nSitemap: " . SeoService::abs('/sitemap.xml') . "\n";
        return new Response($body, 200, ['Content-Type' => 'text/plain; charset=utf-8', 'Cache-Control' => 'public, max-age=3600']);
    }

    /** XML sitemap with image entries (helps Google Images). */
    public function sitemap(Request $r): Response
    {
        $x = static fn (string $v): string => htmlspecialchars($v, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $xml = Cache::remember('sitemap', 600, function () use ($x): string {
            $rows = [['loc' => SeoService::abs('/'), 'last' => null, 'img' => null, 'title' => null],
                     ['loc' => SeoService::abs('/items'), 'last' => null, 'img' => null, 'title' => null]];
            foreach ((new ItemRepository())->list(true) as $it) {
                $rows[] = ['loc' => SeoService::abs('/items/' . $it['id']), 'last' => substr((string) $it['created_at'], 0, 10),
                           'img' => $it['image'] ?: null, 'title' => $it['title']];
            }
            $out = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";
            foreach ($rows as $row) {
                $out .= '  <url><loc>' . $x($row['loc']) . '</loc>';
                if ($row['last'] && preg_match('/^\d{4}-\d{2}-\d{2}$/', $row['last'])) {
                    $out .= '<lastmod>' . $row['last'] . '</lastmod>';
                }
                if ($row['img']) {
                    $out .= '<image:image><image:loc>' . $x(SeoService::abs($row['img'])) . '</image:loc><image:title>' . $x((string) $row['title']) . '</image:title></image:image>';
                }
                $out .= "</url>\n";
            }
            return $out . '</urlset>';
        });
        return new Response($xml, 200, ['Content-Type' => 'application/xml; charset=utf-8', 'Cache-Control' => 'public, max-age=600']);
    }

    public function inquire(Request $r): Response
    {
        $kind = $this->settings->siteType()['inquiry'];
        $itemId = (int) $r->input('item_id', 0) ?: null;
        $back = $itemId ? '/items/' . $itemId : '/#contact';
        if (!Session::csrfValid($r)) {
            return $this->back($back, 'انتهت الجلسة، أعد المحاولة.', 'danger');
        }
        try {
            (new InquiryService())->submit($r, $kind, $itemId);
        } catch (\RuntimeException $e) {
            return $this->back($back, $e->getMessage(), 'danger');
        }
        return $this->back($back, match ($kind) {
            'booking' => 'تم استلام طلب الحجز، سنؤكد معك قريبًا.',
            'order' => 'تم استلام طلبك، سنتواصل معك قريبًا.',
            default => 'تم إرسال رسالتك، شكرًا لتواصلك.',
        });
    }
}
