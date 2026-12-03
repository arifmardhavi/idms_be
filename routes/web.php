<?php

use App\Http\Controllers\FileAccessController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    return view('welcome');
});

/*
 * Folder upload sensitif dipaksa melewati Laravel oleh public/.htaccess dan
 * server.php, lalu dilayani oleh satu controller generik ini. Daftar folder,
 * kolom DB, dan permission-nya ada di config/file_access.php.
 */
foreach (config('file_access.folders', []) as $folder => $rule) {
    Route::get('/'.$folder.'/{filename}', [FileAccessController::class, 'serve'])
        ->where('filename', '[^/]+')
        ->defaults('folder', $folder)
        ->name('file.folder.'.str_replace(['/', '.'], '_', $folder))
        ->middleware('file.access:'.implode('|', $rule['permissions']));
}

foreach (config('file_access.files', []) as $file => $rule) {
    Route::get('/'.$file, [FileAccessController::class, 'serveZip'])
        ->defaults('file', $file)
        ->name('file.zip.'.str_replace(['.', '-'], '_', $file))
        ->middleware('file.access:'.implode('|', $rule['permissions']));
}
