<?php

use App\Models\KritikSaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

it('menerima aduan tanpa login dan menyimpan status baru', function () {
    $this->postJson('/api/aduan', [
        'kategori' => 'saran',
        'pesan' => 'Sediakan tempat pengumpulan buku.',
        'status' => 'selesai',
    ])->assertCreated()
        ->assertJsonPath('data.kategori', 'SARAN')
        ->assertJsonPath('data.status', 'masuk');

    $this->assertDatabaseHas('kritik_saran', [
        'pesan' => 'Sediakan tempat pengumpulan buku.',
        'nama' => null,
        'status' => 'BARU',
    ]);
});

it('menolak pesan yang kosong atau terlalu panjang', function (string $pesan) {
    $this->postJson('/api/aduan', [
        'kategori' => 'SARAN',
        'pesan' => $pesan,
    ])->assertUnprocessable()->assertJsonValidationErrors('pesan');
})->with(['kosong' => [''], '1001 karakter' => [str_repeat('a', 1001)]]);

it('menolak kiriman keenam dalam satu menit untuk IP yang sama', function () {
    $data = ['kategori' => 'MASUKAN', 'pesan' => 'Contoh pengujian pembatasan kiriman.'];
    $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.10']);

    for ($kiriman = 0; $kiriman < 5; $kiriman++) {
        $this->postJson('/api/aduan', $data)->assertCreated();
    }

    $this->postJson('/api/aduan', $data)->assertTooManyRequests();
    $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.11'])
        ->postJson('/api/aduan', $data)->assertCreated();
});

it('menolak akses pengunjung pada rute kelola aduan dengan respons JSON', function () {
    $this->get('/api/aduan')->assertUnauthorized()->assertJsonPath('success', false);
    $this->getJson('/api/aduan/1')->assertUnauthorized();
    $this->patchJson('/api/aduan/1', ['status' => 'selesai'])->assertUnauthorized();
});

it('menolak staf yang mencoba mengelola aduan', function () {
    Sanctum::actingAs(User::factory()->create(['role' => 'STAFF', 'status' => 'AKTIF']));

    $this->getJson('/api/aduan')->assertForbidden()->assertJsonPath('message', 'Akses ditolak.');
    $this->getJson('/api/aduan/1')->assertForbidden();
    $this->patchJson('/api/aduan/1', ['status' => 'selesai'])->assertForbidden();
});

it('menolak sekretaris yang akunnya nonaktif', function () {
    Sanctum::actingAs(User::factory()->create(['role' => 'SEKRETARIS', 'status' => 'NONAKTIF']));

    $this->getJson('/api/aduan')->assertForbidden()->assertJsonPath('message', 'Akun tidak aktif.');
    $this->patchJson('/api/aduan/1', ['status' => 'selesai'])->assertForbidden();
});

it('menampilkan aduan terbaru yang cocok dengan kedua filter untuk sekretaris', function () {
    $this->actingAs(User::factory()->create(['role' => 'SEKRETARIS', 'status' => 'AKTIF']), 'web');
    $aduanLama = KritikSaran::create(['kategori' => 'KRITIK', 'pesan' => 'Contoh kritik pertama.', 'status' => 'DIBACA']);
    $aduanBaru = KritikSaran::create(['kategori' => 'KRITIK', 'pesan' => 'Contoh kritik kedua.', 'status' => 'DIBACA']);
    KritikSaran::create(['kategori' => 'KRITIK', 'pesan' => 'Contoh kritik baru masuk.', 'status' => 'BARU']);
    KritikSaran::create(['kategori' => 'SARAN', 'pesan' => 'Contoh saran diproses.', 'status' => 'DIBACA']);

    $this->getJson('/api/aduan?status=diproses&kategori=kritik')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.id_kritik_saran', $aduanBaru->getKey())
        ->assertJsonPath('data.1.id_kritik_saran', $aduanLama->getKey())
        ->assertJsonPath('data.0.status', 'diproses');
});

it('membuka detail dengan token admin dan mengembalikan 404 untuk ID yang tidak ada', function () {
    $admin = User::factory()->create(['role' => 'ADMIN']);
    $aduan = KritikSaran::create(['kategori' => 'SARAN', 'pesan' => 'Contoh saran.', 'status' => 'BARU']);

    $this->withToken($admin->createToken('Postman lokal')->plainTextToken)
        ->getJson('/api/aduan/'.$aduan->getKey())
        ->assertOk()
        ->assertJsonPath('data.pesan', 'Contoh saran.');

    $this->getJson('/api/aduan/999999')->assertNotFound();
});

it('mencatat tanggapan, penanggap, dan waktu ketika sekretaris membalas', function () {
    $sekretaris = User::factory()->create(['role' => 'SEKRETARIS', 'status' => 'AKTIF']);
    $this->actingAs($sekretaris, 'web');
    $aduan = KritikSaran::create(['kategori' => 'SARAN', 'pesan' => 'Contoh saran.', 'status' => 'BARU']);
    $alamat = '/api/aduan/'.$aduan->getKey();
    $this->freezeSecond();

    $this->patchJson($alamat, [
        'status' => 'selesai',
        'tanggapan' => 'Terima kasih, saran telah ditindaklanjuti.',
    ])->assertOk()
        ->assertJsonPath('data.status', 'selesai')
        ->assertJsonPath('data.ditanggapi_oleh', $sekretaris->id);

    $aduan->refresh();
    expect($aduan->status)->toBe('SELESAI')
        ->and($aduan->tanggapan)->toBe('Terima kasih, saran telah ditindaklanjuti.')
        ->and($aduan->penanggap->is($sekretaris))->toBeTrue()
        ->and($aduan->ditanggapi_pada->equalTo(now()))->toBeTrue();

    $this->travel(1)->minute();
    $this->patchJson($alamat, ['status' => 'diproses'])->assertOk();
    expect($aduan->fresh()->ditanggapi_pada->equalTo($aduan->ditanggapi_pada))->toBeTrue();
});

it('menyajikan form publik dan dialog sekretaris dari Blade', function () {
    $this->get('/kritik-saran')->assertOk()
        ->assertSee('id="feedbackForm"', false)
        ->assertSee('session-auth.js" data-public', false)
        ->assertSee('/frontend/js/aduan-form.js', false);

    $this->actingAs(User::factory()->make(['role' => 'SEKRETARIS', 'status' => 'AKTIF']), 'web')
        ->get('/dashboard/sekretaris/kritik-saran')->assertOk()
        ->assertSee('id="aduan-editor"', false)
        ->assertSee('/frontend/js/aduan-admin.js', false)
        ->assertSee('/dashboard/sekretaris/kritik-saran" class="active"', false);
});
