<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

final class PortfolioDeploymentChecks
{
    private const EXISTING_HOSTINGER_APPS = [
        'beautycontest',
        'pu',
        'pupr',
        'surat-teguran-djps-pu',
    ];
    /** @return list<array{status:string,check:string,detail:string}> */
    public function run(bool $strict, bool $database = false): array
    {
        $rows = [];
        $add = static function (string $name, bool $ok, string $detail, bool $blocking = true) use (&$rows): void {
            $rows[] = ['status' => $ok ? 'PASS' : ($blocking ? 'FAIL' : 'WARN'), 'check' => $name, 'detail' => $detail];
        };
        $add('PHP', PHP_VERSION_ID >= 80400, 'PHP 8.4 or newer; check lockfile platform requirements separately.');
        foreach (['ctype','curl','dom','fileinfo','filter','gd','hash','intl','mbstring','openssl','pcre','PDO','pdo_mysql','session','tokenizer','xml','xmlwriter','zip'] as $extension) {
            $add('Extension '.$extension, extension_loaded($extension), 'Required by the application or deployment workflow.');
        }
        $add('GD WebP', function_exists('imagewebp') && function_exists('imagecreatefromwebp'), 'Required for image processing.');
        $add('APP_ENV', app()->environment('production'), 'Production must use APP_ENV=production.', $strict);
        $add('APP_DEBUG', config('app.debug') === false, 'Production must disable debug.', $strict);
        $add('APP_URL', self::validOrigin((string) config('app.url'), $strict), $strict ? 'Use a real HTTPS origin, without a path or credentials.' : 'Use an HTTP(S) origin without a path or credentials.');
        $add('APP_KEY', self::validKey((string) config('app.key'), (string) config('app.cipher')), 'Valid encryption key required. Value never printed.');
        $add('Session driver', config('session.driver') === 'file', 'Single-server production template uses file sessions.', $strict);
        $add('Secure cookies', config('session.secure') === true, 'Use HTTPS-only session cookies in production.', $strict);
        $add('HTTP-only cookies', config('session.http_only') === true, 'Session cookies must be HTTP-only.', $strict);
        $add('SameSite cookies', in_array(config('session.same_site'), ['lax','strict'], true), 'Use lax or strict.', $strict);
        $add('Cache store', in_array(config('cache.default'), ['file','database'], true), 'Use a persistent shared-within-host cache store.', $strict);
        $add('Queue', config('queue.default') === 'sync', 'Shared hosting template uses sync queue.', $strict);
        $add('Logging', config('logging.default') === 'daily', 'Production template uses daily log files.', $strict);
        $add('Local media config', config('filesystems.default') === 'local' && config('filesystems.disks.local.driver') === 'local' && self::samePath((string) config('filesystems.disks.local.root'), storage_path('app/private')), 'Keep the local media disk at storage/app/private.');
        $public = public_path();
        $private = storage_path('app/private');
        $add('Public/private separation', is_dir($public) && !self::within(base_path(), $public) && !self::within(storage_path(), $public) && !self::within($private, $public), 'The application root and private media must not be inside the public directory.');
        $add('Public entrypoint', is_file(public_path('index.php')), 'Public index.php must exist.');
        $configuredPublicPath = config('app.public_path');

        $sharedWebroot = is_string($configuredPublicPath)
            && $configuredPublicPath !== ''
            && self::samePath($public, $configuredPublicPath)
            && ! self::samePath($public, base_path('public'));

        $add(
            'No sensitive public paths',
            self::safePublic($public, $sharedWebroot),
            $sharedWebroot
                ? 'Portfolio public tree checked; known existing applications excluded.'
                : 'No .env, source, vendor, logs, dumps, or symlinks in the public tree.'
        );
        foreach (['app/private','framework/cache/data','framework/sessions','framework/views','logs'] as $dir) {
            $add('Writable storage/'.$dir, is_dir(storage_path($dir)) && is_writable(storage_path($dir)), 'Check directory and CLI permissions.', $strict);
        }
        $add('Writable bootstrap/cache', is_dir(base_path('bootstrap/cache')) && is_writable(base_path('bootstrap/cache')), 'Check directory and CLI permissions.');
        $add('Vite build', self::validManifest(public_path('build')), 'Build manifest and referenced portfolio assets must exist; no public/hot file.');
        $add('Dynamic robots', !file_exists(public_path('robots.txt')) && !is_link(public_path('robots.txt')), 'A static robots.txt must not shadow the route.');
        foreach (['portfolio.home','portfolio.projects.index','portfolio.robots','portfolio.sitemap','filament.admin.pages.dashboard'] as $route) {
            $add('Route '.$route, app('router')->has($route), 'Required route must be registered.');
        }
        $add('DB driver', in_array(config('database.default'), ['mysql','mariadb'], true), 'Production uses MySQL/MariaDB.', $strict);
        if ($database || app()->environment('production')) {
            try {
                DB::select('SELECT 1');
                $add('Database connection', true, 'Read-only connectivity check.');
                $ready = Schema::hasTable('migrations') && Schema::hasTable('site_settings') && Schema::hasTable('sections') && Schema::hasTable('profiles') && Schema::hasTable('users');
                $add('Database schema', $ready, 'Required foundation tables exist.');
                if ($ready) {
                    $ran = DB::table('migrations')->pluck('migration')->all();
                    $expected = array_map(static fn ($file) => basename($file, '.php'), glob(database_path('migrations/*.php')) ?: []);
                    $add('Migrations current', array_diff($expected, $ran) === [], 'All application migration files are recorded as run.');
                    $add('Baseline settings', DB::table('site_settings')->where('id', 1)->exists() && DB::table('profiles')->where('id', 1)->exists() && DB::table('sections')->exists(), 'Baseline singleton and sections exist.');
                    $add('Active administrator', DB::table('users')->where('is_admin', true)->where('is_active', true)->exists(), 'At least one active admin; no identity printed.', $strict);
                }
            } catch (Throwable) {
                $add('Database inspection', false, 'Unable to inspect the configured database. Details suppressed to protect secrets.');
            }
        } else {
            $rows[] = ['status'=>'SKIP','check'=>'Database inspection','detail'=>'Use --database to opt into read-only database checks locally.'];
        }
        $rows[] = [
            'status' => 'MANUAL',
            'check' => 'Hosting release gates',
            'detail' => 'Verify webroot, web PHP, TLS, admin access, backups/restore and browser smoke tests.',
        ];
        return $rows;
    }

