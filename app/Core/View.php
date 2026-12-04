<?php
declare(strict_types=1);

namespace App\Core;

use App\Services\SettingsService;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFunction;

/** Twig renderer. Globals (s, type, flash, csrf) are injected on every render. */
final class View
{
    private static ?Environment $twig = null;

    public static function render(string $name, array $data = []): string
    {
        $settings = new SettingsService();
        $s = $settings->all();
        Lang::set($s['lang'] ?? 'ar');
        $data += [
            's' => $s,
            'type' => $settings->siteType(),
            'flash' => Session::flash(),
            'csrf' => Session::csrf(),
            'seo' => \App\Services\SeoService::page(),
            'req_path' => rtrim((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/'),
        ];
        return self::twig()->render($name . '.twig', $data);
    }

    private static function twig(): Environment
    {
        if (self::$twig) {
            return self::$twig;
        }
        if (!class_exists(Environment::class)) {
            throw new \RuntimeException('Twig غير مثبّت: شغّل `composer install` في جذر المشروع.');
        }
        $debug = env('APP_DEBUG', 'false') === 'true';
        $twig = new Environment(new FilesystemLoader(base_path('templates')), [
            'cache' => $debug ? false : base_path('storage/cache/twig'),
            'debug' => $debug,
            'strict_variables' => $debug,
            'autoescape' => 'html',
        ]);
        $html = ['is_safe' => ['html']];
        $twig->addFunction(new TwigFunction('url', 'url'));
        $twig->addFunction(new TwigFunction('asset', 'asset'));
        $twig->addFunction(new TwigFunction('money', 'money'));
        $twig->addFunction(new TwigFunction('csrf_field', fn (): string => '<input type="hidden" name="_csrf" value="' . e(Session::csrf()) . '">', $html));
        $twig->addFunction(new TwigFunction('hex_rgb', function (string $hex): string {
            $h = ltrim($hex, '#');
            if (!preg_match('/^[0-9a-f]{6}$/i', $h)) {
                return '13,110,253';
            }
            return implode(',', array_map('hexdec', str_split($h, 2)));
        }));
        $twig->addFunction(new TwigFunction('lines_text', fn (array $rows): string => implode("\n", array_map(fn ($r) => implode(' | ', (array) $r), $rows))));
        $twig->addFunction(new TwigFunction('digits', fn (string $s): string => preg_replace('/\D/', '', $s) ?? ''));
        $twig->addFunction(new TwigFunction('json_ld', fn (array $g): string => \App\Services\SeoService::jsonLd($g), $html));
        $twig->addFunction(new TwigFunction('specs', fn (?string $raw): array => \App\Services\SeoService::specs($raw)));
        $twig->addFunction(new TwigFunction('availability_label', fn (?string $k): string => \App\Services\SeoService::AVAILABILITY_LABELS[$k ?? 'in_stock'] ?? ''));
        $twig->addFunction(new TwigFunction('icon', fn (string $n, string $c = ''): string => '<svg class="ic ' . e($c) . '" aria-hidden="true"><use href="#i-' . e($n) . '"/></svg>', $html));
        $twig->addFunction(new TwigFunction('inq_counts', fn (): array => (new \App\Repositories\InquiryRepository())->countByStatus()));
        $twig->addFunction(new TwigFunction('ago', function (?string $dt): string {
            $t = $dt ? strtotime($dt) : false;
            if (!$t) {
                return '';
            }
            $d = max(0, time() - $t);
            return match (true) {
                $d < 60 => Lang::t('time.now'),
                $d < 3600 => Lang::t('time.minutes_ago', ['n' => intdiv($d, 60)]),
                $d < 86400 => Lang::t('time.hours_ago', ['n' => intdiv($d, 3600)]),
                $d < 604800 => Lang::t('time.days_ago', ['n' => intdiv($d, 86400)]),
                default => date('Y/m/d', $t),
            };
        }));
        $twig->addFunction(new TwigFunction('today', fn (): string => date('Y-m-d')));
        $twig->addFunction(new TwigFunction('year', fn (): string => date('Y')));
        $twig->addFunction(new TwigFunction('t', fn (string $key, array $params = []): string => Lang::t($key, $params)));
        $twig->addFunction(new TwigFunction('langs', fn (): array => Lang::available()));
        return self::$twig = $twig;
    }
}
