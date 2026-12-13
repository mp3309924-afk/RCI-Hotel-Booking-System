<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') - RCI Grand Hotel</title>
    <link rel="stylesheet" href="{{ asset('hotel.css') }}">
</head>
<body>
    <header class="{{ $staffRole === 'admin' ? 'admin-header' : 'receptionist-header' }}">
        <h1>RCI GRAND HOTEL</h1>
        <p>{{ $staffRole === 'admin' ? 'Administration' : 'Reception' }}</p>
        <nav class="staff-nav" aria-label="Staff navigation">
            <a href="{{ route('customer.home') }}">Home</a>
            <a href="{{ route($dashboardRoute) }}">Dashboard</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit">Logout</button>
            </form>
        </nav>
    </header>

    <main class="container staff-page">
        @include('staff-feedback')
        @yield('content')
    </main>
</body>
</html>
