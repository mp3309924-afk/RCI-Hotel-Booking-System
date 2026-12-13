
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receptionist Dashboard - RCI Grand Hotel</title>
    <link rel="stylesheet" href="{{ asset('hotel.css') }}">
</head>
<body>
    <header>
        <h1>RCI GRAND HOTEL</h1>
        <nav class="staff-nav" aria-label="Staff navigation">
            <a href="{{ route('customer.home') }}">Home</a>
            <a href="{{ route('receptionist.dashboard') }}">Dashboard</a>
            <form class="receptionist-logout" method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit">Logout</button>
            </form>
        </nav>
    </header>

    <main class="container">
        <section class="card receptionist-dashboard">
            <h2>Receptionist Dashboard</h2>
            <p>Welcome, Receptionist!</p>

            <h3>Receptionist Features</h3>
            <ul class="receptionist-features">
                <li><a href="{{ route('receptionist.reservations.index') }}">View Guest Reservations</a></li>
                <li><a href="{{ route('receptionist.reservations.create') }}">Register Guest Bookings</a></li>
                <li><a href="{{ route('receptionist.reservations.index') }}">Update Check-in Status</a></li>
                <li><a href="{{ route('receptionist.reservations.index', ['status' => 'Checked In']) }}">Update Check-out Status</a></li>
            </ul>

        </section>
    </main>
</body>
</html>
