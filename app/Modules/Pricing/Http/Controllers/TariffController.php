<?php

namespace App\Modules\Pricing\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Booking\Models\Hall;
use App\Modules\Pricing\Models\TariffRule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TariffController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Tariffs', [
            'halls' => Hall::query()->orderBy('name')->get(['id', 'name']),
            'rules' => TariffRule::query()
                ->with('hall')
                ->orderByDesc('priority')
                ->orderBy('id')
                ->get()
                ->map(fn (TariffRule $rule) => [
                    'id' => $rule->id,
                    'hall_id' => $rule->hall_id,
                    'hall_name' => $rule->hall?->name,
                    'weekday' => $rule->weekday,
                    'time_from' => $rule->time_from ? substr((string) $rule->time_from, 0, 5) : null,
                    'time_to' => $rule->time_to ? substr((string) $rule->time_to, 0, 5) : null,
                    'price_per_hour' => $rule->price_per_hour,
                    'priority' => $rule->priority,
                ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'hall_id' => ['nullable', 'integer'],
            'weekday' => ['nullable', 'integer', 'between:0,6'],
            'time_from' => ['nullable', 'date_format:H:i'],
            'time_to' => ['nullable', 'date_format:H:i', 'after:time_from'],
            'price_per_hour' => ['required', 'integer', 'min:0'],
            'priority' => ['nullable', 'integer', 'min:0'],
        ]);

        if (! empty($validated['hall_id'])) {
            Hall::query()->findOrFail($validated['hall_id']);
        }

        TariffRule::query()->create([
            'hall_id' => $validated['hall_id'] ?? null,
            'weekday' => $validated['weekday'] ?? null,
            'time_from' => isset($validated['time_from']) ? $validated['time_from'].':00' : null,
            'time_to' => isset($validated['time_to']) ? $validated['time_to'].':00' : null,
            'price_per_hour' => $validated['price_per_hour'],
            'priority' => $validated['priority'] ?? 0,
        ]);

        return back()->with('status', 'Тариф добавлен.');
    }

    public function destroy(TariffRule $tariff): RedirectResponse
    {
        $tariff->delete();

        return back()->with('status', 'Тариф удалён.');
    }
}
