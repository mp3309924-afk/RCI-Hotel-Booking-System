
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - RCI Grand Hotel</title>
    <link rel="stylesheet" href="{{ asset('hotel.css') }}">
</head>
<body>
    <header class="admin-header">
        <h1>RCI GRAND HOTEL</h1>
        <p>Administration</p>
        <nav class="staff-nav" aria-label="Staff navigation">
            <a href="{{ route('customer.home') }}">Home</a>
            <a href="{{ route('admin.dashboard') }}">Dashboard</a>
            <form class="admin-logout" method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit">Logout</button>
            </form>
        </nav>
    </header>

    <main class="container">
        <section class="card admin-dashboard">
            <h2>Admin Dashboard</h2>
            <p>Welcome, Admin!</p>

            <h3>Admin Features</h3>
            <ul class="admin-features">
                <li><a href="{{ route('admin.reservations.index') }}">Manage Reservations</a></li>
                <li><a href="{{ route('admin.room-prices.index') }}">Manage Room Rates &amp; Inventory</a></li>
                <li><a href="{{ route('admin.receptionists.index') }}">Manage Receptionists</a></li>
                <li><a href="{{ route('admin.reports.index') }}">View Reports</a></li>
            </ul>

        </section>
    </main>
</body>
</html>
