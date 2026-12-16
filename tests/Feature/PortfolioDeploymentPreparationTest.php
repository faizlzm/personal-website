<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\PortfolioDeploymentChecks as Checks;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;
use Tests\TestCase;

final class PortfolioDeploymentPreparationTest extends TestCase
{
    public function test_origin_validation(): void
    {
        foreach (['https://portfolio.my-domain.id', 'https://portfolio.my-domain.id/'] as $url) $this->assertTrue(Checks::validOrigin($url, true));
        foreach (['http://portfolio.my-domain.id','https://example.com','https://localhost','https://127.0.0.1','https://foo.test','https://user:secret@my-domain.id','https://my-domain.id/path','https://my-domain.id?x=1','https://my-domain.id#x','https://my-domain.id:8000'] as $url) $this->assertFalse(Checks::validOrigin($url, true));
        $this->assertTrue(Checks::validOrigin('http://127.0.0.1:8000', false));
    }

    public function test_key_validation(): void
    {
        $this->assertTrue(Checks::validKey('base64:'.base64_encode(str_repeat('a',32)), 'AES-256-CBC'));
        $this->assertFalse(Checks::validKey('', 'AES-256-CBC'));
        $this->assertFalse(Checks::validKey('base64:***', 'AES-256-CBC'));
        $this->assertFalse(Checks::validKey(str_repeat('a',16), 'AES-256-CBC'));
    }

    public function test_manifest_requires_all_portfolio_assets_and_rejects_hot_file(): void
    {
        $root = sys_get_temp_dir().'/portfolio-preflight-'.Str::uuid();
        File::ensureDirectoryExists($root.'/build/assets');
        try {
            $entries = [];
            foreach (['resources/css/portfolio.css'=>'portfolio.css','resources/js/portfolio.js'=>'portfolio.js','resources/css/filament/studio.css'=>'studio.css'] as $key=>$name) {
                $entries[$key] = ['file'=>'assets/'.$name];
                File::put($root.'/build/assets/'.$name, 'fixture');
            }
            File::put($root.'/build/manifest.json', json_encode($entries));
            $this->assertTrue(Checks::validManifest($root.'/build'));
            File::put($root.'/hot', 'http://localhost:5173');
            $this->assertFalse(Checks::validManifest($root.'/build'));
            File::delete($root.'/hot', $root.'/build/assets/studio.css');
            $this->assertFalse(Checks::validManifest($root.'/build'));
            $entries['resources/css/filament/studio.css']['file'] = '../outside.css';
            File::put($root.'/outside.css', 'fixture');
            File::put($root.'/build/manifest.json', json_encode($entries));
            $this->assertFalse(Checks::validManifest($root.'/build'));
        } finally { File::deleteDirectory($root); }
    }

    public function test_public_scan_rejects_secret_and_php_files(): void
    {
        $root = sys_get_temp_dir().'/portfolio-public-'.Str::uuid();
        File::ensureDirectoryExists($root);
        try {
            File::put($root.'/index.php', 'fixture');
            $this->assertTrue(Checks::safePublic($root));
            File::put($root.'/.env', 'FAKE_SECRET=fixture');
            $this->assertFalse(Checks::safePublic($root));
            File::delete($root.'/.env');
            File::put($root.'/other.php', 'fixture');
            $this->assertFalse(Checks::safePublic($root));
        } finally { File::deleteDirectory($root); }
    }

    public function test_shared_webroot_excludes_only_known_existing_apps(): void
    {
        $root = sys_get_temp_dir().'/portfolio-shared-'.Str::uuid();

        File::ensureDirectoryExists($root);

        try {
            File::put($root.'/index.php', 'fixture');

            foreach ([
                'beautycontest',
                'pu',
                'pupr',
                'surat-teguran-djps-pu',
            ] as $directory) {
                File::ensureDirectoryExists($root.'/'.$directory);
                File::put(
                    $root.'/'.$directory.'/index.php',
                    'existing application fixture'
                );
            }

            $this->assertFalse(Checks::safePublic($root));
            $this->assertTrue(Checks::safePublic($root, true));

            File::put($root.'/.env', 'FAKE_SECRET=fixture');

            $this->assertFalse(Checks::safePublic($root, true));

            File::delete($root.'/.env');

            File::put($root.'/other.php', 'fixture');

            $this->assertFalse(Checks::safePublic($root, true));

            File::delete($root.'/other.php');

            File::ensureDirectoryExists($root.'/unknown-app');
            File::put($root.'/unknown-app/index.php', 'fixture');

            $this->assertFalse(Checks::safePublic($root, true));

            File::deleteDirectory($root.'/unknown-app');

            File::ensureDirectoryExists($root.'/build/pu');
            File::put($root.'/build/pu/index.php', 'fixture');

            $this->assertFalse(Checks::safePublic($root, true));
        } finally {
            File::deleteDirectory($root);
        }
    }


    public function test_local_preflight_does_not_connect_to_database_or_print_credentials(): void
    {
        config(['app.key'=>'test-secret-must-not-appear','database.default'=>'not-a-real-connection','app.url'=>'http://localhost:8000']);
        $this->assertSame(1, Artisan::call('portfolio:preflight'));
        $output = Artisan::output();
        $this->assertStringNotContainsString('test-secret-must-not-appear', $output);
        $this->assertStringContainsString('SKIP', $output);
        $this->assertStringNotContainsString('Unable to inspect the configured database', $output);
    }
    public function test_php_entrypoints_have_no_leading_output(): void
    {
        foreach ([
            'bootstrap/app.php',
            'public/index.php',
            'deploy/hostinger/index.php',
        ] as $file) {
            $contents = file_get_contents(base_path($file));

            $this->assertNotFalse($contents);

            $this->assertStringStartsWith(
                '<?php',
                $contents,
                $file . ' must start directly with the PHP opening tag.'
            );
        }
    }
}