    public static function validOrigin(string $url, bool $strict): bool
    {
        $parts = parse_url($url);
        if (!filter_var($url, FILTER_VALIDATE_URL) || !is_array($parts) || empty($parts['host']) || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment']) || !in_array($parts['path'] ?? '', ['', '/'], true)) return false;
        $scheme = strtolower($parts['scheme'] ?? '');
        if (!$strict) return in_array($scheme, ['http','https'], true);
        $host = strtolower(rtrim($parts['host'], '.'));
        return $scheme === 'https' && str_contains($host, '.') && !filter_var($host, FILTER_VALIDATE_IP) && !preg_match('/(?:^|\.)(?:localhost|local|test|invalid|example|internal|lan)$/', $host) && !in_array($host, ['example.com','example.net','example.org'], true) && !isset($parts['port']);
    }

    public static function validKey(string $key, string $cipher): bool
    {
        if (str_starts_with($key, 'base64:')) $key = base64_decode(substr($key, 7), true);
        if (!is_string($key)) return false;
        return match (strtolower($cipher)) {
            'aes-128-cbc','aes-128-gcm' => strlen($key) === 16,
            'aes-256-cbc','aes-256-gcm' => strlen($key) === 32,
            default => false,
        };
    }

    private static function normalize(string $path): string
    {
        $path = rtrim(str_replace('\\', '/', realpath($path) ?: $path), '/');
        return PHP_OS_FAMILY === 'Windows' ? strtolower($path) : $path;
    }

    private static function samePath(string $a, string $b): bool
    {
        return self::normalize($a) === self::normalize($b);
    }

    private static function within(string $child, string $parent): bool
    {
        $child = self::normalize($child); $parent = self::normalize($parent);
        return $child === $parent || str_starts_with($child, $parent.'/');
    }


    public static function safePublic(
        string $root,
        bool $sharedWebroot = false
    ): bool {
        if (! is_dir($root) || is_link($root)) {
            return false;
        }

        try {
            $directory = new \RecursiveDirectoryIterator(
                $root,
                \FilesystemIterator::SKIP_DOTS
            );

            $filtered = new \RecursiveCallbackFilterIterator(
                $directory,
                static function ($file) use ($root, $sharedWebroot): bool {
                    if (
                        $sharedWebroot
                        && $file->isDir()
                        && ! $file->isLink()
                        && self::samePath($file->getPath(), $root)
                        && in_array(
                            $file->getFilename(),
                            self::EXISTING_HOSTINGER_APPS,
                            true
                        )
                    ) {
                        return false;
                    }

                    return true;
                }
            );

            $iterator = new \RecursiveIteratorIterator(
                $filtered,
                \RecursiveIteratorIterator::SELF_FIRST
            );

            foreach ($iterator as $file) {
                $name = strtolower($file->getFilename());

                if (
                    $file->isLink()
                    || preg_match(
                        '/^\.env(?:\.|$)|^\.git(?:$|\/)|\.(?:sql|sqlite|sqlite3|log|bak|phar)(?:\.gz)?$/i',
                        $name
                    )
                ) {
                    return false;
                }

                if (
                    $file->isDir()
                    && in_array($name, [
                        'app',
                        'vendor',
                        'node_modules',
                        'storage',
                        'database',
                        'bootstrap',
                        'config',
                        'resources',
                        'routes',
                        'tests',
                        'deploy',
                    ], true)
                    && self::samePath($file->getPath(), $root)
                ) {
                    return false;
                }

                if (
                    $file->isFile()
                    && (
                        in_array($name, [
                            'artisan',
                            'composer.json',
                            'composer.lock',
                            'phpunit.xml',
                        ], true)
                        || (
                            ! self::samePath(
                                $file->getPathname(),
                                $root.'/index.php'
                            )
                            && preg_match(
                                '/\.(?:php[0-9]*|phtml)$/i',
                                $name
                            )
                        )
                    )
                ) {
                    return false;
                }
            }
        } catch (Throwable) {
            return false;
        }

        return true;
    }

    public static function validManifest(string $build): bool
    {
        if (file_exists(dirname($build).'/hot') || is_link(dirname($build).'/hot') || !is_readable($build.'/manifest.json')) return false;
        try {
            $manifest = json_decode(file_get_contents($build.'/manifest.json'), true, 512, JSON_THROW_ON_ERROR);
            if (!is_array($manifest)) return false;
            foreach (['resources/css/portfolio.css','resources/js/portfolio.js','resources/css/filament/studio.css'] as $key) {
                if (empty($manifest[$key]['file'])) return false;
            }
            foreach ($manifest as $entry) {
                if (!is_array($entry) || !is_string($entry['file'] ?? null)) return false;
                foreach ([$entry['file'], ...($entry['css'] ?? []), ...($entry['assets'] ?? [])] as $file) {
                    if (!is_string($file) || !preg_match('~^[a-zA-Z0-9_./-]+$~', $file) || str_starts_with($file, '/') || in_array('..', explode('/', $file), true) || !is_file($build.'/'.$file) || !self::within($build.'/'.$file, $build)) return false;
                }
            }
            return true;
        } catch (Throwable) { return false; }
    }
}
