<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Models\Country;
use App\Models\Currency;
use App\Models\State;
use App\Models\TransportType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class LookupController extends Controller
{
    public function countries(Request $request)
    {
        $search = $request->query('search');

        if ($search) {
            return Country::query()
                ->select('id', 'name', 'latitude', 'longitude')
                ->where('name', 'like', "%{$search}%")
                ->orderBy('name')
                ->get();
        }

        return Cache::remember('lookup:countries', now()->addHour(), function () {
            return Country::query()
                ->select('id', 'name', 'latitude', 'longitude')
                ->orderBy('name')
                ->get();
        });
    }

    /** Provinces of a country (vacancy hiring areas). */
    public function states(Request $request)
    {
        $request->validate([
            'country_id' => 'required|integer',
        ]);

        $countryId = $request->integer('country_id');

        return Cache::remember("lookup:states:{$countryId}", now()->addHours(6), function () use ($countryId) {
            return State::query()
                ->select('id', 'name', 'country_id', 'latitude', 'longitude')
                ->where('country_id', $countryId)
                ->orderBy('name')
                ->get();
        });
    }

    public function cities(Request $request)
    {

        $request->validate([
            'country_id' => 'required|integer',
            'state_id' => 'nullable|integer',
            'search' => 'nullable|string',
        ]);

        $countryId = $request->query('country_id');
        $stateId = $request->query('state_id');
        $search = $request->query('search');

        if ($search) {
            return City::query()
                ->select('id', 'name', 'state_id', 'country_id', 'latitude', 'longitude')
                ->when($countryId, fn($q) => $q->where('country_id', $countryId))
                ->where('name', 'like', "%{$search}%")
                ->orderBy('name')
                ->get();
        }

        $cacheKey = 'lookup:cities:v2:' . ($countryId ?? 'all') . ':' . ($stateId ?? 'all');

        return Cache::remember($cacheKey, now()->addHours(6), function () use ($countryId, $stateId) {
            return City::query()
                ->select('id', 'name', 'state_id', 'country_id', 'latitude', 'longitude')
                ->when($countryId, fn($q) => $q->where('country_id', $countryId))
                ->when($stateId, fn($q) => $q->where('state_id', $stateId))
                ->orderBy('name')
                ->get();
        });
    }

    public function transportTypes()
    {
        return TransportType::query()->orderBy('name')->get();
    }

    public function currencies()
    {
        return Cache::remember('lookup:currencies', now()->addDay(), function () {
            return Currency::query()
                ->select('id', 'code', 'symbol', 'name', 'name_en', 'name_ru')
                ->orderBy('code')
                ->get();
        });
    }
}
