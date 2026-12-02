<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Core\Request;
use App\Core\Response;
use App\Core\Uploader;
use App\Repositories\CategoryRepository;
use App\Repositories\InquiryRepository;
use App\Repositories\ItemRepository;
use App\Services\AuthService;
use App\Services\ItemService;
use App\Services\SectionService;

/** Dashboard, settings, sections, items, categories and inquiries — admin only. */
final class AdminController extends BaseController
{
    private function page(string $view, array $data = []): Response
    {
        return $this->render($view, $data);
    }

    public function dashboard(Request $r): Response
    {
        return $this->page('admin/dashboard', [
            'title' => 'لوحة التحكم',
            'counts' => (new InquiryRepository())->countByStatus(),
            'itemsCount' => (new ItemRepository())->count(),
            'sectionsCount' => count((new SectionService())->all()),
            'latest' => array_slice((new InquiryRepository())->list(), 0, 5),
        ]);
    }

    public function help(Request $r): Response
    {
        return $this->page('admin/help', ['title' => 'دليل الاستخدام', 'types' => require base_path('config/site_types.php'), 'sectionTypes' => (new SectionService())->schema()]);
    }

    // ---- settings ----
    public function settingsForm(Request $r): Response
    {
        return $this->page('admin/settings', ['title' => 'إعدادات الموقع', 'types' => require base_path('config/site_types.php')]);
    }

    public function settingsSave(Request $r): Response
    {
        $in = $r->post['s'] ?? [];
        try {
            if ($logo = Uploader::image($_FILES['logo'] ?? [], 600)) {
                Uploader::delete($this->settings->get('logo'));
                $in['logo'] = $logo;
            } elseif ($r->input('clear_logo')) {
                Uploader::delete($this->settings->get('logo'));
                $in['logo'] = '';
            }
        } catch (\RuntimeException $e) {
            return $this->back('/admin/settings', $e->getMessage(), 'danger');
        }
        $this->settings->save($in);
        return $this->back('/admin/settings', 'تم حفظ الإعدادات.');
    }

    public function password(Request $r): Response
    {
        try {
            (new AuthService())->changePassword((string) $r->input('current'), (string) $r->input('new'));
        } catch (\RuntimeException $e) {
            return $this->back('/admin/settings', $e->getMessage(), 'danger');
        }
        return $this->back('/admin/settings', 'تم تغيير كلمة المرور.');
    }

    // ---- landing sections ----
    public function sections(Request $r): Response
    {
        $svc = new SectionService();
        return $this->page('admin/sections', ['title' => 'أقسام الصفحة الرئيسية', 'sections' => $svc->all(), 'schema' => $svc->schema()]);
    }

    public function sectionAdd(Request $r): Response
    {
        try {
            $id = (new SectionService())->add($r->str('type', 40));
        } catch (\InvalidArgumentException $e) {
            return $this->back('/admin/sections', $e->getMessage(), 'danger');
        }
        return Response::redirect('/admin/sections/' . $id);
    }

    public function sectionEdit(Request $r, string $id): Response
    {
        $svc = new SectionService();
        $sec = $svc->find((int) $id);
        if (!$sec) {
            return Response::redirect('/admin/sections');
        }
        return $this->page('admin/section_edit', ['title' => 'تعديل: ' . $sec['title'], 'sec' => $sec, 'def' => $svc->schema()[$sec['type']], 'svc' => $svc]);
    }

    public function sectionSave(Request $r, string $id): Response
    {
        try {
            (new SectionService())->updateFromRequest((int) $id, $r);
        } catch (\RuntimeException $e) {
            return $this->back('/admin/sections/' . $id, $e->getMessage(), 'danger');
        }
        return $this->back('/admin/sections/' . $id, 'تم الحفظ.');
    }

    public function sectionMove(Request $r, string $id): Response
    {
        (new SectionService())->move((int) $id, $r->input('dir') === 'up' ? -1 : 1);
        return Response::redirect('/admin/sections');
    }

    public function sectionDelete(Request $r, string $id): Response
    {
        (new SectionService())->delete((int) $id);
        return $this->back('/admin/sections', 'تم حذف القسم.');
    }

    // ---- items ----
    public function items(Request $r): Response
    {
        return $this->page('admin/items', ['title' => $this->settings->siteType()['items'], 'items' => (new ItemRepository())->list(false)]);
    }

    public function itemForm(Request $r, string $id = ''): Response
    {
        $item = $id !== '' && $id !== 'new' ? (new ItemRepository())->find((int) $id) : null;
        return $this->page('admin/item_form', ['title' => $item ? 'تعديل' : 'إضافة', 'item' => $item, 'categories' => (new CategoryRepository())->all()]);
    }

    public function itemSave(Request $r): Response
    {
        $id = (int) $r->input('id', 0) ?: null;
        try {
            (new ItemService())->save($id, $r);
        } catch (\RuntimeException $e) {
            return $this->back($id ? "/admin/items/$id" : '/admin/items/new', $e->getMessage(), 'danger');
        }
        return $this->back('/admin/items', 'تم الحفظ.');
    }

    public function itemDelete(Request $r, string $id): Response
    {
        (new ItemService())->delete((int) $id);
        return $this->back('/admin/items', 'تم الحذف.');
    }

    // ---- categories ----
    public function categories(Request $r): Response
    {
        return $this->page('admin/categories', ['title' => 'التصنيفات', 'categories' => (new CategoryRepository())->all()]);
    }

    public function categoryAdd(Request $r): Response
    {
        if ($r->str('name', 150) !== '') {
            (new CategoryRepository())->create($r->str('name', 150));
        }
        return Response::redirect('/admin/categories');
    }

    public function categoryRename(Request $r, string $id): Response
    {
        if ($r->str('name', 150) !== '') {
            (new CategoryRepository())->rename((int) $id, $r->str('name', 150));
        }
        return Response::redirect('/admin/categories');
    }

    public function categoryDelete(Request $r, string $id): Response
    {
        (new CategoryRepository())->delete((int) $id);
        return Response::redirect('/admin/categories');
    }

    // ---- inquiries ----
    public function inquiries(Request $r): Response
    {
        $status = $r->str('status', 20);
        return $this->page('admin/inquiries', ['title' => 'الطلبات والرسائل', 'rows' => (new InquiryRepository())->list($status), 'status' => $status]);
    }

    public function inquiryStatus(Request $r, string $id): Response
    {
        $st = in_array($r->str('status'), ['new', 'done', 'cancelled'], true) ? $r->str('status') : 'new';
        (new InquiryRepository())->setStatus((int) $id, $st);
        return Response::redirect('/admin/inquiries');
    }

    public function inquiryDelete(Request $r, string $id): Response
    {
        (new InquiryRepository())->delete((int) $id);
        return Response::redirect('/admin/inquiries');
    }
}
