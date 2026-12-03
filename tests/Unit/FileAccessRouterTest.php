<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

/**
 * Menjalankan server.php asli di subprocess dengan cwd sementara, sehingga
 * perilaku router `php artisan serve` (termasuk normalisasi path) ikut teruji
 * tanpa harus menyalakan server HTTP.
 */
class FileAccessRouterTest extends TestCase
{
    private string $tempDir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tempDir = sys_get_temp_dir().'/idms_router_'.bin2hex(random_bytes(6));

        mkdir($this->tempDir.'/p_id', 0777, true);
        mkdir($this->tempDir.'/historical_memorandum', 0777, true);

        file_put_contents($this->tempDir.'/index.php', "<?php echo 'LARAVEL';");
        file_put_contents($this->tempDir.'/robots.txt', 'robots');
        file_put_contents($this->tempDir.'/p_id/secret.pdf', 'SECRET');
        file_put_contents($this->tempDir.'/coi_certificates.zip', 'ZIPSECRET');
        file_put_contents($this->tempDir.'/historical_memorandum/secret.pdf', 'MEMOSECRET');
    }

    protected function tearDown(): void
    {
        $this->deleteDirectory($this->tempDir);

        parent::tearDown();
    }

    private function deleteDirectory(string $directory): void
    {
        if (!is_dir($directory)) {
            return;
        }

        foreach (scandir($directory) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }

            $path = $directory.'/'.$entry;
            is_dir($path) ? $this->deleteDirectory($path) : @unlink($path);
        }

        @rmdir($directory);
    }

    private function runRouter(string $uri): string
    {
        $runner = $this->tempDir.'/runner.php';
        file_put_contents($runner, <<<'PHP'
<?php
$_SERVER['REQUEST_URI'] = $argv[1];
chdir($argv[2]);
$result = include $argv[3];
echo $result === false ? 'STATIC' : 'DONE';
PHP);

        $process = new Process([PHP_BINARY, $runner, $uri, $this->tempDir, dirname(__DIR__, 2).'/server.php']);
        $process->run();

        $this->assertTrue($process->isSuccessful(), $process->getErrorOutput());

        return $process->getOutput();
    }

    /**
     * @dataProvider protectedUriProvider
     */
    public function test_protected_paths_are_forced_through_laravel(string $uri): void
    {
        $output = $this->runRouter($uri);

        $this->assertStringStartsWith('LARAVEL', $output, 'Path lolos ke static server: '.$uri);
        $this->assertStringNotContainsString('SECRET', $output);
        $this->assertStringNotContainsString('MEMOSECRET', $output);
        $this->assertStringNotContainsString('ZIPSECRET', $output);
    }

    public static function protectedUriProvider(): array
    {
        return [
            'direct file' => ['/p_id/secret.pdf'],
            'double slash' => ['//p_id/secret.pdf'],
            'dot segment' => ['/./p_id/secret.pdf'],
            'parent prefix' => ['/nope/../p_id/secret.pdf'],
            'encoded parent' => ['/nope/%2e%2e/p_id/secret.pdf'],
            'backslash parent' => ['/nope%5c..%5cp_id%5csecret.pdf'],
            'nested memo' => ['/historical_memorandum/secret.pdf'],
            'zip' => ['/coi_certificates.zip'],
            'zip double slash' => ['//coi_certificates.zip'],
        ];
    }

    public function test_public_asset_is_served_statically(): void
    {
        $this->assertSame('STATIC', $this->runRouter('/robots.txt'));
        $this->assertSame('STATIC', $this->runRouter('//robots.txt'));
    }

    public function test_path_escaping_docroot_is_forced_through_laravel(): void
    {
        $output = $this->runRouter('/../.env');

        $this->assertStringStartsWith('LARAVEL', $output);
    }

    public function test_root_path_is_handled_by_laravel(): void
    {
        $this->assertStringStartsWith('LARAVEL', $this->runRouter('/'));
    }
}
