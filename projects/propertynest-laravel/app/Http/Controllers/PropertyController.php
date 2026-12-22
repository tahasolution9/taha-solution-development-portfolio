<?php

namespace App\Http\Controllers;

use App\Models\Property;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PropertyController extends Controller
{
    /** Price bands offered by the filter UI, in Rs lakh [min, max]. */
    private const PRICE_BANDS = [
        'under-1cr' => [0, 100],
        '1-2.5cr'   => [100, 250],
        '2.5-5cr'   => [250, 500],
        'over-5cr'  => [500, null],
    ];

    private const SORTS = [
        'featured'   => ['created_at', 'desc'],
        'price-asc'  => ['price_lakh', 'asc'],
        'price-desc' => ['price_lakh', 'desc'],
        'beds-desc'  => ['beds', 'desc'],
        'area-desc'  => ['area_sqft', 'desc'],
    ];

    /**
     * Listings grid: keyword/area search, type + price-band + beds
     * filters and sorting (demo features 1–3). Only approved listings
     * are public; pending ones live in the admin queue.
     */
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q'     => ['nullable', 'string', 'max:100'],
            'area'  => ['nullable', 'string', 'max:80'],
            'type'  => ['nullable', Rule::in(Property::TYPES)],
            'price' => ['nullable', Rule::in(array_keys(self::PRICE_BANDS))],
            'beds'  => ['nullable', 'integer', 'min:0', 'max:10'],
            'sort'  => ['nullable', Rule::in(array_keys(self::SORTS))],
        ]);

        [$min, $max] = self::PRICE_BANDS[$filters['price'] ?? ''] ?? [null, null];
        [$column, $direction] = self::SORTS[$filters['sort'] ?? 'featured'];

        $properties = Property::query()
            ->approved()
            ->with('agent')
            ->search($filters['q'] ?? null)
            ->inArea($filters['area'] ?? null)
            ->ofType($filters['type'] ?? null)
            ->priceBetween($min, $max)
            ->minBeds($filters['beds'] ?? null)
            ->orderBy($column, $direction)
            ->paginate(12)
            ->withQueryString();

        return view('properties.index', [
            'properties' => $properties,
            'filters'    => $filters,
            'areas'      => Property::approved()->distinct()->orderBy('area')->pluck('area'),
        ]);
    }

    /** Map-style area browse: one zone per area with count + from-price. */
    public function areas()
    {
        $zones = Property::approved()
            ->selectRaw('area, COUNT(*) as listings, MIN(price_lakh) as from_price_lakh')
            ->groupBy('area')
            ->orderBy('area')
            ->get();

        return view('properties.areas', compact('zones'));
    }

    /** Property detail: gallery, features list and the agent card. */
    public function show(Property $property)
    {
        abort_unless($property->approval_status === 'approved', 404);

        $property->load('agent');
        $property->agent->loadCount(['properties' => fn ($q) => $q->approved()]);

        return view('properties.show', compact('property'));
    }

    /**
     * Agents submit new listings; they enter the admin approvals queue
     * as "pending" and stay off the public grid until approved.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title'       => ['required', 'string', 'max:120'],
            'area'        => ['required', 'string', 'max:80'],
            'type'        => ['required', Rule::in(Property::TYPES)],
            'price_lakh'  => ['required', 'integer', 'min:1'],
            'beds'        => ['required', 'integer', 'min:0', 'max:20'],
            'baths'       => ['required', 'integer', 'min:0', 'max:20'],
            'area_sqft'   => ['required', 'integer', 'min:100'],
            'description' => ['nullable', 'string', 'max:2000'],
            'features'    => ['nullable', 'array'],
            'features.*'  => ['string', 'max:80'],
        ]);

        $request->user()->agent->properties()->create([
            ...$data,
            'slug'            => str($data['title'])->slug() . '-' . uniqid(),
            'status'          => 'for_sale',
            'approval_status' => 'pending',
        ]);

        return back()->with('success', 'Listing submitted for approval.');
    }
}
