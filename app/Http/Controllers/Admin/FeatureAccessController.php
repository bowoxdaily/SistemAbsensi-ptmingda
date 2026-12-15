<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FeatureAccessController extends Controller
{
    public function index()
    {
        $users = User::where('role', '!=', 'karyawan')
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'role', 'status', 'features']);

        return view('admin.feature-access.index', [
            'users' => $users,
            'features' => User::FEATURES,
        ]);
    }

    public function update(Request $request, User $user)
    {
        if ($user->role === 'karyawan') {
            abort(403, 'Akun karyawan tidak memiliki akses fitur admin.');
        }

        $validated = $request->validate([
            'features' => ['array'],
            'features.*' => ['string', Rule::in(array_keys(User::FEATURES))],
        ]);

        $user->features = array_values(array_unique($validated['features'] ?? []));
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Akses fitur berhasil diperbarui',
            'data' => ['features' => $user->features],
        ]);
    }
}
