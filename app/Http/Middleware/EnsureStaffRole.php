<?php

namespace App\Http\Middleware;

use App\Services\PrivateJsonStore;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureStaffRole
{
    public function __construct(private PrivateJsonStore $store) {}

    public function handle(Request $request, Closure $next, string $role): Response
    {
        $staff = $request->session()->get('staff');

        if (! $staff) {
            return redirect('/login');
        }

        if (($staff['role'] ?? '') !== $role) {
            abort(403, 'You are not authorized to access this page.');
        }

        $activeAccount = collect($this->store->read('staff.json'))->contains(
            static fn (array $account): bool => ($account['username'] ?? null) === ($staff['username'] ?? null)
                && ($account['role'] ?? null) === $role,
        );

        if (! $activeAccount) {
            $request->session()->forget('staff');

            return redirect()->route('login')
                ->withErrors(['login' => 'This staff account is no longer active.']);
        }

        return $next($request);
    }
}
