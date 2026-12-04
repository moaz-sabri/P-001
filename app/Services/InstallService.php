<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Migrator;
use App\Repositories\SettingsRepository;

/** First-run: schema + chosen site type's starting sections + admin account. */
final class InstallService
{
    public function ensureSchema(): void
    {
        $pending = Migrator::pending();
        if (!$pending) {
            return;
        }
        $this->adoptLegacySchema($pending);
        Migrator::run();
    }

    /**
     * Databases created before Foundation v2 stored the number of applied numbered migrations
     * in settings._schema (0000 was always applied). Those files are marked as applied once,
     * so their ALTER TABLE statements are not run a second time.
     */
    private function adoptLegacySchema(array $pending): void
    {
        try {
            $legacy = (new SettingsRepository())->get('_schema');
        } catch (\Throwable) {
            return;   // fresh database: no settings table yet
        }
        $all = glob(base_path('database/migrations') . '/*.sql') ?: [];
        if ($legacy === null || count($pending) !== count($all)) {
            return;   // not a pre-v2 database, or already adopted (something is recorded as applied)
        }
        $numbered = array_values(array_filter($pending, fn (string $f) => !str_starts_with($f, '0000_')));
        $applied = array_merge(array_filter($pending, fn (string $f) => str_starts_with($f, '0000_')), array_slice($numbered, 0, (int) $legacy));
        Migrator::baseline($applied);
    }

    public function install(string $type, string $name, string $user, string $pass): void
    {
        $types = require base_path('app/Config/site-types.php');
        if (!isset($types[$type])) {
            throw new \RuntimeException('نوع الموقع غير صالح.');
        }
        $auth = new AuthService();
        $auth->createAdmin($user, $pass);   // validates first
        $settings = new SettingsService();
        $settings->save(['site_type' => $type, 'name' => $name !== '' ? $name : 'موقعي']);
        $sections = new SectionService();
        if (!$sections->all()) {
            $sections->seedFor($types[$type]['sections']);
        }
    }
}
