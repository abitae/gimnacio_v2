<?php

namespace App\Domains\Identity\Http\Controllers;

use App\Domains\Identity\Support\AdminCatalog;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminDashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $sections = AdminCatalog::forUser($request->user());

        abort_if($sections === [], 403);

        return Inertia::render('Admin/Hub', [
            'sections' => $sections,
        ]);
    }
}
