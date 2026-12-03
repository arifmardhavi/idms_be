<?php

namespace Tests\Feature;

use App\Models\HakAkses;
use App\Models\User;
use App\Models\UserHakAkses;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tymon\JWTAuth\Facades\JWTAuth;
use Tests\TestCase;

/**
 * Memastikan seluruh folder upload di public/ yang dipetakan pada
 * config/file_access.php benar-benar:
 * - punya route yang melewati middleware file.access,
 * - dipaksa masuk ke Laravel oleh .htaccess dan server.php,
 * - menolak guest / user tanpa permission dengan 404,
 * - mengizinkan user ber-permission membuka file yang terdaftar di DB.
 */
class FileAccessFoldersTest extends TestCase
{
    use DatabaseTransactions;

    /** @var array<int, string> */
    private array $createdFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->createdFiles as $path) {
            if (is_file($path)) {
                @unlink($path);
            }
        }

        parent::tearDown();
    }

    private function makeUser(array $permissions = [], int $status = 1): User
    {
        $suffix = bin2hex(random_bytes(5));
        $username = 'folder_access_'.$suffix;

        $user = User::create([
            'fullname' => 'Folder access test',
            'email' => $username.'@example.test',
            'username' => $username,
            'password' => 'secret123',
            'level_user' => 1,
            'status' => $status,
        ]);

        foreach ($permissions as $permission) {
            $hakAksesId = HakAkses::where('hak_akses', $permission)->value('id');
            $this->assertNotNull($hakAksesId, 'Seeder hak akses tidak ditemukan: '.$permission);

            UserHakAkses::create(['user_id' => $user->id, 'hak_akses_id' => $hakAksesId]);
        }

        return $user;
    }

    private function tokenFor(User $user): string
    {
        return JWTAuth::fromUser($user);
    }

    private function createFile(string $folder, string $filename, string $content = "%PDF-1.4\n% folder access test\n%%EOF"): string
    {
        $directory = public_path($folder);

        if (!is_dir($directory)) {
            mkdir($directory, 0777, true);
        }

        $path = $directory.'/'.$filename;
        file_put_contents($path, $content);
        $this->createdFiles[] = $path;

        return $path;
    }

    /** @return array<string, array{table: string, columns: array<int, string>, permissions: array<int, string>}> */
    private function folders(): array
    {
        return config('file_access.folders', []);
    }

    /** @return array<string, array{permissions: array<int, string>}> */
    private function zips(): array
    {
        return config('file_access.files', []);
    }

    private function folderRouteName(string $folder): string
    {
        return 'file.folder.'.str_replace(['/', '.'], '_', $folder);
    }

    private function zipRouteName(string $file): string
    {
        return 'file.zip.'.str_replace(['.', '-'], '_', $file);
    }

    /** @return array<int, string> */
    private function alternationTokens(string $content): array
    {
        preg_match_all('/\(\?:([a-z0-9_|]+)\)/', $content, $matches);

        $tokens = [];

        foreach ($matches[1] as $group) {
            foreach (explode('|', $group) as $token) {
                if ($token !== '') {
                    $tokens[$token] = true;
                }
            }
        }

        return array_keys($tokens);
    }

    public function test_protected_folder_config_is_not_empty(): void
    {
        $this->assertNotEmpty($this->folders(), 'config/file_access.php harus memetakan folder upload.');
    }

    public function test_protected_zip_config_is_not_empty(): void
    {
        $this->assertNotEmpty($this->zips(), 'config/file_access.php harus memetakan file ZIP di root public/.');
    }

    public function test_config_keys_are_safe(): void
    {
        foreach (array_keys($this->folders()) as $folder) {
            $this->assertMatchesRegularExpression(
                '#^[a-z0-9_]+(?:/[a-z0-9_]+)*$#',
                $folder,
                'Folder tidak boleh diawali/diakhiri slash atau mengandung segmen tidak aman: '.$folder
            );
        }

        foreach (array_keys($this->zips()) as $file) {
            $this->assertMatchesRegularExpression(
                '#^[a-z0-9_]+\.zip$#',
                $file,
                'Nama ZIP tidak valid: '.$file
            );
        }
    }

    public function test_configured_tables_and_columns_exist(): void
    {
        foreach ($this->folders() as $folder => $rule) {
            $this->assertNotEmpty($rule['permissions'], 'Permission kosong untuk folder: '.$folder);

            // Folder legacy boleh hanya dilindungi permission (tanpa registrasi DB).
            if (($rule['table'] ?? null) === null) {
                $this->assertSame([], $rule['columns'] ?? [], 'Folder tanpa tabel harus tanpa kolom: '.$folder);
                continue;
            }

            $this->assertTrue(Schema::hasTable($rule['table']), 'Tabel tidak ditemukan untuk '.$folder.': '.$rule['table']);
            $this->assertNotEmpty($rule['columns'], 'Kolom file kosong untuk folder: '.$folder);

            foreach ($rule['columns'] as $column) {
                $this->assertTrue(
                    Schema::hasColumn($rule['table'], $column),
                    'Kolom '.$rule['table'].'.'.$column.' tidak ditemukan (folder '.$folder.').'
                );
            }
        }
    }

    public function test_configured_permissions_exist(): void
    {
        $permissions = [];

        foreach ($this->folders() as $rule) {
            $permissions = array_merge($permissions, $rule['permissions']);
        }

        foreach ($this->zips() as $rule) {
            $permissions = array_merge($permissions, $rule['permissions']);
        }

        $permissions = array_values(array_unique($permissions));
        $existing = HakAkses::whereIn('hak_akses', $permissions)->pluck('hak_akses')->all();

        foreach ($permissions as $permission) {
            $this->assertContains($permission, $existing, 'Permission tidak ada di idms.hak_akses: '.$permission);
        }
    }

    public function test_every_configured_folder_has_a_route(): void
    {
        foreach (array_keys($this->folders()) as $folder) {
            $this->assertNotNull(
                Route::getRoutes()->getByName($this->folderRouteName($folder)),
                'Route file.folder belum terdaftar untuk folder: '.$folder
            );
        }
    }

    public function test_every_configured_zip_has_a_route(): void
    {
        foreach (array_keys($this->zips()) as $file) {
            $this->assertNotNull(
                Route::getRoutes()->getByName($this->zipRouteName($file)),
                'Route file.zip belum terdaftar untuk: '.$file
            );
        }
    }

    public function test_htaccess_and_server_php_cover_every_configured_prefix(): void
    {
        $htaccessTokens = $this->alternationTokens(file_get_contents(public_path('.htaccess')));
        $serverTokens = $this->alternationTokens(file_get_contents(base_path('server.php')));

        $topLevelFolders = array_unique(array_map(
            fn (string $folder) => explode('/', $folder)[0],
            array_keys($this->folders())
        ));

        foreach ($topLevelFolders as $prefix) {
            $this->assertContains($prefix, $htaccessTokens, 'Prefix folder belum ada di public/.htaccess: '.$prefix);
            $this->assertContains($prefix, $serverTokens, 'Prefix folder belum ada di server.php: '.$prefix);
        }

        foreach (array_keys($this->zips()) as $zip) {
            $base = substr($zip, 0, -4);

            $this->assertContains($base, $htaccessTokens, 'ZIP belum ada di public/.htaccess: '.$zip);
            $this->assertContains($base, $serverTokens, 'ZIP belum ada di server.php: '.$zip);
        }
    }

    public function test_guest_gets_404_for_every_configured_folder(): void
    {
        foreach (array_keys($this->folders()) as $folder) {
            $this->get('/'.$folder.'/guest_probe.pdf')->assertNotFound();
        }
    }

    public function test_user_without_permission_gets_404_for_every_configured_folder(): void
    {
        $token = $this->tokenFor($this->makeUser());

        foreach (array_keys($this->folders()) as $folder) {
            $this->withHeader('Authorization', 'Bearer '.$token)
                ->get('/'.$folder.'/no_permission_probe.pdf')
                ->assertNotFound();
        }
    }

    public function test_guest_gets_404_for_every_configured_zip(): void
    {
        foreach (array_keys($this->zips()) as $zip) {
            $this->get('/'.$zip)->assertNotFound();
        }
    }

    public function test_user_without_permission_gets_404_for_every_configured_zip(): void
    {
        $token = $this->tokenFor($this->makeUser());

        foreach (array_keys($this->zips()) as $zip) {
            $this->withHeader('Authorization', 'Bearer '.$token)
                ->get('/'.$zip)
                ->assertNotFound();
        }
    }

    public function test_authorized_user_can_open_simple_root_file(): void
    {
        $filename = 'folder_access_pid_'.bin2hex(random_bytes(6)).'.pdf';
        $this->createFile('p_id', $filename);
        DB::table('p_ids')->insert(['p_id_file' => $filename]);

        $token = $this->tokenFor($this->makeUser(['get_pid']));

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->get('/p_id/'.$filename)
            ->assertOk();

        $this->assertStringContainsString('pdf', strtolower($response->headers->get('Content-Type') ?? ''));
        $this->assertStringContainsString('private', $response->headers->get('Cache-Control') ?? '');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control') ?? '');
    }

    public function test_authorized_user_can_open_multi_column_file(): void
    {
        $ploId = DB::table('plos')->value('id');
        $tagNumberId = DB::table('tag_numbers')->value('id');

        if (!$ploId || !$tagNumberId) {
            $this->markTestSkipped('Data referensi plos/tag_numbers tidak tersedia.');
        }

        $filename = 'folder_access_coi_old_'.bin2hex(random_bytes(6)).'.pdf';
        $this->createFile('coi/certificates', $filename);

        DB::table('cois')->insert([
            'plo_id' => $ploId,
            'tag_number_id' => $tagNumberId,
            'no_certificate' => 'TEST/'.bin2hex(random_bytes(4)),
            'issue_date' => now()->toDateString(),
            'overdue_date' => now()->addYear()->toDateString(),
            'coi_old_certificate' => $filename,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $token = $this->tokenFor($this->makeUser(['get_coi']));

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->get('/coi/certificates/'.$filename)
            ->assertOk();
    }

    public function test_authorized_user_can_open_nested_file(): void
    {
        $engineeringDataId = DB::table('engineering_data')->value('id');

        if (!$engineeringDataId) {
            $this->markTestSkipped('Data referensi engineering_data tidak tersedia.');
        }

        $filename = 'folder_access_datasheet_'.bin2hex(random_bytes(6)).'.pdf';
        $this->createFile('engineering_data/datasheet', $filename);

        DB::table('datasheets')->insert([
            'engineering_data_id' => $engineeringDataId,
            'datasheet_file' => $filename,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $token = $this->tokenFor($this->makeUser(['get_equipment_data_sheet']));

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->get('/engineering_data/datasheet/'.$filename)
            ->assertOk();
    }

    public function test_authorized_user_can_open_contract_new_file(): void
    {
        $filename = 'folder_access_contract_'.bin2hex(random_bytes(6)).'.pdf';
        $this->createFile('contract_new', $filename);

        DB::table('contract_news')->insert([
            'no_vendor' => 'V-'.bin2hex(random_bytes(4)),
            'vendor_name' => 'Vendor Test',
            'no_contract' => 'C-'.bin2hex(random_bytes(4)),
            'contract_name' => 'Contract Test',
            'contract_type' => 1,
            'contract_price' => 1000,
            'contract_file' => $filename,
            'pengawas' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $token = $this->tokenFor($this->makeUser(['get_contract']));

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->get('/contract_new/'.$filename)
            ->assertOk();
    }

    public function test_or_permission_grants_access(): void
    {
        $laporanInspectionId = DB::table('laporan_inspections')->value('id');

        if (!$laporanInspectionId) {
            $this->markTestSkipped('Data referensi laporan_inspections tidak tersedia.');
        }

        $filename = 'folder_access_breakdown_'.bin2hex(random_bytes(6)).'.pdf';
        $this->createFile('laporan_inspection/breakdown_report', $filename);

        DB::table('breakdown_reports')->insert([
            'laporan_inspection_id' => $laporanInspectionId,
            'judul' => 'Breakdown Test',
            'breakdown_report_date' => now()->toDateString(),
            'laporan_file' => $filename,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $token = $this->tokenFor($this->makeUser(['get_laporan_inspection_breakdown_report_stationary']));

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->get('/laporan_inspection/breakdown_report/'.$filename)
            ->assertOk();
    }

    public function test_authorized_user_can_open_zip(): void
    {
        $path = public_path('coi_certificates.zip');
        $original = is_file($path) ? file_get_contents($path) : null;
        file_put_contents($path, "PK\x03\x04 folder access test");

        try {
            $token = $this->tokenFor($this->makeUser(['get_coi']));

            $this->withHeader('Authorization', 'Bearer '.$token)
                ->get('/coi_certificates.zip')
                ->assertOk();
        } finally {
            if ($original !== null) {
                file_put_contents($path, $original);
            } else {
                @unlink($path);
            }
        }
    }

    public function test_authorized_user_gets_404_for_unregistered_file(): void
    {
        $token = $this->tokenFor($this->makeUser(['get_pid']));

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->get('/p_id/unregistered_'.bin2hex(random_bytes(6)).'.pdf')
            ->assertNotFound();
    }

    public function test_path_traversal_returns_404(): void
    {
        $token = $this->tokenFor($this->makeUser(['get_pid']));

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->get('/p_id/..%2Funregistered.pdf')
            ->assertNotFound();
    }
}
