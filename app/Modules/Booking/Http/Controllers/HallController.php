<?php

namespace App\Modules\Booking\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Booking\Models\Hall;
use App\Modules\Booking\Services\HallProvisioner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class HallController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Halls/Index', [
            'halls' => Hall::query()->with('schedules')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, HallProvisioner $halls): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($halls, $validated) {
            $halls->create($validated['name'], $validated['description'] ?? null);
        });

        return back();
    }

    public function update(Request $request, Hall $hall): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['required', 'boolean'],
            'opens_at' => ['required', 'date_format:H:i'],
            'closes_at' => ['required', 'date_format:H:i', 'after:opens_at'],
        ]);

        DB::transaction(function () use ($hall, $validated) {
            $hall->update([
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'is_active' => $validated['is_active'],
            ]);

            foreach (range(0, 6) as $weekday) {
                $hall->schedules()->updateOrCreate(
                    ['weekday' => $weekday],
                    [
                        'opens_at' => $validated['opens_at'].':00',
                        'closes_at' => $validated['closes_at'].':00',
                    ],
                );
            }
        });

        return back();
    }
}
