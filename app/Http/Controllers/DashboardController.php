<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\DashboardService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __construct(private readonly DashboardService $dashboard) {}

    /**
     * Show the role-aware dashboard.
     */
    public function __invoke(Request $request): Response
    {
        /** @var User|null $user */
        $user = $request->user();

        return Inertia::render('dashboard', [
            'peran' => $user?->peran?->value,
            'stats' => $user !== null ? $this->dashboard->statsFor($user) : [],
        ]);
    }
}
