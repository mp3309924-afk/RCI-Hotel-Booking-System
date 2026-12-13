@extends('staff-layout', ['staffRole' => 'receptionist', 'dashboardRoute' => 'receptionist.dashboard'])

@section('title', 'Guest Reservations')

@section('content')
    <section class="card staff-card">
        <div class="staff-card-heading">
            <div>
                <h2>Guest Reservations</h2>
                <p>Review bookings and update guest check-in or check-out status.</p>
            </div>
            <a class="btn" href="{{ route('receptionist.reservations.create') }}">Register a Guest Booking</a>
        </div>

        <form class="filter-form" method="GET" action="{{ route('receptionist.reservations.index') }}">
            <label for="status-filter">Filter by status</label>
            <select id="status-filter" name="status">
                <option value="">All reservations</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status }}" @selected($statusFilter === $status)>{{ $status }}</option>
                @endforeach
            </select>
            <button type="submit">Apply Filter</button>
            @if ($statusFilter !== null)
                <a href="{{ route('receptionist.reservations.index') }}">Clear filter</a>
            @endif
        </form>

        @if (count($reservations) === 0)
            <p class="empty-state">No reservations match this view.</p>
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
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($reservations as $reservation)
                            @php($currentStatus = $reservation['status'] ?? 'Pending')
                            <tr>
                                <td>{{ $reservation['id'] ?? '-' }}</td>
                                <td>{{ $reservation['guestName'] ?? 'Unknown guest' }}</td>
                                <td>{{ $reservation['email'] ?? '-' }}</td>
                                <td>{{ $reservation['contact'] ?? '-' }}</td>
                                <td>{{ $reservation['roomType'] ?? '-' }}</td>
                                <td>{{ $reservation['checkIn'] ?? '-' }}</td>
                                <td>{{ $reservation['checkOut'] ?? '-' }}</td>
                                <td>{{ $reservation['guests'] ?? '-' }}</td>
                                <td>{{ $currentStatus }}</td>
                                <td>
                                    @if (count($transitions[$currentStatus] ?? []) > 0)
                                        <form class="table-action-form" method="POST" action="{{ route('receptionist.reservations.status', $reservation['id']) }}">
                                            @csrf
                                            @method('PATCH')
                                            <label class="sr-only" for="receptionist-status-{{ $reservation['id'] }}">Status for {{ $reservation['guestName'] ?? 'reservation' }}</label>
                                            <select id="receptionist-status-{{ $reservation['id'] }}" name="status" required>
                                                @foreach ($transitions[$currentStatus] as $status)
                                                    <option value="{{ $status }}">{{ $status }}</option>
                                                @endforeach
                                            </select>
                                            <button type="submit">Update</button>
                                        </form>
                                    @else
                                        <span>No further status changes</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
