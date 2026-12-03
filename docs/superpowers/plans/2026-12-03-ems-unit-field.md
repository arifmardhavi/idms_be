# EMS Unit Field Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Menambahkan field top-level `unit` (nama unit) pada setiap objek EMS di response API, diambil dari relasi `tag_number.unit`.

**Architecture:** Model `Ems` menambahkan appended attribute `unit` lewat accessor. Controller meng-eager-load `tag_number.unit` agar tidak N+1, lalu menyembunyikan nested `unit` pada objek `tag_number` sebelum response dikirim.

**Tech Stack:** Laravel 10 (PHP), MySQL, PHPUnit / Laravel Test (DatabaseTransactions + JWT).

## Global Constraints

- Field bernama `unit`, bertipe string, berisi `unit_name` dari relasi `tag_number.unit`.
- `unit` hanya di top-level objek EMS; objek `tag_number` TIDAK boleh memiliki key `unit`.
- Semua endpoint yang mengembalikan objek EMS wajib eager-load `tag_number.unit`: `index`, `show`, `store`, `update`, `showByTagNumber`.
- Tidak mengubah skema database, relasi model, validasi input, atau field `rev`.
- Pengujian memakai MySQL `idms` sesuai `.env`.

---

### Task 1: Appended `unit`, eager loading, dan penyembunyian nested unit

**Files:**
- Modify: `app/Models/Ems.php:12-17`
- Modify: `app/Http/Controllers/EmsController.php:24`, `:54-58`, `:95-102`, `:117`, `:124-128`, `:171-177`, `:220-228`
- Create: `tests/Feature/EmsUnitAttributeTest.php`
- Modify: `docs/idms-documentation/15-api-reference.md:1633-1635`

**Interfaces:**
- Consumes: relasi `Ems::tag_number()` dan `Tag_number::unit()` yang sudah ada.
- Produces: seri JSON EMS dengan `data.unit` (string) dan `data.tag_number` tanpa key `unit`.

- [ ] **Step 1: Buat file test yang masih gagal**

Buat `tests/Feature/EmsUnitAttributeTest.php` dengan isi lengkap:

