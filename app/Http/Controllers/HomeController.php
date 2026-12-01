<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Car;
use App\Models\Category;
use App\Models\Promo;
use App\Models\Service;
use App\Models\Testimonial;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

class HomeController extends Controller
{
    public const LATEST_CARS = 14;

    public const RUNNING_PROMOS = 3;

    public const FEATURED_SERVICES = 4;

    public const TESTIMONIALS = 3;

    /**
     * Beranda. Jumlah query tetap (tidak bertambah seiring jumlah data).
     */
    public function __invoke(): View
    {
        $activeCars = fn (Builder $query) => $query->active();

        return view('pages.home', [
            'activeCarCount' => Car::query()->active()->count(),
            'latestCars' => Car::query()
                ->active()
                ->with(Car::CARD_RELATIONS)
                ->latest()
                ->orderByDesc('id')
                ->limit(self::LATEST_CARS)
                ->get(),
            // Promo umum, atau promo khusus mobil yang masih aktif di katalog.
            'promos' => Promo::query()
                ->active()
                ->where(fn (Builder $query) => $query->whereNull('car_id')->orWhereHas('car', $activeCars))
                ->with('car.brand')
                ->latest()
                ->orderByDesc('id')
                ->limit(self::RUNNING_PROMOS)
                ->get(),
            'brands' => Brand::query()
                ->select(['id', 'name', 'slug'])
                ->whereHas('cars', $activeCars)
                ->withCount(['cars' => $activeCars])
                ->orderBy('name')
                ->get(),
            'categories' => Category::query()
                ->select(['id', 'name', 'slug'])
                ->whereHas('cars', $activeCars)
                ->withCount(['cars' => $activeCars])
                ->orderBy('name')
                ->get(),
            // Ulasan yang disetujui admin + ringkasan rating (1 query agregat).
            // Mobil unggulan pilihan admin (aktif + punya foto, maks. 5), terakhir diubah duluan; kosong = pilihan otomatis.
            'chosenFeaturedCars' => Car::query()
                ->featuredOnHome()
                ->with(array_merge(Car::CARD_RELATIONS, ['images:id,car_id,path,thumb_path,color_name,is_primary,sort_order']))
                ->latest('updated_at')
                ->orderByDesc('id')
                ->limit(Car::MAX_FEATURED_ON_HOME)
                ->get(),
            // Cadangan bila admin belum memilih: Nissan berfoto terbaru, lalu mobil berfoto terbaru lainnya.
            'autoFeaturedCar' => Car::query()
                ->active()
                ->whereHas('primaryImage')
                ->with(array_merge(Car::CARD_RELATIONS, ['images:id,car_id,path,thumb_path,color_name,is_primary,sort_order']))
                ->orderByRaw('CASE WHEN brand_id IN (SELECT id FROM brands WHERE slug = ?) THEN 0 ELSE 1 END', ['nissan'])
                ->latest()
                ->orderByDesc('id')
                ->first(),
            'testimonials' => Testimonial::query()
                ->approved()
                ->with([
                    'user:id,name',
                    'purchaseRequest:id,car_id',
                    'purchaseRequest.car:id,brand_id,name,year',
                    'purchaseRequest.car.brand:id,name',
                ])
                ->latest('approved_at')
                ->orderByDesc('id')
                ->limit(self::TESTIMONIALS)
                ->get(),
            'ratingSummary' => Testimonial::query()
                ->approved()
                ->selectRaw('COUNT(*) AS total, AVG(rating) AS average')
                ->toBase()
                ->first(),
            'services' => Service::query()
                ->active()
                ->select(['id', 'name', 'slug', 'description', 'price_from', 'duration_minutes'])
                ->orderBy('id')
                ->limit(self::FEATURED_SERVICES)
                ->get(),
        ]);
    }
}
