<?php

namespace App\Http\Controllers;

use App\Services\PrivateJsonStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ReceptionistManagementController extends Controller
{
    public function index(PrivateJsonStore $store): View
    {
        $receptionists = array_values(array_filter(
            $store->read('staff.json'),
            static fn (array $account): bool => ($account['role'] ?? null) === 'receptionist',
        ));

        usort(
            $receptionists,
            static fn (array $left, array $right): int => strcasecmp(
                $left['username'] ?? '',
                $right['username'] ?? '',
            ),
        );

        return view('admin-receptionists', ['receptionists' => $receptionists]);
    }

    public function store(Request $request, PrivateJsonStore $store): RedirectResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'alpha_dash', 'min:3', 'max:50'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $account = [
            'role' => 'receptionist',
            'username' => $validated['username'],
            'password' => Hash::make($validated['password']),
        ];

        $store->update('staff.json', static function (array &$staff) use ($account): void {
            foreach ($staff as $existingAccount) {
                if (Str::lower($existingAccount['username'] ?? '') === Str::lower($account['username'])) {
                    throw ValidationException::withMessages([
                        'username' => 'That username is already in use.',
                    ]);
                }
            }

            $staff[] = $account;
        });

        return redirect()->route('admin.receptionists.index')
            ->with('success', 'Receptionist account created.');
    }

    public function destroy(string $username, PrivateJsonStore $store): RedirectResponse
    {
        $removed = $store->update('staff.json', static function (array &$staff) use ($username): bool {
            foreach ($staff as $index => $account) {
                if (
                    ($account['role'] ?? null) !== 'receptionist'
                    || ($account['username'] ?? null) !== $username
                ) {
                    continue;
                }

                unset($staff[$index]);
                $staff = array_values($staff);

                return true;
            }

            return false;
        });

        if (! $removed) {
            abort(404, 'Receptionist account not found.');
        }

        return redirect()->route('admin.receptionists.index')
            ->with('success', 'Receptionist account removed.');
    }
}
