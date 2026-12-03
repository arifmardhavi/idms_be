# Design: Tambah Field `unit` pada API EMS

## Ringkasan

Menambahkan field `unit` bertipe string pada setiap objek EMS di response API. Nilainya diambil dari `tag_number.unit.unit_name` (relasi `Ems` → `Tag_number` → `Unit`). Field ditempatkan di top-level objek EMS, dan objek `tag_number` tidak boleh menampilkan nested `unit`.

## Keputusan

- **Lokasi field:** top-level `data.unit` pada setiap objek EMS.
- **Isi field:** nama unit (`unit_name`, string), bukan objek unit.
- **Tanpa nested:** objek `tag_number` di response tidak memuat key `unit`.
- **Sumber data:** relasi `Ems::tag_number` lalu `Tag_number::unit`.
- **Pendekatan:** model append + accessor (mengikuti pola `EngineeringData`), dengan eager loading `tag_number.unit` agar tidak N+1. Nested `unit` disembunyikan saat penyusunan response.

## Komponen yang Diubah

### 1. Model `app/Models/Ems.php`

- Tambah `protected $appends = ['unit'];`.
- Tambah accessor:

```php
public function getUnitAttribute()
{
    return $this->tag_number?->unit?->unit_name;
}
```

Accessor memakai relasi yang sudah di-eager-load, sehingga tidak menambah query per baris.

### 2. Controller `app/Http/Controllers/EmsController.php`

Semua endpoint yang mengembalikan objek EMS meng-eager-load `tag_number.unit`:

- `index()`: `Ems::with(['tag_number.unit'])`.
- `show()`: `Ems::with(['tag_number.unit'])->find($id)`.
- `showByTagNumber()`: `Ems::with(['tag_number.unit'])`.
- `store()`: `$ems->load('tag_number.unit')` (setelah `refresh()`).
- `update()`: `$ems->load('tag_number.unit')`.

Setelah data diambil dan sebelum response dikirim, nested `unit` pada `tag_number` disembunyikan:

- Untuk koleksi: iterasi item lalu `$item->tag_number?->makeHidden('unit')`.
- Untuk paginator: lakukan pada `getCollection()`.
- Untuk objek tunggal: `$ems->tag_number?->makeHidden('unit')`.

`makeHidden('unit')` hanya memengaruhi serialisasi; accessor `unit` tetap bisa membaca relasi yang sudah dimuat.

### 3. Dokumentasi `docs/idms-documentation/15-api-reference.md`

Pada bagian EMS, tambahkan catatan bahwa response menyertakan field `unit` berisi `unit_name` dari relasi `tag_number`, dan objek `tag_number` tidak menyertakan nested `unit`.

## Contoh Response

```json
{
  "success": true,
  "message": "EMS retrieved successfully.",
  "data": {
    "id": 1,
    "tag_number_id": 7,
    "no_ems": "EMS-2026-001",
    "rev": "0",
    "tanggal": "2026-11-28",
    "ems_file": null,
    "unit": "Pipa Penyalur",
    "tag_number": {
      "id": 7,
      "unit_id": 3,
      "type_id": 2,
      "tag_number": "TAG-001"
    }
  }
}
```

## Testing

File baru: `tests/Feature/EmsUnitAttributeTest.php` (DatabaseTransactions + JWT seperti test EMS yang ada).

- `test_show_endpoint_includes_unit_name`: GET `/api/ems/{id}` → `data.unit` sama dengan `unit_name`, dan `data.tag_number.unit` tidak ada.
- `test_index_endpoint_includes_unit_name`: GET `/api/ems` → item EMS terkait punya `unit` yang benar dan `tag_number` tanpa `unit`.
- `test_store_endpoint_includes_unit_name`: POST `/api/ems` → `data.unit` benar.
- `test_update_endpoint_includes_unit_name`: PUT `/api/ems/{id}` → `data.unit` benar.
- `test_show_by_tag_number_endpoint_includes_unit_name`: GET `/api/ems/tag_number/{id}` → item punya `unit` benar.

## Non-Goals

- Tidak menambah kolom database baru.
- Tidak mengubah relasi `Tag_number::unit()` atau `Ems::tag_number()`.
- Tidak mengubah endpoint download dan logika search/filter/sort.
- Tidak mengubah field `rev` atau validasi input.
