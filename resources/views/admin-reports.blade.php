@extends('staff-layout', ['staffRole' => 'admin', 'dashboardRoute' => 'admin.dashboard'])

@section('title', 'Reservation Reports')

@section('content')
    <section class="card staff-card report-card">
        <h2>Reservation Reports</h2>
        <p>Current booking totals grouped by status and room type.</p>

        <div class="stats">
            <div class="stat-box">
                <h3>Total reservations</h3>
                <p>{{ $totalReservations }}</p>
            </div>
            @foreach ($statusCounts as $status => $count)
                <div class="stat-box">
                    <h3>{{ $status }}</h3>
                    <p>{{ $count }}</p>
                </div>
            @endforeach
        </div>

        <h3>Reservations by room type</h3>
        <div class="table-container">
            <table class="staff-table">
                <thead>
                    <tr>
                        <th>Room type</th>
                        <th>Reservations</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($roomTypeCounts as $roomType => $count)
                        <tr>
                            <td>{{ $roomType }}</td>
                            <td>{{ $count }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endsection
