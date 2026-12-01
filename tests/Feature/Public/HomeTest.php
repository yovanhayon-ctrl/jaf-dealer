<?php

namespace Tests\Feature\Public;

use App\Models\Brand;
use App\Models\Car;
use App\Models\CarImage;
use App\Models\Category;
use App\Models\Promo;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class HomeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-09-26 10:00:00', 'Asia/Jakarta'));
        config()->set('dealer.name', 'Dealer Maju');
        config()->set('dealer.whatsapp', '');
    }

    private function car(string $brand, string $category, string $name, array $attributes = []): Car
    {
        return Car::factory()->create([
            'brand_id' => Brand::firstOrCreate(['name' => $brand], ['slug' => str($brand)->slug()])->id,
            'category_id' => Category::firstOrCreate(['name' => $category], ['slug' => str($category)->slug()])->id,
            'name' => $name,
            'year' => 2025,
            ...$attributes,
        ]);
    }

    public function test_beranda_tampil_saat_belum_ada_data(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('<h1', false)
            ->assertSee('Dealer Maju')
            ->assertSee('Lihat Mobil')
            ->assertSee('Belum ada mobil')
            ->assertDontSee('Mobil Terbaru')
            ->assertDontSee('Promo Berjalan')
            ->assertDontSee('Jelajahi Mobil');
    }

    public function test_menampilkan_maksimal_14_mobil_aktif_terbaru(): void
    {
        foreach (range(1, 15) as $i) {
            $this->car('Toyota', 'MPV', "Model{$i}", ['created_at' => now()->subDays(20 - $i)]);
        }
        $this->car('Toyota', 'MPV', 'Tersembunyi', ['is_active' => false]);

        $response = $this->get(route('home'))
            ->assertOk()
            ->assertSee('Mobil Terbaru')
            ->assertDontSee('Belum ada mobil')
            ->assertSeeInOrder(['Model15', 'Model14', 'Model13', 'Model2'])
            ->assertDontSee('Model1 2025')
            ->assertDontSee('Tersembunyi');

        $this->assertCount(14, $response->viewData('latestCars'));
    }

    public function test_hanya_promo_berjalan_yang_tampil(): void
    {
        $car = $this->car('Toyota', 'MPV', 'Avanza', ['price' => 300_000_000]);
        $inactiveCar = $this->car('Toyota', 'MPV', 'Rush', ['is_active' => false]);

        Promo::factory()->create(['title' => 'Promo Umum Akhir Bulan']);
        Promo::factory()->forCar($car, 15_000_000)->create(['title' => 'Diskon Avanza']);
        Promo::factory()->scheduled()->create(['title' => 'Promo Terjadwal']);
        Promo::factory()->ended()->create(['title' => 'Promo Berakhir']);
        Promo::factory()->inactive()->create(['title' => 'Promo Nonaktif']);
        Promo::factory()->forCar($inactiveCar, 5_000_000)->create(['title' => 'Promo Mobil Nonaktif']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Promo Berjalan')
            ->assertSee('Promo Umum Akhir Bulan')
            ->assertSee('Promo umum')
            ->assertSee('Diskon Avanza')
            ->assertSee('Rp 15.000.000')
            ->assertSee('19 Sep 2026 - 19 Okt 2026')
            ->assertDontSee('Promo Terjadwal')
            ->assertDontSee('Promo Berakhir')
            ->assertDontSee('Promo Nonaktif')
            ->assertDontSee('Promo Mobil Nonaktif');
    }

    public function test_pintasan_merek_dan_kategori_memakai_slug(): void
    {
        $this->car('Toyota', 'Sport Utility', 'Fortuner');
        $this->car('Toyota', 'Sport Utility', 'Rush');
        $this->car('Nissan', 'Sport Utility', 'Kicks');
        $this->car('Honda', 'Hatchback', 'Brio', ['is_active' => false]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Jelajahi Mobil')
            ->assertSee(route('cars.index', ['merek' => 'toyota']))
            ->assertSee(route('cars.index', ['kategori' => 'sport-utility']))
            ->assertSeeInOrder(['Toyota', '2'])
            // Merek/kategori tanpa mobil aktif tidak ditampilkan.
            ->assertDontSee(route('cars.index', ['merek' => 'honda']))
            ->assertDontSee(route('cars.index', ['kategori' => 'hatchback']));
    }

    public function test_dealer_satu_merek_tanpa_pintasan_dan_filter_merek(): void
    {
        $this->car('Nissan', 'Sport Utility', 'Kicks');
        $this->car('Nissan', 'MPV', 'Serena');
        $this->car('Honda', 'Hatchback', 'Brio', ['is_active' => false]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Berdasarkan kategori')
            ->assertDontSee('Berdasarkan merek')
            ->assertDontSee(route('cars.index', ['merek' => 'nissan']), false);

        $this->get(route('cars.index'))
            ->assertOk()
            ->assertDontSee('name="merek"', false)
            ->assertSee('name="kategori"', false);

        // Tautan lama dengan filter merek tetap berfungsi dan filternya tetap tampil.
        $this->get(route('cars.index', ['merek' => 'nissan']))
            ->assertOk()
            ->assertSee('name="merek"', false)
            ->assertSee('Kicks');
    }

    public function test_pita_bantuan_whatsapp_atau_kontak(): void
    {
        config()->set('dealer.phone', '021-5550-8888');
        config()->set('dealer.hours', 'Senin-Sabtu 08.00-17.00 WIB');

        // Tanpa nomor WhatsApp: tombol ke halaman Kontak.
        $this->get(route('home'))->assertOk()
            ->assertSee('Butuh bantuan memilih mobil?')
            ->assertSee('Tim kami siap membantu Senin-Sabtu 08.00-17.00 WIB.')
            ->assertSee('href="'.route('contact').'" class="btn btn-accent btn-lg">Hubungi Kami</a>', false)
            ->assertSee('href="tel:02155508888" class="home-cta-phone"', false)
            ->assertDontSee('wa.me');

        config()->set('dealer.whatsapp', '6281234567890');

        $html = $this->get(route('home'))->assertOk()
            ->assertSee('Chat WhatsApp')
            ->assertSee('https://wa.me/6281234567890')
            ->assertDontSee('Hubungi Kami</a>', false)
            ->getContent();

        // "Simulasi Kredit" hanya di hero (+ navbar & footer), tidak diulang di pita bantuan.
        $band = substr($html, strpos($html, 'class="home-cta-band"'));
        $this->assertStringNotContainsString('Simulasi Kredit', substr($band, 0, strpos($band, '</section>')));
    }

    public function test_meta_title_dan_description(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('<title>Beranda | Dealer Maju</title>', false)
            ->assertSee('<meta name="description" content="Dealer Maju, Nissan Heritage &amp; Performance', false)
            ->assertSee('<h1 id="hero-title" class="hero-title">Nissan pilihan, dari klasik sampai <span class="hero-title-accent">terbaru.</span></h1>', false);
    }

    // ---------- Banner hero: mobil unggulan ----------

    private function withPhoto(Car $car): Car
    {
        CarImage::create(['car_id' => $car->id, 'path' => "cars/{$car->id}/foto.jpg", 'is_primary' => true, 'sort_order' => 1]);

        return $car;
    }

    public function test_hero_menampilkan_nissan_terbaru_yang_punya_foto(): void
    {
        config(['dealer.hero_videos' => []]);
        $this->withPhoto($this->car('Nissan', 'Sport', 'Skyline GT-R', ['created_at' => now()->subDays(3)]));
        $this->withPhoto($this->car('Subaru', 'Sedan', 'Impreza WRX', ['created_at' => now()->subDay()]));
        $this->car('Nissan', 'MPV', 'Livina Tanpa Foto', ['created_at' => now()]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('aria-label="Mobil unggulan: Nissan Skyline GT-R 2025"', false)
            ->assertSee('hero-feature-badge', false)
            ->assertDontSee('Mobil unggulan: Subaru', false)
            ->assertDontSee('Mobil unggulan: Nissan Livina Tanpa Foto', false)
            // Tanpa video, unggulan sudah di hero: bagian scroll tidak ditampilkan dobel.
            ->assertDontSee('scroll-showcase', false);
    }

    public function test_hero_memakai_merek_lain_bila_tidak_ada_nissan_berfoto(): void
    {
        config(['dealer.hero_videos' => []]);
        $this->withPhoto($this->car('Toyota', 'Sport', 'Sprinter Trueno AE86'));

        $this->get(route('home'))
            ->assertSee('aria-label="Mobil unggulan: Toyota Sprinter Trueno AE86 2025"', false);
    }

    public function test_hero_memakai_mobil_unggulan_pilihan_admin(): void
    {
        config(['dealer.hero_videos' => []]);
        $this->withPhoto($this->car('Nissan', 'Sport', 'Skyline GT-R', ['created_at' => now()]));
        // Lebih lama & bukan Nissan, tetapi dipilih admin.
        $this->withPhoto($this->car('Toyota', 'Sport', 'Supra RZ', ['created_at' => now()->subYear(), 'is_featured' => true]));
        // Unggulan tetapi nonaktif / tanpa foto: diabaikan.
        $this->withPhoto($this->car('Honda', 'Sport', 'NSX', ['is_featured' => true, 'is_active' => false]));
        $this->car('Mazda', 'Sport', 'RX-7', ['is_featured' => true]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('aria-label="Mobil unggulan: Toyota Supra RZ 2025"', false);
    }

    public function test_unggulan_tanpa_foto_kembali_ke_pilihan_otomatis(): void
    {
        config(['dealer.hero_videos' => []]);
        $this->withPhoto($this->car('Nissan', 'Sport', 'Skyline GT-R'));
        $this->car('Mazda', 'Sport', 'RX-7', ['is_featured' => true]);

        $this->get(route('home'))
            ->assertSee('aria-label="Mobil unggulan: Nissan Skyline GT-R 2025"', false);
    }

    public function test_hero_tanpa_kartu_bila_tidak_ada_mobil_berfoto(): void
    {
        $this->car('Nissan', 'MPV', 'Livina');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Dealer Maju')
            ->assertDontSee('hero-feature', false);
    }

    // ---------- Video latar hero ----------

    /**
     * File video sementara di public/ (dihapus lagi setelah test), agar test tidak bergantung pada video asli.
     *
     * @param  list<string>  $paths
     */
    private function withTemporaryVideos(array $paths, callable $callback): void
    {
        foreach ($paths as $path) {
            File::ensureDirectoryExists(dirname(public_path($path)));
            File::put(public_path($path), 'video-uji');
        }

        try {
            $callback();
        } finally {
            File::delete(array_map(fn ($path) => public_path($path), $paths));
            File::deleteDirectory(public_path('videos-uji'));
        }
    }

    public function test_hero_memakai_video_dan_kartu_unggulan_disembunyikan(): void
    {
        $this->withTemporaryVideos(['videos-uji/satu.mp4', 'videos-uji/dua.mp4'], function () {
            $this->assertHeroWithVideos();
        });
    }

    private function assertHeroWithVideos(): void
    {
        config(['dealer.hero_videos' => ['videos-uji/satu.mp4', 'videos-uji/dua.mp4']]);
        $this->withPhoto($this->car('Nissan', 'Sport', 'Skyline GT-R'));

        $response = $this->get(route('home'))->assertOk();

        $response->assertSee('class="home-hero has-video has-photo"', false)
            ->assertDontSee('hero-video-toggle', false)
            ->assertDontSee('hero-feature', false)
            // Mobil unggulan pindah ke bagian scroll di bawah "Mobil Terbaru".
            ->assertSee('aria-labelledby="showcase-title"', false)
            ->assertSee('aria-label="Lihat detail Nissan Skyline GT-R 2025"', false)
            ->assertSee('loading="eager" class="scroll-showcase-img"', false);

        preg_match("/data-hero-videos='([^']+)'/", $response->getContent(), $match);
        $sources = json_decode(html_entity_decode($match[1]), true, flags: JSON_THROW_ON_ERROR);
        $this->assertCount(2, $sources);
        $this->assertMatchesRegularExpression('#/videos-uji/satu\.mp4\?v=\d+$#', $sources[0]);
        $this->assertMatchesRegularExpression('#/videos-uji/dua\.mp4\?v=\d+$#', $sources[1]);
    }

    public function test_video_tidak_valid_diabaikan_dan_kembali_ke_kartu_unggulan(): void
    {
        config(['dealer.hero_videos' => ['videos-uji/tidak-ada.mp4', '../.env', 'videos-uji/video.webm', 'css/app.css']]);
        $this->withPhoto($this->car('Nissan', 'Sport', 'Skyline GT-R'));

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('has-video', false)
            ->assertDontSee('data-hero-videos', false)
            ->assertSee('aria-label="Mobil unggulan: Nissan Skyline GT-R 2025"', false);
    }

    public function test_mobil_terbaru_bisa_digeser_di_hp(): void
    {
        $this->car('Nissan', 'Sport', 'Skyline GT-R');
        $this->car('Nissan', 'MPV', 'Livina');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('class="row g-4 car-scroller"', false)
            ->assertSee('Geser untuk melihat mobil lainnya');
    }

    public function test_jumlah_query_tetap_walau_data_bertambah(): void
    {
        $count = function (): int {
            DB::enableQueryLog();
            DB::flushQueryLog();
            $this->get(route('home'))->assertOk();

            return count(DB::getQueryLog());
        };

        $car = $this->car('Toyota', 'MPV', 'Avanza');
        Promo::factory()->forCar($car)->create();
        $queriesWithLittleData = $count();

        foreach (range(1, 10) as $i) {
            $other = $this->car("Merek {$i}", "Kategori {$i}", "Mobil {$i}");
            Promo::factory()->forCar($other)->count(2)->create();
            Promo::factory()->create();
        }

        $this->assertSame($queriesWithLittleData, $count());
    }

    // ---------- Beberapa mobil unggulan (slider) ----------

    public function test_beberapa_mobil_unggulan_bergantian_maksimal_3(): void
    {
        $this->withTemporaryVideos(['videos-uji/satu.mp4'], function () {
            config(['dealer.hero_videos' => ['videos-uji/satu.mp4']]);

            // Enam unggulan; yang terakhir diubah tampil duluan, maksimal 3 kartu di coverflow beranda.
            foreach (range(1, 6) as $i) {
                $this->withPhoto($this->car('Nissan', 'Sport', "Unggulan{$i}", ['is_featured' => true, 'updated_at' => now()->subDays(10 - $i)]));
            }
            $this->withPhoto($this->car('Nissan', 'MPV', 'Bukan Unggulan'));

            $html = $this->get(route('home'))->assertOk()
                ->assertSee('3 mobil pilihan Dealer Maju.')
                ->assertSeeInOrder(['Lihat detail Nissan Unggulan6 2025', 'Lihat detail Nissan Unggulan5 2025',
                    'Lihat detail Nissan Unggulan4 2025'])
                ->assertDontSee('Lihat detail Nissan Unggulan3 2025')
                ->assertDontSee('Lihat detail Nissan Bukan Unggulan 2025')
                ->getContent();

            $this->assertSame(3, substr_count($html, 'aria-roledescription="slide"'));
            $this->assertSame(1, substr_count($html, 'scroll-showcase-item is-active'));
            $this->assertStringNotContainsString('data-bs-slide-to=', $html);
            $this->assertStringNotContainsString('data-bs-slide="prev"', $html);
            $this->assertStringNotContainsString('data-bs-slide="next"', $html);
            $this->assertStringNotContainsString('data-bs-ride', $html);
        });
    }

    public function test_satu_mobil_unggulan_tanpa_tombol_slider(): void
    {
        $this->withTemporaryVideos(['videos-uji/satu.mp4'], function () {
            config(['dealer.hero_videos' => ['videos-uji/satu.mp4']]);
            $this->withPhoto($this->car('Toyota', 'Sport', 'Supra RZ', ['is_featured' => true]));

            $this->get(route('home'))->assertOk()
                ->assertSee('Toyota Supra RZ 2025, baru.')
                ->assertSee('aria-label="Lihat detail Toyota Supra RZ 2025"', false)
                ->assertDontSee('featuredCarousel', false)
                ->assertDontSee('data-bs-slide', false);
        });
    }

    public function test_jumlah_query_tetap_walau_mobil_unggulan_bertambah(): void
    {
        $count = function (): int {
            DB::enableQueryLog();
            DB::flushQueryLog();
            $this->get(route('home'))->assertOk();

            return count(DB::getQueryLog());
        };

        $this->withPhoto($this->car('Nissan', 'Sport', 'Unggulan A', ['is_featured' => true]));
        $before = $count();

        foreach (range(1, 4) as $i) {
            $this->withPhoto($this->car("Merek {$i}", 'Sport', "Unggulan {$i}", ['is_featured' => true]));
        }

        $this->assertSame($before, $count());
    }

    public function test_beranda_menampilkan_layanan_servis_dan_4_langkah(): void
    {
        $this->car('Nissan', 'SUV', 'X-Trail');
        Service::factory()->create(['name' => 'Servis Berkala', 'price_from' => 450_000, 'duration_minutes' => 120, 'is_active' => true]);
        Service::factory()->inactive()->create(['name' => 'Servis Nonaktif']);

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('name="q"', false)
            // Layanan Bengkel & Suku Cadang
            ->assertSee('Layanan Bengkel Resmi (JAF Service)')
            ->assertSee('Servis Berkala')
            ->assertSee('Rp 450.000')
            ->assertDontSee('Servis Nonaktif')
            ->assertSee(route('service-bookings.create'))
            ->assertSee(route('spare-parts.index'))
            // 4 Langkah Ringkas
            ->assertSee('Cara Beli &amp; Rawat di Dealer Maju', false)
            ->assertSee('Pilih Unit &amp; Warna', false)
            ->assertSee('Hitung Simulasi Kredit')
            ->assertSee('Test Drive / Ajukan Beli')
            ->assertSee('Servis di JAF Service');
    }

    public function test_showcase_360_interaktif_menampilkan_60_frame_dan_petunjuk_geser(): void
    {
        config([
            'dealer.hero.background' => 'showcase',
            'dealer.hero.showcase_video' => null,
        ]);

        $response = $this->get(route('home'))
            ->assertOk()
            ->assertSee('hero-mode-showcase', false)
            ->assertSee('data-showcase-360', false)
            ->assertSee('images/gtr_360_frames/frame_00.webp', false)
            ->assertSee('Geser untuk putar 360°');

        preg_match("/data-frames='([^']+)'/", $response->getContent(), $match);
        $this->assertNotEmpty($match[1] ?? null);

        $frames = json_decode(html_entity_decode($match[1]), true, flags: JSON_THROW_ON_ERROR);
        $this->assertCount(60, $frames);
        $this->assertStringContainsString('images/gtr_360_frames/frame_00.webp', $frames[0]);
        $this->assertStringContainsString('images/gtr_360_frames/frame_59.webp', $frames[59]);
    }

    public function test_strip_highlight_dan_seksi_faq_beranda(): void
    {
        foreach (range(1, 6) as $i) {
            $car = $this->car('Nissan', 'Sport', "GT-R {$i}");
            $this->withPhoto($car);
        }

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('home-metrics-strip', false)
            ->assertSee('6 Unit')
            ->assertSee('100% Genuine')
            ->assertSee('Suku Cadang Resmi &amp; Garansi', false)
            ->assertSee('Servis &amp; SPK 80mm', false)
            ->assertSee('DP 20%-90%')
            ->assertSee('home-beast-card', false)
            ->assertSee('data-beast-prev', false)
            ->assertSee('data-beast-next', false)
            ->assertDontSee('Galeri Pilihan')
            ->assertDontSee('home-gallery-strip', false)
            ->assertSee('Pertanyaan Umum')
            ->assertSee('Sering Ditanyakan')
            ->assertDontSee('Hubungi Tim Kami')
            ->assertSee('id="homeFaqAccordion"', false)
            ->assertSee('Bagaimana cara menjadwalkan test drive di JAF Dealer?')
            ->assertSee('Apakah harga yang tampil di katalog sudah termasuk pilihan warna dan promo aktif?');
    }

    public function test_featured_showcase_3_kartu_menampilkan_spek_dan_2_tombol_cta(): void
    {
        config(['dealer.hero.background' => 'showcase']);

        foreach (range(1, 3) as $i) {
            $car = $this->car('Nissan', 'Sport', "GT-R R3{$i}", [
                'is_featured' => true,
                'stock' => 2,
                'seats' => 4,
            ]);
            $this->withPhoto($car);
        }

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('scroll-showcase-track', false)
            ->assertSee('scroll-showcase-card', false)
            ->assertSee('scroll-showcase-pill-badge', false)
            ->assertSee('4 Kursi')
            ->assertDontSee('data-bs-slide="prev"', false)
            ->assertDontSee('data-bs-slide="next"', false)
            ->assertSee('Jadwalkan Test Drive')
            ->assertSee('scroll-showcase-btn-outline', false)
            ->assertSee('Lihat Detail');
    }

    public function test_mobil_unggulan_terjual_menampilkan_badge_dan_menonaktifkan_tombol_test_drive(): void
    {
        config(['dealer.hero.background' => 'showcase']);

        $car = $this->car('Nissan', 'Sport', 'Silvia S15', [
            'is_featured' => true,
            'stock' => 0,
        ]);
        $this->withPhoto($car);

        $html = $this->get(route('home'))
            ->assertOk()
            ->assertSee('TERJUAL')
            ->assertSee('disabled', false)
            ->assertSee('aria-disabled="true"', false)
            ->getContent();

        $this->assertStringContainsString('Jadwalkan Test Drive', $html);
    }

    public function test_dua_mobil_unggulan_tampil_berdampingan_simetris(): void
    {
        config(['dealer.hero.background' => 'showcase']);

        foreach (range(1, 2) as $i) {
            $car = $this->car('Nissan', 'Sport', "Silvia {$i}", ['is_featured' => true]);
            $this->withPhoto($car);
        }

        $html = $this->get(route('home'))
            ->assertOk()
            ->assertSee('scroll-showcase-track is-pair', false)
            ->assertSee('2 mobil pilihan Dealer Maju.')
            ->getContent();

        $this->assertSame(2, substr_count($html, 'class="scroll-showcase-card"'));
    }
}
