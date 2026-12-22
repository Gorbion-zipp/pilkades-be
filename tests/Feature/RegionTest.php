<?php

use App\Models\Admin;
use App\Models\Region;
use App\Models\Voter;
use App\Services\JwtService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\UsesMongo;

uses(UsesMongo::class);

function regionAdminToken(): string
{
    $admin = Admin::create([
        'name' => 'Admin Wilayah',
        'username' => 'admin_region_'.uniqid(),
        'password' => bcrypt('rahasia'),
    ]);

    return JwtService::create((string) $admin->_id, 'admin');
}

it('membuat hierarki wilayah bali dari kabupaten sampai banjar', function () {
    $token = regionAdminToken();

    $kab = $this->withToken($token)->postJson('/api/v1/admin/regions', [
        'name' => 'Kabupaten Gianyar',
        'level' => 'kabupaten',
        'code' => '5104',
    ])->assertCreated()->json('region');

    $kec = $this->withToken($token)->postJson('/api/v1/admin/regions', [
        'name' => 'Kecamatan Ubud',
        'level' => 'kecamatan',
        'parent_id' => $kab['id'],
    ])->assertCreated()->json('region');

    $kel = $this->withToken($token)->postJson('/api/v1/admin/regions', [
        'name' => 'Desa Sayan',
        'level' => 'kelurahan',
        'parent_id' => $kec['id'],
    ])->assertCreated()->json('region');

    $banjar = $this->withToken($token)->postJson('/api/v1/admin/regions', [
        'name' => 'Banjar Penestanan',
        'level' => 'banjar',
        'parent_id' => $kel['id'],
    ])->assertCreated()->json('region');

    expect($banjar['kabupaten_id'])->toBe($kab['id']);
    expect($banjar['kecamatan_id'])->toBe($kec['id']);
    expect($banjar['kelurahan_id'])->toBe($kel['id']);
});

it('menolak pembuatan sub wilayah jika level induk salah', function () {
    $token = regionAdminToken();

    $kab = $this->withToken($token)->postJson('/api/v1/admin/regions', [
        'name' => 'Kabupaten Badung',
        'level' => 'kabupaten',
    ])->assertCreated()->json('region');

    $this->withToken($token)->postJson('/api/v1/admin/regions', [
        'name' => 'Banjar Langsung',
        'level' => 'banjar',
        'parent_id' => $kab['id'],
    ])->assertStatus(422);
});

it('mencegah penghapusan wilayah yang masih memiliki sub wilayah atau dpt', function () {
    $token = regionAdminToken();

    $kab = Region::create(['name' => 'Kabupaten Badung', 'level' => 'kabupaten', 'parent_id' => null]);
    $kec = Region::create(['name' => 'Kecamatan Kuta', 'level' => 'kecamatan', 'parent_id' => (string) $kab->_id, 'kabupaten_id' => (string) $kab->_id]);
    $kel = Region::create(['name' => 'Kelurahan Kuta', 'level' => 'kelurahan', 'parent_id' => (string) $kec->_id, 'kabupaten_id' => (string) $kab->_id, 'kecamatan_id' => (string) $kec->_id]);
    $banjar = Region::create(['name' => 'Banjar Pande Mas', 'level' => 'banjar', 'parent_id' => (string) $kel->_id, 'kabupaten_id' => (string) $kab->_id, 'kecamatan_id' => (string) $kec->_id, 'kelurahan_id' => (string) $kel->_id]);

    $this->withToken($token)->deleteJson('/api/v1/admin/regions/'.$kab->_id)->assertStatus(422);

    Voter::create([
        'nik' => '5103010101900001',
        'name' => 'Wayan Pande',
        'birth_date' => '1990-01-01',
        'kabupaten_id' => (string) $kab->_id,
        'kecamatan_id' => (string) $kec->_id,
        'kelurahan_id' => (string) $kel->_id,
        'banjar_id' => (string) $banjar->_id,
        'has_voted' => false,
    ]);

    $this->withToken($token)->deleteJson('/api/v1/admin/regions/'.$banjar->_id)->assertStatus(422);
});

it('menyinkronkan wilayah bali dari api secara idempoten tanpa menghapus banjar', function () {
    $token = regionAdminToken();

    $existingKab = Region::create(['name' => 'Kabupaten Badung', 'level' => 'kabupaten', 'code' => '5103']);
    $existingKec = Region::create([
        'name' => 'Kecamatan Kuta Utara',
        'level' => 'kecamatan',
        'parent_id' => (string) $existingKab->_id,
        'kabupaten_id' => (string) $existingKab->_id,
    ]);
    $existingKel = Region::create([
        'name' => 'Desa Canggu',
        'level' => 'kelurahan',
        'parent_id' => (string) $existingKec->_id,
        'kabupaten_id' => (string) $existingKab->_id,
        'kecamatan_id' => (string) $existingKec->_id,
    ]);
    $existingBanjar = Region::create([
        'name' => 'Banjar Canggu',
        'level' => 'banjar',
        'parent_id' => (string) $existingKel->_id,
        'kabupaten_id' => (string) $existingKab->_id,
        'kecamatan_id' => (string) $existingKec->_id,
        'kelurahan_id' => (string) $existingKel->_id,
    ]);

    Http::fake([
        'https://www.emsifa.com/api-wilayah-indonesia/api/regencies/51.json' => Http::response([
            ['id' => '5103', 'province_id' => '51', 'name' => 'KABUPATEN BADUNG'],
        ]),
        'https://www.emsifa.com/api-wilayah-indonesia/api/districts/5103.json' => Http::response([
            ['id' => '5103030', 'regency_id' => '5103', 'name' => 'KUTA UTARA'],
        ]),
        'https://www.emsifa.com/api-wilayah-indonesia/api/villages/5103030.json' => Http::response([
            ['id' => '5103030001', 'district_id' => '5103030', 'name' => 'CANGGU'],
            ['id' => '5103030002', 'district_id' => '5103030', 'name' => 'DALUNG'],
        ]),
    ]);

    $res = $this->withToken($token)->postJson('/api/v1/admin/regions/sync-bali');
    $res->assertOk()
        ->assertJsonPath('stats.kabupaten.existing', 1)
        ->assertJsonPath('stats.kecamatan.existing', 1)
        ->assertJsonPath('stats.kelurahan.existing', 1)
        ->assertJsonPath('stats.kelurahan.created', 1);

    expect(Region::where('level', 'kelurahan')->count())->toBe(2);
    expect(Region::find((string) $existingBanjar->_id))->not->toBeNull();
});
