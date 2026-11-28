<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RequireEmployeeProfilePhoto
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if ($user?->role === 'karyawan'
            && !$user->employee?->profile_photo
            && !$request->routeIs('employee.profile.index')
            && !$request->is('api/employee/profile/photo')) {
            return redirect()->route('employee.profile.index')
                ->with('warning', 'Silakan unggah foto profil terlebih dahulu untuk melanjutkan.');
        }

        return $next($request);
    }
}
