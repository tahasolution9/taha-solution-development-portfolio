<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreShipmentRequest;
use App\Models\Shipment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ShipmentController extends Controller
{
    /** Operations dashboard: KPIs + shipments needing attention. */
    public function dashboard()
    {
        return view('dashboard', [
            'activeCount'  => Shipment::active()->count(),
            'delayed'      => Shipment::where('status', 'delayed')->with('driver')->get(),
            'onTimeRate'   => Shipment::onTimeRate(),
            'weeklyTotals' => Shipment::completedPerDay(days: 7),
        ]);
    }

    /** Searchable, filterable shipment pipeline. */
    public function index(Request $request)
    {
        $shipments = Shipment::query()
            ->with('driver')
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->q, fn ($q, $term) => $q->where(function ($inner) use ($term) {
                $inner->where('reference', 'like', "%{$term}%")
                      ->orWhere('from_city', 'like', "%{$term}%")
                      ->orWhere('to_city', 'like', "%{$term}%")
                      ->orWhere('customer', 'like', "%{$term}%");
            }))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('shipments.index', compact('shipments'));
    }

    public function store(StoreShipmentRequest $request): RedirectResponse
    {
        $shipment = Shipment::create([
            ...$request->validated(),
            'reference' => Shipment::nextReference(),
            'status'    => 'pending',
        ]);

        return back()->with('success', "Shipment {$shipment->reference} created.");
    }

    /** Move a shipment one step through the status pipeline. */
    public function advance(Shipment $shipment): RedirectResponse
    {
        Gate::authorize('advance', $shipment);

        $next = $shipment->nextStatus();
        abort_if($next === null, 422, 'Shipment is already delivered.');

        $shipment->update([
            'status'       => $next,
            'delivered_at' => $next === 'delivered' ? now() : null,
        ]);

        return back()->with('success', "{$shipment->reference} is now {$next}.");
    }

    /** Streamed CSV export — memory-safe for large lists. */
    public function export(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Reference', 'From', 'To', 'Customer', 'Driver', 'Status']);
            Shipment::with('driver')->chunk(500, function ($rows) use ($out) {
                foreach ($rows as $s) {
                    fputcsv($out, [$s->reference, $s->from_city, $s->to_city,
                                   $s->customer, $s->driver?->name, $s->status]);
                }
            });
            fclose($out);
        }, 'fleetpulse-shipments.csv');
    }
}
