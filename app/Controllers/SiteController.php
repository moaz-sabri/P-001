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
        return $this->render('pages/home', ['sections' => $sections, 'title' => $this->settings->get('name')]);
    }

    public function items(Request $r): Response
    {
        $cat = (int) $r->input('cat', 0);
        $q = $r->str('q', 80);
        return $this->render('pages/items', [
            'items' => Cache::remember("items:$cat:" . md5($q), 300, fn () => (new ItemRepository())->list(true, $cat ?: null, false, null, $q)),
            'categories' => Cache::remember('categories', 600, fn () => (new CategoryRepository())->all()),
            'cat' => $cat, 'q' => $q,
            'title' => $this->settings->siteType()['items'],
        ]);
    }

    public function item(Request $r, string $id): Response
    {
        $item = (new ItemRepository())->find((int) $id);
        if (!$item || !$item['active']) {
            return $this->render('pages/404', [], 404);
        }
        return $this->render('pages/item', ['item' => $item, 'title' => $item['title']]);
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
