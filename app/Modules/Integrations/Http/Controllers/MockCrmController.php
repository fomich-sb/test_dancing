<?php

namespace App\Modules\Integrations\Http\Controllers;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

class MockCrmController extends Controller
{
    public function show(): Response
    {
        return Inertia::render('MockCrm/Index', [
            'events' => [],
        ]);
    }
}