```php
<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Ems;
use App\Models\Tag_number;
use App\Models\Type;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

class EmsUnitAttributeTest extends TestCase
{
    use DatabaseTransactions;

    private string $unitName = '';

    private function tagNumber(): Tag_number
    {
        $suffix = bin2hex(random_bytes(5));
        $this->unitName = 'Unit EMS Test '.$suffix;

        $category = Category::create(['category_name' => 'ems unit test '.$suffix]);
        $type = Type::create([
            'type_name' => 'ems unit test '.$suffix,
            'category_id' => $category->id,
        ]);
        $unit = Unit::create(['unit_name' => $this->unitName]);

        return Tag_number::create([
            'unit_id' => $unit->id,
            'type_id' => $type->id,
            'tag_number' => 'EMS-UNIT-TEST-'.$suffix,
        ]);
    }

    /** @return array<string, string> */
    private function authHeaders(): array
    {
        $suffix = bin2hex(random_bytes(5));

        $user = User::create([
            'fullname' => 'EMS unit test',
            'email' => 'ems_unit_'.$suffix.'@example.test',
            'username' => 'ems_unit_'.$suffix,
            'password' => 'secret123',
            'level_user' => 1,
            'status' => 1,
        ]);

        return ['Authorization' => 'Bearer '.JWTAuth::fromUser($user)];
    }

    public function test_show_endpoint_includes_unit_name_without_nested_unit(): void
    {
        $tagNumber = $this->tagNumber();
        $ems = Ems::create([
            'tag_number_id' => $tagNumber->id,
            'no_ems' => 'EMS-UNIT-001',
            'tanggal' => '2026-12-03',
        ]);

        $response = $this->withHeaders($this->authHeaders())
            ->getJson('/api/ems/'.$ems->id);

        $response->assertOk()
            ->assertJsonPath('data.unit', $this->unitName)
            ->assertJsonMissingPath('data.tag_number.unit');
    }

    public function test_index_endpoint_includes_unit_name_without_nested_unit(): void
    {
        $tagNumber = $this->tagNumber();
        $ems = Ems::create([
            'tag_number_id' => $tagNumber->id,
            'no_ems' => 'EMS-UNIT-002',
            'tanggal' => '2026-12-03',
        ]);

        $response = $this->withHeaders($this->authHeaders())->getJson('/api/ems');
        $response->assertOk();

        $item = collect($response->json('data'))->firstWhere('id', $ems->id);

        $this->assertNotNull($item);
        $this->assertSame($this->unitName, $item['unit']);
        $this->assertArrayNotHasKey('unit', $item['tag_number']);
    }

    public function test_store_endpoint_includes_unit_name_without_nested_unit(): void
    {
        $tagNumber = $this->tagNumber();

        $response = $this->withHeaders($this->authHeaders())->postJson('/api/ems', [
            'tag_number_id' => $tagNumber->id,
            'no_ems' => 'EMS-UNIT-003',
            'tanggal' => '2026-12-03',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.unit', $this->unitName)
            ->assertJsonMissingPath('data.tag_number.unit');
    }

    public function test_update_endpoint_includes_unit_name_without_nested_unit(): void
    {
        $tagNumber = $this->tagNumber();
        $ems = Ems::create([
            'tag_number_id' => $tagNumber->id,
            'no_ems' => 'EMS-UNIT-004',
            'tanggal' => '2026-12-03',
            'rev' => '1',
        ]);

        $response = $this->withHeaders($this->authHeaders())
            ->putJson('/api/ems/'.$ems->id, ['no_ems' => 'EMS-UNIT-004-UPDATED']);

        $response->assertOk()
            ->assertJsonPath('data.unit', $this->unitName)
            ->assertJsonMissingPath('data.tag_number.unit');
    }

    public function test_show_by_tag_number_endpoint_includes_unit_name(): void
    {
        $tagNumber = $this->tagNumber();
        $ems = Ems::create([
            'tag_number_id' => $tagNumber->id,
            'no_ems' => 'EMS-UNIT-005',
            'tanggal' => '2026-12-03',
        ]);

        $response = $this->withHeaders($this->authHeaders())
            ->getJson('/api/ems/tag_number/'.$tagNumber->id);
        $response->assertOk();

        $item = collect($response->json('data'))->firstWhere('id', $ems->id);

        $this->assertNotNull($item);
        $this->assertSame($this->unitName, $item['unit']);
        $this->assertArrayNotHasKey('unit', $item['tag_number']);
    }

    public function test_index_endpoint_eager_loads_units(): void
    {
        $tagNumber = $this->tagNumber();

        Ems::create([
            'tag_number_id' => $tagNumber->id,
            'no_ems' => 'EMS-UNIT-006',
            'tanggal' => '2026-12-03',
        ]);
        Ems::create([
            'tag_number_id' => $tagNumber->id,
            'no_ems' => 'EMS-UNIT-007',
            'tanggal' => '2026-12-03',
        ]);

        DB::enableQueryLog();
        $this->withHeaders($this->authHeaders())->getJson('/api/ems')->assertOk();
        $unitQueries = collect(DB::getQueryLog())
            ->filter(fn ($query) => str_contains($query['query'], 'from `units`'))
            ->count();
        DB::disableQueryLog();

        $this->assertSame(1, $unitQueries);
    }
}
```

- [ ] **Step 2: Jalankan test untuk memastikan gagal**

Run: `php artisan test --filter=EmsUnitAttributeTest`
Expected: FAIL — `data.unit` tidak ada / `assertJsonPath` gagal pada test endpoint; test N+1 kemungkinan gagal karena unit di-query per baris.

- [ ] **Step 3: Tambah appended attribute dan accessor di model `Ems`**

Pada `app/Models/Ems.php`, ubah blok:

```php
    protected $fillable = [
        'tag_number_id',
        'no_ems',
        'rev',
        'tanggal',
        'ems_file',
    ];
```

menjadi:

```php
    protected $fillable = [
        'tag_number_id',
        'no_ems',
        'rev',
        'tanggal',
        'ems_file',
    ];

    protected $appends = ['unit'];

    public function getUnitAttribute()
    {
        return $this->tag_number?->unit?->unit_name;
    }
```

- [ ] **Step 4: Eager-load `tag_number.unit` di `index()` dan sembunyikan nested unit**

Pada `app/Http/Controllers/EmsController.php`, ubah baris:

```php
        $query = Ems::with(['tag_number'])
            ->orderBy($sortBy, $sortOrder);
```

menjadi:

```php
        $query = Ems::with(['tag_number.unit'])
            ->orderBy($sortBy, $sortOrder);
```

Lalu ubah blok pagination:

```php
        if ($perPage) {
            $ems = $query->paginate($perPage);
        } else {
            $ems = $query->get();
        }
```

menjadi:

