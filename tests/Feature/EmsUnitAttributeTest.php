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
