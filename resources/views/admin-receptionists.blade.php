@extends('staff-layout', ['staffRole' => 'admin', 'dashboardRoute' => 'admin.dashboard'])

@section('title', 'Manage Receptionists')

@section('content')
    <section class="card staff-card">
        <h2>Manage Receptionists</h2>
        <p>Create a receptionist login or remove an account that is no longer needed.</p>

        <form class="staff-form" method="POST" action="{{ route('admin.receptionists.store') }}">
            @csrf

            <label for="username">Username</label>
            <input id="username" type="text" name="username" value="{{ old('username') }}" autocomplete="username" minlength="3" maxlength="50" required>

            <label for="password">Temporary password</label>
            <input id="password" type="password" name="password" autocomplete="new-password" minlength="8" required>

            <label for="password-confirmation">Confirm password</label>
            <input id="password-confirmation" type="password" name="password_confirmation" autocomplete="new-password" minlength="8" required>

            <button type="submit">Add Receptionist</button>
        </form>

        <h3>Receptionist Accounts</h3>
        @if (count($receptionists) === 0)
            <p class="empty-state">No receptionist accounts found.</p>
        @else
            <div class="table-container">
                <table class="staff-table">
                    <thead>
                        <tr>
                            <th>Username</th>
                            <th>Account action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($receptionists as $account)
                            <tr>
                                <td>{{ $account['username'] }}</td>
                                <td>
                                    <form class="table-action-form" method="POST" action="{{ route('admin.receptionists.destroy', $account['username']) }}" onsubmit="return confirm('Remove this receptionist account?');">
                                        @csrf
                                        @method('DELETE')
                                        <button class="cancel-btn" type="submit">Remove Account</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