```php
        if ($perPage) {
            $ems = $query->paginate($perPage);
            $ems->getCollection()->each(function ($item) {
                $item->tag_number?->makeHidden('unit');
            });
        } else {
            $ems = $query->get();
            $ems->each(function ($item) {
                $item->tag_number?->makeHidden('unit');
            });
        }
```

- [ ] **Step 5: Eager-load dan sembunyikan nested unit di `store()`**

Pada `app/Http/Controllers/EmsController.php`, ubah blok:

```php
            $ems = Ems::create($validatedData);
            $ems->refresh();

            return response()->json([
                'success' => true,
                'message' => 'EMS created successfully.',
                'data' => $ems->load('tag_number'),
            ], 201);
```

menjadi:

```php
            $ems = Ems::create($validatedData);
            $ems->refresh();
            $ems->load('tag_number.unit');
            $ems->tag_number?->makeHidden('unit');

            return response()->json([
                'success' => true,
                'message' => 'EMS created successfully.',
                'data' => $ems,
            ], 201);
```

- [ ] **Step 6: Eager-load dan sembunyikan nested unit di `show()`**

Pada `app/Http/Controllers/EmsController.php`, ubah:

```php
        $ems = Ems::with(['tag_number'])->find($id);

        if (!$ems) {
```

menjadi:

```php
        $ems = Ems::with(['tag_number.unit'])->find($id);

        if (!$ems) {
```

Lalu sebelum `return response()->json([` pada method `show()`, tambahkan:

```php
        $ems->tag_number?->makeHidden('unit');

```

- [ ] **Step 7: Eager-load dan sembunyikan nested unit di `update()`**

Pada `app/Http/Controllers/EmsController.php`, ubah blok:

```php
            $ems->update($validatedData);

            return response()->json([
                'success' => true,
                'message' => 'EMS updated successfully.',
                'data' => $ems->load('tag_number'),
            ], 200);
```

menjadi:

```php
            $ems->update($validatedData);
            $ems->load('tag_number.unit');
            $ems->tag_number?->makeHidden('unit');

            return response()->json([
                'success' => true,
                'message' => 'EMS updated successfully.',
                'data' => $ems,
            ], 200);
```

- [ ] **Step 8: Eager-load dan sembunyikan nested unit di `showByTagNumber()`**

Pada `app/Http/Controllers/EmsController.php`, ubah blok:

```php
        $ems = Ems::with(['tag_number'])
            ->where('tag_number_id', $tag_number_id)
            ->get();

        return response()->json([
```

menjadi:

```php
        $ems = Ems::with(['tag_number.unit'])
            ->where('tag_number_id', $tag_number_id)
            ->get();

        $ems->each(function ($item) {
            $item->tag_number?->makeHidden('unit');
        });

        return response()->json([
```

- [ ] **Step 9: Jalankan test sampai lulus**

Run: `php artisan test --filter=EmsUnitAttributeTest`
Expected: PASS (6 tests).

- [ ] **Step 10: Update dokumentasi API reference**

Pada `docs/idms-documentation/15-api-reference.md`, setelah tabel **Query Parameters pada `GET /api/ems`** dan sebelum garis `---`, tambahkan:

```markdown
> **Response:** setiap objek EMS menyertakan field top-level `unit` berisi nama unit (`unit_name`) dari relasi `tag_number`. Objek `tag_number` tidak menyertakan nested `unit`.
```

- [ ] **Step 11: Commit**

```bash
git add app/Models/Ems.php app/Http/Controllers/EmsController.php tests/Feature/EmsUnitAttributeTest.php docs/idms-documentation/15-api-reference.md
git commit -m "feat(ems): add top-level unit field from tag number"
```

---

### Task 2: Verifikasi akhir

**Files:** tidak ada perubahan file.

**Interfaces:**
- Consumes: seluruh perubahan Task 1.
- Produces: bukti test suite lulus dan response sesuai.

- [ ] **Step 1: Jalankan seluruh test suite**

Run: `php artisan test`
Expected: PASS (seluruh test, termasuk 6 test `EmsUnitAttributeTest`).

- [ ] **Step 2: Cek bentuk response secara langsung**

Run: `php artisan test --filter=EmsUnitAttributeTest --testdox`
Expected: semua nama test lulus; tidak ada kegagalan terkait `unit` atau nested `unit`.

- [ ] **Step 3: Pastikan tidak ada perubahan tak terduga**

Run: `git status --short`
Expected: hanya file yang sengaja diubah pada Task 1 yang muncul (atau working tree bersih setelah commit).

- [ ] **Step 4: Tandai rencana selesai**

Centang seluruh checkbox pada file rencana ini setelah semua verifikasi lolos.
