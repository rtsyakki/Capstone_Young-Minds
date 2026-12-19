<?php

namespace Tests\Feature;

use App\Models\MutasiStok;
use App\Models\Peringatan;
use App\Models\Transaksi;
use App\Services\StokService;
use App\Services\TransaksiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class HakAksesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->induk();

        // Sedikit data di kedua cabang supaya pembatasan cabang bisa diuji.
        $stok = app(StokService::class);
        foreach (['SKP' => 'koordinator.sukapura', 'SKB' => 'koordinator.sukabirus'] as $kode => $email) {
            foreach (['SBN' => 20, 'PRF-NGT' => 5] as $bahan => $jumlah) {
                $stok->terima($this->cabang($kode)->id, $this->bahan($bahan)->id, $jumlah, $this->pengguna($email));
            }
        }
    }

    private function isiTransaksi(array $ubah = []): array
    {
        return array_merge([
            'nama_pelanggan' => 'Bu Ani',
            'no_telepon' => '0812-0000-0001',
            'jenis_kelamin' => 'P',
            'cabang_id' => $this->cabang('SKP')->id,
            'layanan_id' => $this->layanan('KLO')->id,
            'parfum_id' => $this->bahan('PRF-NGT')->id,
            'berat' => '10',
            'metode_bayar' => 'cash',
        ], $ubah);
    }

    private function isiUbah(array $ubah = []): array
    {
        return array_merge([
            'nama_pelanggan' => 'Bu Ani',
            'no_telepon' => '081200000001',
            'jenis_kelamin' => 'P',
            'metode_bayar' => 'cash',
            'status_bayar' => 'belum',
        ], $ubah);
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        foreach (['/', '/dasbor', '/transaksi/baru', '/persediaan', '/peringatan', '/pengaturan'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_login_mengarahkan_sesuai_peran(): void
    {
        $this->post('/login', ['email' => 'koordinator.sukapura@zyngga.test', 'password' => 'zyngga123'])
            ->assertRedirect(route('dasbor'));
        $this->post('/logout');

        $this->post('/login', ['email' => 'pemilik@zyngga.test', 'password' => 'zyngga123'])
            ->assertRedirect(route('dasbor'));
    }

    public function test_kata_sandi_salah_ditolak(): void
    {
        $this->post('/login', ['email' => 'pemilik@zyngga.test', 'password' => 'salah'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_akun_nonaktif_tidak_bisa_masuk(): void
    {
        $this->pengguna('koordinator.sukapura')->update(['aktif' => false]);

        $this->post('/login', ['email' => 'koordinator.sukapura@zyngga.test', 'password' => 'zyngga123'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public static function matriks(): array
    {
        //                       dasbor  input  rekap  stok  peringatan  pengaturan
        return [
            'pemilik' => ['pemilik', [200, 200, 200, 200, 200, 200]],
            'koordinator' => ['koordinator.sukapura', [200, 200, 200, 200, 200, 403]],
            'keuangan' => ['keuangan', [200, 403, 200, 403, 403, 403]],
        ];
    }

    #[DataProvider('matriks')]
    public function test_halaman_sesuai_peran(string $email, array $harapan): void
    {
        $halaman = ['/dasbor', '/transaksi/baru', '/transaksi', '/persediaan', '/peringatan', '/pengaturan'];

        $this->actingAs($this->pengguna($email));

        foreach ($halaman as $i => $url) {
            $this->get($url)->assertStatus($harapan[$i]);
        }
    }

    public function test_menu_berbeda_tiap_peran(): void
    {
        $this->actingAs($this->pengguna('koordinator.sukapura'))->get('/transaksi/baru')
            ->assertSee('Input transaksi')
            ->assertSee('Rekap transaksi')
            ->assertSee('Persediaan')
            ->assertSee('Dasbor')
            ->assertDontSee('Pengaturan');

        $this->actingAs($this->pengguna('keuangan'))->get('/dasbor')
            ->assertSee('Rekap transaksi')
            ->assertDontSee('Pengaturan')
            ->assertDontSee('Peringatan aktif');

        $this->actingAs($this->pengguna('pemilik'))->get('/dasbor')
            ->assertSee('Pengaturan')
            ->assertSee('Peringatan aktif');
    }

    public function test_koordinator_menyimpan_transaksi_lewat_form_dan_stok_terpotong(): void
    {
        $koordinator = $this->pengguna('koordinator.sukapura');

        $this->actingAs($koordinator)
            ->post('/transaksi', $this->isiTransaksi(['berat' => '3,5']))
            ->assertRedirect();

        $transaksi = Transaksi::sole();
        $this->assertSame(3.5, $transaksi->berat);
        $this->assertSame($koordinator->id, $transaksi->user_id);
        $this->assertSame(19.9825, $this->stok('SKP', 'SBN'));

        $keluar = MutasiStok::where('referensi_sumber', $transaksi->nomor_nota)->get();
        $this->assertCount(2, $keluar);
        $this->assertTrue($keluar->every(fn ($m) => $m->jenis === 'keluar' && $m->user_id === $koordinator->id));

        $this->get(route('transaksi.nota', $transaksi))
            ->assertOk()
            ->assertSee($transaksi->nomor_nota)
            ->assertSee('Stok yang terpotong');
    }

    public function test_koordinator_tidak_bisa_mencatat_untuk_cabang_lain(): void
    {
        $this->actingAs($this->pengguna('koordinator.sukapura'))
            ->post('/transaksi', $this->isiTransaksi(['cabang_id' => $this->cabang('SKB')->id]));

        $this->assertSame($this->cabang('SKP')->id, Transaksi::sole()->cabang_id);
        $this->assertSame(20.0, $this->stok('SKB', 'SBN'), 'Stok Sukabirus tidak tersentuh.');
        $this->assertSame(19.95, $this->stok('SKP', 'SBN'));
    }

    public function test_koordinator_tidak_bisa_membuka_atau_mengubah_transaksi_cabang_lain(): void
    {
        $nota = app(TransaksiService::class)->simpan(
            $this->isiTransaksi(['cabang_id' => $this->cabang('SKB')->id]), $this->pengguna('koordinator.sukabirus'),
        );

        $this->actingAs($this->pengguna('koordinator.sukapura'));
        $this->get(route('transaksi.nota', $nota))->assertForbidden();
        $this->get(route('transaksi.ubah', $nota))->assertForbidden();
        $this->put(route('transaksi.perbarui', $nota), $this->isiUbah(['nama_pelanggan' => 'Penyusup']))->assertForbidden();
        $this->get('/transaksi')->assertOk()->assertDontSee($nota->nomor_nota);

        $this->assertSame('Bu Ani', $nota->refresh()->pelanggan->nama);
    }

    public function test_form_menolak_isian_kosong(): void
    {
        $this->actingAs($this->pengguna('koordinator.sukapura'))
            ->post('/transaksi', $this->isiTransaksi(['nama_pelanggan' => '', 'no_telepon' => '', 'jenis_kelamin' => '', 'berat' => 'abc']))
            ->assertSessionHasErrors(['nama_pelanggan', 'no_telepon', 'jenis_kelamin']);

        $this->post('/transaksi', $this->isiTransaksi(['jenis_kelamin' => 'X']))->assertSessionHasErrors('jenis_kelamin');

        $this->assertSame(0, Transaksi::count());
    }

    public function test_koordinator_hanya_melihat_cabangnya(): void
    {
        Peringatan::create([
            'tanggal' => now(), 'cabang_id' => $this->cabang('SKB')->id, 'bahan_id' => $this->bahan('SBN')->id,
            'jenis' => 'stok_minimum', 'keterangan' => 'Rahasia Sukabirus',
        ]);

        $koordinator = $this->pengguna('koordinator.sukapura');

        $this->actingAs($koordinator)->get('/persediaan')->assertSee('Sukapura')->assertDontSee('Sukabirus');
        $this->actingAs($koordinator)->get('/persediaan?cabang='.$this->cabang('SKB')->id)->assertDontSee('Sukabirus');
        $this->actingAs($koordinator)->get('/peringatan?status=semua')->assertDontSee('Rahasia Sukabirus');
        $this->actingAs($koordinator)->get('/dasbor')->assertDontSee('Sukabirus hari ini');

        $this->get(route('persediaan.mutasi', [$this->cabang('SKB'), $this->bahan('SBN')]))->assertForbidden();
    }

    public function test_koordinator_mencatat_stok_masuk_untuk_cabangnya(): void
    {
        $this->actingAs($this->pengguna('koordinator.sukapura'))
            ->post('/persediaan/masuk', [
                'cabang_id' => $this->cabang('SKB')->id, // dicoba ke cabang lain
                'bahan_id' => $this->bahan('SBN')->id,
                'jumlah' => '4',
                'keterangan' => 'Kiriman pemilik',
            ])->assertRedirect();

        $this->assertSame(24.0, $this->stok('SKP', 'SBN'));
        $this->assertSame(20.0, $this->stok('SKB', 'SBN'));

        $mutasi = MutasiStok::orderByDesc('id')->first();
        $this->assertSame('penerimaan', $mutasi->sumber);
        $this->assertSame($this->pengguna('koordinator.sukapura')->id, $mutasi->user_id);
        $this->assertStringStartsWith('TRM-SKP-', $mutasi->referensi_sumber);
    }

    public function test_koordinator_mencatat_stok_opname(): void
    {
        $this->actingAs($this->pengguna('koordinator.sukapura'))
            ->post('/persediaan/opname', ['stok_fisik' => [$this->bahan('SBN')->id => '19,5', $this->bahan('PRF-NGT')->id => '']])
            ->assertRedirect();

        $this->assertSame(19.5, $this->stok('SKP', 'SBN'));
        $this->assertSame(5.0, $this->stok('SKP', 'PRF-NGT'), 'Bahan yang dikosongkan tidak dihitung.');
    }

    public function test_riwayat_mutasi_menampilkan_referensi_dan_pencatat(): void
    {
        $nota = app(TransaksiService::class)->simpan($this->isiTransaksi(), $this->pengguna('pemilik'));

        $this->actingAs($this->pengguna('pemilik'))
            ->get(route('persediaan.mutasi', [$this->cabang('SKP'), $this->bahan('SBN')]))
            ->assertOk()
            ->assertSee($nota->nomor_nota)
            ->assertSee($this->pengguna('pemilik')->nama)
            ->assertSee($this->pengguna('koordinator.sukapura')->nama);
    }

    public function test_tindak_lanjut_peringatan(): void
    {
        $milik = Peringatan::create([
            'tanggal' => now(), 'cabang_id' => $this->cabang('SKP')->id, 'bahan_id' => $this->bahan('SBN')->id,
            'jenis' => 'stok_minimum', 'keterangan' => 'Stok tipis',
        ]);
        $lain = Peringatan::create([
            'tanggal' => now(), 'cabang_id' => $this->cabang('SKB')->id, 'bahan_id' => $this->bahan('SBN')->id,
            'jenis' => 'stok_minimum', 'keterangan' => 'Stok tipis',
        ]);

        $koordinator = $this->pengguna('koordinator.sukapura');

        $this->actingAs($koordinator)
            ->patch(route('peringatan.tindak-lanjut', $milik), ['catatan' => 'Sudah dipesan'])
            ->assertRedirect();

        $milik->refresh();
        $this->assertSame('ditindaklanjuti', $milik->status_tindak_lanjut);
        $this->assertSame($koordinator->id, $milik->ditindaklanjuti_oleh);
        $this->assertSame('Sudah dipesan', $milik->catatan_tindak_lanjut);
        $this->assertNotNull($milik->ditindaklanjuti_pada);

        $this->patch(route('peringatan.tindak-lanjut', $lain))->assertForbidden();
        $this->assertSame('baru', $lain->refresh()->status_tindak_lanjut);
    }

    public function test_keuangan_hanya_membaca(): void
    {
        $nota = app(TransaksiService::class)->simpan(
            $this->isiTransaksi(['belum_bayar' => true]), $this->pengguna('koordinator.sukapura'),
        );

        $this->actingAs($this->pengguna('keuangan'));

        $this->get('/transaksi')->assertOk()->assertSee($nota->nomor_nota)->assertDontSee('Tandai lunas')->assertDontSee(route('transaksi.ubah', $nota));
        $this->post('/transaksi', $this->isiTransaksi())->assertForbidden();
        $this->get(route('transaksi.ubah', $nota))->assertForbidden();
        $this->put(route('transaksi.perbarui', $nota), $this->isiUbah(['status_bayar' => 'lunas']))->assertForbidden();
        $this->patch(route('transaksi.lunas', $nota))->assertForbidden();
        $this->post('/persediaan/masuk', ['bahan_id' => $this->bahan('SBN')->id, 'jumlah' => '1'])->assertForbidden();
        $this->post('/persediaan/opname', ['stok_fisik' => [$this->bahan('SBN')->id => '1']])->assertForbidden();
        $this->patch(route('peringatan.tindak-lanjut', Peringatan::create([
            'tanggal' => now(), 'cabang_id' => $this->cabang('SKP')->id, 'bahan_id' => $this->bahan('SBN')->id,
            'jenis' => 'stok_minimum', 'keterangan' => 'Stok tipis',
        ])))->assertForbidden();

        $this->assertSame('belum', $nota->refresh()->status_bayar);
        $this->assertSame(1, Transaksi::count());
        $this->assertSame(19.95, $this->stok('SKP', 'SBN'));
    }

    public function test_koordinator_menandai_lunas_nota_cabangnya(): void
    {
        $nota = app(TransaksiService::class)->simpan(
            $this->isiTransaksi(['belum_bayar' => true]), $this->pengguna('koordinator.sukapura'),
        );

        $this->actingAs($this->pengguna('koordinator.sukabirus'))->patch(route('transaksi.lunas', $nota))->assertForbidden();
        $this->actingAs($this->pengguna('koordinator.sukapura'))->patch(route('transaksi.lunas', $nota))->assertRedirect();

        $this->assertSame('lunas', $nota->refresh()->status_bayar);
    }

    public function test_koordinator_mengubah_data_pelanggan_dan_bayar_tanpa_menyentuh_stok(): void
    {
        $nota = app(TransaksiService::class)->simpan(
            $this->isiTransaksi(['belum_bayar' => true]), $this->pengguna('koordinator.sukapura'),
        );
        $mutasiSebelum = MutasiStok::count();

        $this->actingAs($this->pengguna('koordinator.sukapura'))
            ->get(route('transaksi.ubah', $nota))->assertOk()->assertSee('Bu Ani')->assertSee('Tidak bisa diubah');

        $this->put(route('transaksi.perbarui', $nota), $this->isiUbah([
            'nama_pelanggan' => 'Bu Ani Lestari', 'no_telepon' => '+62 812 0000 0002', 'jenis_kelamin' => 'P',
            'metode_bayar' => 'tf', 'status_bayar' => 'lunas',
            'berat' => '99', 'cabang_id' => $this->cabang('SKB')->id, // diabaikan
        ]))->assertRedirect(route('transaksi.nota', $nota));

        $nota->refresh();
        $this->assertSame('Bu Ani Lestari', $nota->pelanggan->nama);
        $this->assertSame('081200000002', $nota->pelanggan->telepon_normal);
        $this->assertSame('tf', $nota->metode_bayar);
        $this->assertSame('lunas', $nota->status_bayar);
        $this->assertSame(10.0, $nota->berat);
        $this->assertSame($this->cabang('SKP')->id, $nota->cabang_id);
        $this->assertSame($mutasiSebelum, MutasiStok::count());
        $this->assertSame(19.95, $this->stok('SKP', 'SBN'));
    }

    public function test_pemilik_mencatat_transaksi_stok_masuk_dan_opname_di_kedua_cabang(): void
    {
        $pemilik = $this->pengguna('pemilik');
        $this->actingAs($pemilik);

        $this->get('/transaksi/baru')->assertSee('Sukapura')->assertSee('Sukabirus')->assertSee('name="cabang_id"', false);
        $this->get('/persediaan/masuk')->assertSee('name="cabang_id"', false);
        $this->get('/persediaan/opname')->assertSee('name="cabang_id"', false);

        foreach (['SKP', 'SKB'] as $kode) {
            $cabangId = $this->cabang($kode)->id;

            $this->post('/transaksi', $this->isiTransaksi(['cabang_id' => $cabangId]))->assertRedirect();
            $this->assertSame(19.95, $this->stok($kode, 'SBN'));

            $this->post('/persediaan/masuk', [
                'cabang_id' => $cabangId, 'bahan_id' => $this->bahan('SBN')->id, 'jumlah' => '5',
            ])->assertRedirect();
            $this->assertSame(24.95, $this->stok($kode, 'SBN'));

            $this->post('/persediaan/opname', [
                'cabang_id' => $cabangId, 'stok_fisik' => [$this->bahan('SBN')->id => '24,9'],
            ])->assertRedirect();
            $this->assertSame(24.9, $this->stok($kode, 'SBN'));

            $sumber = MutasiStok::where('cabang_id', $cabangId)->where('user_id', $pemilik->id)->pluck('sumber');
            $this->assertEqualsCanonicalizing(['transaksi', 'transaksi', 'penerimaan', 'opname'], $sumber->all());
        }

        $this->assertSame(2, Transaksi::where('user_id', $pemilik->id)->count());
    }

    public function test_pemilik_mengubah_transaksi_cabang_mana_pun(): void
    {
        $nota = app(TransaksiService::class)->simpan(
            $this->isiTransaksi(['cabang_id' => $this->cabang('SKB')->id, 'belum_bayar' => true]), $this->pengguna('koordinator.sukabirus'),
        );

        $this->actingAs($this->pengguna('pemilik'))
            ->put(route('transaksi.perbarui', $nota), $this->isiUbah(['status_bayar' => 'lunas', 'jenis_kelamin' => 'L']))
            ->assertRedirect();

        $this->assertSame('lunas', $nota->refresh()->status_bayar);
        $this->assertSame('L', $nota->pelanggan->jenis_kelamin);
        $this->assertSame($this->pengguna('koordinator.sukabirus')->id, $nota->user_id, 'Pencatat asli tidak berubah.');
    }
}
