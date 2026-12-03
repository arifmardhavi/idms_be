<?php

namespace App\Http\Controllers;

use App\Helpers\FileHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FileAccessController extends Controller
{
    /**
     * Sajikan file dari folder upload yang terdaftar di config/file_access.php.
     *
     * Nama file harus aman (tanpa traversal) dan, jika aturan punya tabel,
     * harus benar-benar terdaftar pada kolom yang ditentukan. Pemeriksaan
     * permission dilakukan lebih dulu oleh middleware file.access.
     */
    public function serve(Request $request)
    {
        $folder = (string) $request->route('folder');
        $rule = config('file_access.folders', [])[$folder] ?? null;

        if (!is_array($rule)) {
            abort(404);
        }

        $filename = (string) $request->route('filename');

        if (!FileHelper::isSafeFileName($filename)) {
            abort(404);
        }

        $table = $rule['table'] ?? null;

        if ($table !== null && !$this->isRegistered($table, $rule['columns'] ?? [], $filename)) {
            abort(404);
        }

        return $this->stream(public_path($folder.'/'.$filename));
    }

    /**
     * Sajikan file ZIP di root public/ yang namanya terdaftar di config.
     */
    public function serveZip(Request $request)
    {
        $file = (string) $request->route('file');

        if (!is_array(config('file_access.files', [])[$file] ?? null)) {
            abort(404);
        }

        return $this->stream(public_path($file));
    }

    private function isRegistered(string $table, array $columns, string $filename): bool
    {
        if ($columns === []) {
            return false;
        }

        return DB::table($table)
            ->where(function ($query) use ($columns, $filename) {
                foreach ($columns as $column) {
                    $query->orWhere($column, $filename);
                }
            })
            ->exists();
    }

    private function stream(string $path)
    {
        if (!is_file($path)) {
            abort(404);
        }

        $response = response()->file($path, ['Cache-Control' => 'private, no-store']);
        $response->setPrivate()->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}
