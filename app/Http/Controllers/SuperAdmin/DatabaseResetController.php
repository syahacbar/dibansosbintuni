<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Services\SuperAdmin\DatabaseResetService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DatabaseResetController extends Controller
{
    public function index(Request $request, DatabaseResetService $service)
    {
        abort_unless($request->user()->hasRole('Super Admin'), 403);

        return view('super-admin.database-reset.index', ['options' => DatabaseResetService::OPTIONS]);
    }

    public function preview(Request $request, DatabaseResetService $service)
    {
        abort_unless($request->user()->hasRole('Super Admin'), 403);
        $data = $request->validate([
            'tables' => ['required', 'array', 'min:1'],
            'tables.*' => ['required', 'string', 'distinct', Rule::in(array_keys(DatabaseResetService::OPTIONS))],
        ]);
        $plan = $service->plan($data['tables']);
        $token = bin2hex(random_bytes(32));
        $request->session()->put('database_reset', ['selected' => $data['tables'], 'plan' => $plan, 'token' => $token, 'user_id' => $request->user()->id, 'expires' => now()->addMinutes(10)->timestamp]);

        return redirect()->route('super-admin.database-reset.review');
    }

    public function review(Request $request)
    {
        abort_unless($request->user()->hasRole('Super Admin'), 403);
        $pending = $request->session()->get('database_reset');
        if (! $pending || $pending['user_id'] !== $request->user()->id || $pending['expires'] < now()->timestamp) {
            return redirect()->route('super-admin.database-reset.index');
        }

        return view('super-admin.database-reset.preview', ['plan' => $pending['plan'], 'token' => $pending['token']]);
    }

    public function destroy(Request $request, DatabaseResetService $service)
    {
        abort_unless($request->user()->hasRole('Super Admin'), 403);
        $request->validate(['password' => ['required', 'current_password'], 'confirmation' => ['required', Rule::in(['RESET DATA'])], 'token' => ['required', 'string']]);
        $pending = $request->session()->get('database_reset');
        abort_unless($pending && $pending['user_id'] === $request->user()->id && $pending['expires'] >= now()->timestamp && hash_equals($pending['token'], $request->input('token')), 419);
        $service->reset($pending['selected'], $pending['plan']);
        $request->session()->forget('database_reset');

        return redirect()->route('super-admin.database-reset.index')->with('success', 'Data yang dipilih berhasil dikosongkan. Data master tetap tersimpan.');
    }
}
