<?php

namespace App\Domains\Hr\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;

class EmployeeController extends Controller
{
    public function index(): RedirectResponse
    {
        return redirect()->route('admin.staff.index');
    }

    public function store(): RedirectResponse
    {
        return redirect()->route('admin.staff.index');
    }

    public function update(): RedirectResponse
    {
        return redirect()->route('admin.staff.index');
    }

    public function destroy(): RedirectResponse
    {
        return redirect()->route('admin.staff.index');
    }

    public function checkIn(): RedirectResponse
    {
        return redirect()->route('operations.staff-attendance.index');
    }

    public function checkOut(): RedirectResponse
    {
        return redirect()->route('operations.staff-attendance.index');
    }
}
