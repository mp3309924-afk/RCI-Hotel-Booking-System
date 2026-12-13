@extends('staff-layout', ['staffRole' => 'admin', 'dashboardRoute' => 'admin.dashboard'])

@section('title', 'Manage Reservations')

@section('content')
    <section class="card staff-card">
        <h2>Manage Reservations</h2>
        <p>Review guest bookings, update reservation status, or remove a reservation.</p>

        @if (count($reservations) === 0)
            <p class="empty-state">There are no reservations yet.</p>
        @else
            <div class="table-container">
                <table class="staff-table">
                    <thead>
                        <tr>
                            <th>Reference</th>
                            <th>Guest</th>
                            <th>Email</th>
                            <th>Contact</th>
                            <th>Room</th>
                            <th>Check-in</th>
                            <th>Check-out</th>
                            <th>Guests</th>
                            <th>Status</th>
                            <th>Update status</th>
                            <th>Delete</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($reservations as $reservation)
                            <tr>
                                <td>{{ $reservation['id'] ?? '-' }}</td>
                                <td>{{ $reservation['guestName'] ?? 'Unknown guest' }}</td>
                                <td>{{ $reservation['email'] ?? '-' }}</td>
                                <td>{{ $reservation['contact'] ?? '-' }}</td>
                                <td>{{ $reservation['roomType'] ?? '-' }}</td>
                                <td>{{ $reservation['checkIn'] ?? '-' }}</td>
                                <td>{{ $reservation['checkOut'] ?? '-' }}</td>
                                <td>{{ $reservation['guests'] ?? '-' }}</td>
                                <td>{{ $reservation['status'] ?? 'Pending' }}</td>
                                <td>
                                    <form class="table-action-form" method="POST" action="{{ route('admin.reservations.status', $reservation['id']) }}">
                                        @csrf
                                        @method('PATCH')
                                        <label class="sr-only" for="admin-status-{{ $reservation['id'] }}">Status for {{ $reservation['guestName'] ?? 'reservation' }}</label>
                                        <select id="admin-status-{{ $reservation['id'] }}" name="status" required>
                                            @foreach ($statuses as $status)
                                                <option value="{{ $status }}" @selected(($reservation['status'] ?? 'Pending') === $status)>{{ $status }}</option>
                                            @endforeach
                                        </select>
                                        <button type="submit">Save</button>
                                    </form>
                                </td>
                                <td>
                                    <form class="table-action-form" method="POST" action="{{ route('admin.reservations.destroy', $reservation['id']) }}" onsubmit="return confirm('Delete this reservation?');">
                                        @csrf
                                        @method('DELETE')
                                        <button class="cancel-btn" type="submit">Delete</button>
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
