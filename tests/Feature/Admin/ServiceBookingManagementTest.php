<?php

namespace Tests\Feature\Admin;

use App\Models\Service;
use App\Models\ServiceBooking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ServiceBookingManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $customer;

    private Service $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-10-08 10:00:00', 'Asia/Jakarta'));
        $this->admin = User::factory()->admin()->create();
        $this->customer = User::factory()->create(['name' => 'Budi Santoso', 'email' => 'budi@example.test']);
        $this->service = Service::factory()->create(['name' => 'Servis Berkala']);
    }

    private function makeBooking(array $attributes = []): ServiceBooking
    {
        return ServiceBooking::factory()->recycle($this->customer)->recycle($this->service)->create([
            'vehicle_model' => 'Nissan Livina VL',
            'plate_number' => 'B 1234 ABC',
            'preferred_date' => '2026-10-10',
            'preferred_time' => '09:00',
            ...$attributes,
        ]);
    }

    private function changeStatus(ServiceBooking $booking, array $data)
    {
        return $this->actingAs($this->admin)
            ->from(route('admin.service-bookings.show', $booking))
            ->patch(route('admin.service-bookings.update-status', $booking), $data);
    }

    /**
     * @return array<int, int>
     */
    private function listedIds(array $query = []): array
    {
        return $this->actingAs($this->admin)
            ->get(route('admin.service-bookings.index', $query))
            ->assertOk()
            ->viewData('bookings')
            ->pluck('id')
            ->sort()
            ->values()
            ->all();
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $booking = $this->makeBooking();

        $this->get('/admin/servis')->assertRedirect(route('login'));
        $this->get("/admin/servis/{$booking->id}")->assertRedirect(route('login'));
        $this->patch("/admin/servis/{$booking->id}/status", ['status' => 'confirmed'])->assertRedirect(route('login'));

        $this->assertSame('pending', $booking->fresh()->status);
    }

    public function test_customer_mendapat_403(): void
    {
        $booking = $this->makeBooking();

        $this->actingAs($this->customer);
        $this->get('/admin/servis')->assertForbidden();
        $this->get("/admin/servis/{$booking->id}")->assertForbidden();
        $this->patch("/admin/servis/{$booking->id}/status", ['status' => 'confirmed'])->assertForbidden();

        $this->assertSame('pending', $booking->fresh()->status);
    }

    public function test_admin_tidak_bisa_membuat_atau_menghapus(): void
    {
        $booking = $this->makeBooking();

        $this->actingAs($this->admin);
        $this->post('/admin/servis', [])->assertMethodNotAllowed();
        $this->delete("/admin/servis/{$booking->id}")->assertMethodNotAllowed();
        $this->put("/admin/servis/{$booking->id}", [])->assertMethodNotAllowed();

        $this->assertModelExists($booking);
    }

    public function test_daftar_menampilkan_data_dan_tanpa_n_plus_1(): void
    {
        $this->makeBooking(['status' => 'confirmed']);

        $this->actingAs($this->admin)->get(route('admin.service-bookings.index'))
            ->assertOk()
            ->assertSeeInOrder(['10 Okt 2026', '09:00 WIB', 'Budi Santoso', 'budi@example.test', 'Nissan Livina VL', 'B 1234 ABC', 'Servis Berkala', 'Dikonfirmasi']);

        $count = function (): int {
            DB::enableQueryLog();
            DB::flushQueryLog();
            $this->actingAs($this->admin)->get(route('admin.service-bookings.index'))->assertOk();

            return count(DB::getQueryLog());
        };

        $before = $count();
        ServiceBooking::factory()->count(5)->create();
        $this->assertSame($before, $count());
    }

    public function test_empty_state(): void
    {
        $this->actingAs($this->admin)->get(route('admin.service-bookings.index'))
            ->assertOk()->assertSee('Belum ada booking servis');
    }

    public function test_filter_kata_kunci_status_layanan_dan_tanggal(): void
    {
        $plate = $this->makeBooking(['plate_number' => 'B 9999 XYZ']);
        $other = ServiceBooking::factory()->create([
            'vehicle_model' => 'Nissan Juke', 'plate_number' => 'D 1 AA',
            'preferred_date' => '2026-10-20', 'status' => 'confirmed',
        ]);

        $this->assertSame([$plate->id], $this->listedIds(['q' => '9999']));
        $this->assertSame([$other->id], $this->listedIds(['q' => 'juke']));
        $this->assertSame([$plate->id], $this->listedIds(['q' => 'budi@example']));
        $this->assertSame([$other->id], $this->listedIds(['status' => 'confirmed']));
        $this->assertSame([$plate->id], $this->listedIds(['layanan' => $this->service->id]));
        $this->assertSame([$other->id], $this->listedIds(['dari' => '2026-10-15']));
        $this->assertSame([$plate->id], $this->listedIds(['sampai' => '2026-10-15']));

        // Nilai tidak dikenal diabaikan.
        $this->assertCount(2, $this->listedIds(['status' => 'aneh', 'layanan' => 'abc', 'dari' => '2026-13-01', 'urut' => 'x']));
    }

    public function test_detail_menampilkan_data_booking(): void
    {
        $booking = $this->makeBooking(['vehicle_year' => 2020, 'mileage' => 45_000, 'complaint' => 'AC kurang dingin.']);

        $this->actingAs($this->admin)->get(route('admin.service-bookings.show', $booking))
            ->assertOk()
            ->assertSee('Booking Servis #'.$booking->id)
            ->assertSee('Sabtu, 10 Oktober 2026')
            ->assertSee('Nissan Livina VL (2020)')
            ->assertSee('45.000 km')
            ->assertSee('AC kurang dingin.')
            ->assertSee('Tetap: Menunggu')
            ->assertSee('Dikonfirmasi')
            ->assertDontSee('<option value="in_progress"', false);
    }

    public function test_alur_status_lengkap(): void
    {
        $booking = $this->makeBooking(['preferred_date' => '2026-10-08']);

        $this->changeStatus($booking, ['status' => 'confirmed'])
            ->assertRedirect(route('admin.service-bookings.show', $booking))
            ->assertSessionHas('success', 'Status booking servis diubah dari Menunggu menjadi Dikonfirmasi.');

        $this->changeStatus($booking, ['status' => 'in_progress'])->assertSessionHasNoErrors();
        $this->changeStatus($booking, ['status' => 'completed', 'admin_note' => 'Oli & filter diganti.'])->assertSessionHasNoErrors();

        $booking->refresh();
        $this->assertSame('completed', $booking->status);
        $this->assertSame('Oli & filter diganti.', $booking->admin_note);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function invalidTransitions(): array
    {
        return [
            'menunggu → dikerjakan' => ['pending', 'in_progress'],
            'menunggu → selesai' => ['pending', 'completed'],
            'dikonfirmasi → selesai' => ['confirmed', 'completed'],
            'dikerjakan → batal' => ['in_progress', 'cancelled'],
            'selesai → menunggu' => ['completed', 'pending'],
            'batal → dikonfirmasi' => ['cancelled', 'confirmed'],
            'status tidak dikenal' => ['pending', 'approved'],
        ];
    }

    #[DataProvider('invalidTransitions')]
    public function test_transisi_tidak_valid_ditolak(string $from, string $to): void
    {
        $booking = $this->makeBooking(['status' => $from, 'preferred_date' => '2026-10-08']);

        $this->changeStatus($booking, ['status' => $to, 'admin_note' => 'Catatan percobaan.'])
            ->assertSessionHasErrors('status');

        $this->assertSame($from, $booking->fresh()->status);
    }

    public function test_batal_wajib_catatan_admin(): void
    {
        $booking = $this->makeBooking();

        $this->changeStatus($booking, ['status' => 'cancelled', 'admin_note' => ''])
            ->assertSessionHasErrors(['admin_note' => 'Catatan admin wajib diisi saat membatalkan booking servis (alasan untuk customer).']);
        $this->assertSame('pending', $booking->fresh()->status);

        $this->changeStatus($booking, ['status' => 'cancelled', 'admin_note' => 'Bengkel penuh, mohon pilih jadwal lain.'])
            ->assertSessionHasNoErrors();
        $this->assertSame('cancelled', $booking->fresh()->status);
    }

    public function test_dikerjakan_tidak_bisa_sebelum_tanggal_jadwal(): void
    {
        $booking = $this->makeBooking(['status' => 'confirmed', 'preferred_date' => '2026-10-10']);

        $this->actingAs($this->admin)->get(route('admin.service-bookings.show', $booking))
            ->assertSee('baru bisa dipilih pada tanggal jadwal servis');

        $this->changeStatus($booking, ['status' => 'in_progress'])
            ->assertSessionHasErrors(['status' => 'Servis belum bisa mulai dikerjakan sebelum tanggal jadwalnya (10 Okt 2026).']);
        $this->assertSame('confirmed', $booking->fresh()->status);

        // Pada tanggal jadwalnya tetapi masih terlalu dini (00:23 WIB atau 07:59 WIB untuk jadwal 09:00 WIB).
        $this->travelTo(Carbon::parse('2026-10-10 00:23:00', 'Asia/Jakarta'));
        $this->actingAs($this->admin)->get(route('admin.service-bookings.show', $booking))
            ->assertSee('pukul <strong>08:00 WIB</strong>', false);
        $this->changeStatus($booking, ['status' => 'in_progress'])
            ->assertSessionHasErrors(['status' => 'Servis baru bisa mulai dikerjakan mendekati jadwal, paling cepat pukul 08:00 WIB (1 jam sebelum jadwal 09:00 WIB).']);
        $this->assertSame('confirmed', $booking->fresh()->status);

        $this->travelTo(Carbon::parse('2026-10-10 08:00:00', 'Asia/Jakarta'));
        $this->changeStatus($booking, ['status' => 'in_progress'])->assertSessionHasNoErrors();
        $this->assertSame('in_progress', $booking->fresh()->status);
    }

    public function test_hanya_catatan_yang_diubah_saat_status_kosong(): void
    {
        $booking = $this->makeBooking(['status' => 'completed']);

        $this->changeStatus($booking, ['status' => '', 'admin_note' => 'Servis berikutnya di 50.000 km.'])
            ->assertSessionHas('success', 'Catatan admin booking servis berhasil disimpan.');

        $booking->refresh();
        $this->assertSame('completed', $booking->status);
        $this->assertSame('Servis berikutnya di 50.000 km.', $booking->admin_note);
    }

    public function test_status_sama_dengan_sekarang_dianggap_tetap(): void
    {
        $booking = $this->makeBooking(['status' => 'confirmed']);

        $this->changeStatus($booking, ['status' => 'confirmed', 'admin_note' => 'Mohon datang tepat waktu.'])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Catatan admin booking servis berhasil disimpan.');

        $booking->refresh();
        $this->assertSame('confirmed', $booking->status);
        $this->assertSame('Mohon datang tepat waktu.', $booking->admin_note);
    }

    public function test_catatan_otomatis_dipasang_bila_admin_mengosongkan(): void
    {
        $booking = $this->makeBooking(['status' => 'pending']);

        $this->changeStatus($booking, ['status' => 'confirmed', 'admin_note' => ''])
            ->assertSessionHasNoErrors();

        $this->assertSame('confirmed', $booking->fresh()->status);
        $this->assertSame(ServiceBooking::NOTE_TEMPLATES['confirmed'], $booking->fresh()->admin_note);
    }

    public function test_catatan_otomatis_dengan_tanda_alasan_wajib_dilengkapi(): void
    {
        $booking = $this->makeBooking(['status' => 'pending']);

        $this->changeStatus($booking, ['status' => 'cancelled', 'admin_note' => ServiceBooking::NOTE_TEMPLATES['cancelled']])
            ->assertSessionHasErrors(['admin_note' => 'Lengkapi catatan admin: ganti tanda … dengan alasan untuk customer.']);
        $this->assertSame('pending', $booking->fresh()->status);

        $this->changeStatus($booking, ['status' => 'cancelled', 'admin_note' => 'Mohon maaf, booking servis dibatalkan karena kuota teknisi penuh.'])
            ->assertSessionHasNoErrors();
        $this->assertSame('cancelled', $booking->fresh()->status);
    }

    public function test_form_status_membawa_catatan_otomatis(): void
    {
        $booking = $this->makeBooking(['status' => 'pending']);

        $this->actingAs($this->admin)->get(route('admin.service-bookings.show', $booking))
            ->assertSee('data-note-templates=\''.json_encode($booking->noteTemplates()).'\'', false);
    }

    public function test_admin_bisa_mencentang_dan_melewati_pekerjaan_checklist(): void
    {
        $mechanic = User::factory()->mechanic()->create(['name' => 'Bambang']);
        $booking = $this->makeBooking(['status' => 'confirmed', 'mechanic_id' => $mechanic->id]);
        $task = $booking->tasks()->create(['name' => 'Cek Oli Mesin', 'position' => 1]);

        // Ditolak saat masih berstatus confirmed
        $this->actingAs($this->admin)
            ->patch(route('admin.service-bookings.tasks.update', [$booking, $task]), ['status' => 'done'])
            ->assertSessionHas('error', 'Checklist pekerjaan baru dapat dicentang saat servis sedang dikerjakan.');

        // Saat status in_progress, checklist baru bisa dicentang
        $booking->update(['status' => 'in_progress']);

        // Tandai selesai
        $this->actingAs($this->admin)
            ->patch(route('admin.service-bookings.tasks.update', [$booking, $task]), ['status' => 'done'])
            ->assertRedirect(route('admin.service-bookings.show', $booking).'#pekerjaan')
            ->assertSessionHas('success');

        $this->assertTrue($task->fresh()->isDone());
        $this->assertNotNull($task->fresh()->checked_at);

        // Lewati pekerjaan dengan catatan
        $this->actingAs($this->admin)
            ->patch(route('admin.service-bookings.tasks.update', [$booking, $task]), [
                'status' => 'skipped',
                'note' => 'Filter oli masih baru',
            ])
            ->assertSessionHas('success');

        $this->assertTrue($task->fresh()->isSkipped());
        $this->assertSame('Filter oli masih baru', $task->fresh()->note);

        // Batalkan centang kembali ke pending
        $this->actingAs($this->admin)
            ->patch(route('admin.service-bookings.tasks.update', [$booking, $task]), ['status' => 'pending'])
            ->assertSessionHas('success');

        $this->assertTrue($task->fresh()->isPending());
    }

    public function test_admin_bisa_mengisi_dan_mengubah_temuan_dan_rekomendasi(): void
    {
        $mechanic = User::factory()->mechanic()->create();
        $booking = $this->makeBooking(['status' => 'in_progress', 'mechanic_id' => $mechanic->id]);

        $this->actingAs($this->admin)
            ->patch(route('admin.service-bookings.findings', $booking), [
                'findings' => 'Kampas rem depan menipis, disarankan ganti dalam 1.000 km.',
            ])
            ->assertRedirect(route('admin.service-bookings.show', $booking).'#pekerjaan')
            ->assertSessionHas('success', 'Temuan & rekomendasi disimpan.');

        $this->assertSame('Kampas rem depan menipis, disarankan ganti dalam 1.000 km.', $booking->fresh()->findings);
    }

    public function test_detail_menampilkan_tombol_whatsapp_dengan_pesan_otomatis(): void
    {
        $booking = $this->makeBooking(['phone' => '081234567890']);

        $response = $this->actingAs($this->admin)->get(route('admin.service-bookings.show', $booking))
            ->assertOk();

        $expectedUrl = $booking->whatsappContactUrl($this->admin);
        $this->assertNotNull($expectedUrl);
        $response->assertSee(e($expectedUrl), false);
    }

    public function test_dropdown_mekanik_menampilkan_status_real_time_dan_anti_bentrok(): void
    {
        $mechanicFree = User::factory()->mechanic()->create(['name' => 'Mekanik Luang']);
        $mechanicWorking = User::factory()->mechanic()->create(['name' => 'Mekanik Sibuk']);
        $mechanicConflict = User::factory()->mechanic()->create(['name' => 'Mekanik Bentrok']);

        // Booking yang sedang dibuka admin: 2026-10-10 pukul 09:00
        $currentBooking = $this->makeBooking([
            'status' => 'pending',
            'preferred_date' => '2026-10-10',
            'preferred_time' => '09:00',
        ]);

        // Mekanik Sibuk: sedang mengerjakan servis lain (status in_progress) pada tanggal/jam lain
        $this->makeBooking([
            'status' => 'in_progress',
            'mechanic_id' => $mechanicWorking->id,
            'plate_number' => 'D 9999 WRK',
            'preferred_date' => '2026-10-09',
            'preferred_time' => '14:00',
        ]);

        // Mekanik Bentrok: memiliki booking aktif pada tanggal & jam yang sama persis (2026-10-10 09:00)
        $this->makeBooking([
            'status' => 'confirmed',
            'mechanic_id' => $mechanicConflict->id,
            'plate_number' => 'B 1111 CNF',
            'preferred_date' => '2026-10-10',
            'preferred_time' => '09:00',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.service-bookings.show', $currentBooking));

        $response->assertOk()
            ->assertSee('Mekanik Luang (Tersedia)')
            ->assertSee('Mekanik Sibuk (Sedang mengerjakan: D 9999 WRK)')
            ->assertSee('Mekanik Bentrok (Bentrok jadwal jam ini)')
            ->assertSee('<option value="'.$mechanicConflict->id.'"  disabled>Mekanik Bentrok (Bentrok jadwal jam ini)</option>', false);

        // Admin dilarang menugaskan mekanik yang bentrok jadwal pada jam yang sama
        $this->actingAs($this->admin)
            ->from(route('admin.service-bookings.show', $currentBooking))
            ->patch(route('admin.service-bookings.assign-mechanic', $currentBooking), [
                'mechanic_id' => $mechanicConflict->id,
            ])
            ->assertRedirect(route('admin.service-bookings.show', $currentBooking).'#pekerjaan')
            ->assertSessionHasErrorsIn('mechanic', 'mechanic_id');

        // Admin diizinkan menugaskan mekanik yang sedang mengerjakan servis lain jika jadwalnya berbeda
        $this->actingAs($this->admin)
            ->from(route('admin.service-bookings.show', $currentBooking))
            ->patch(route('admin.service-bookings.assign-mechanic', $currentBooking), [
                'mechanic_id' => $mechanicWorking->id,
            ])
            ->assertRedirect(route('admin.service-bookings.show', $currentBooking).'#pekerjaan')
            ->assertSessionHasNoErrors();

        $this->assertSame($mechanicWorking->id, $currentBooking->fresh()->mechanic_id);
    }
}
