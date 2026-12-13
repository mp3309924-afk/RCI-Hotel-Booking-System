
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RCI Grand Hotel</title>
    <link rel="stylesheet" href="{{ secure_asset('hotel.css') }}">
</head>
<body>

    <header>
        <h1>RCI GRAND HOTEL</h1>
        <nav class="staff-nav">
            <a href="{{ route('customer.home') }}">Home</a>
            <a href="#rooms">Our Rooms</a>
            <a href="#booking">Book a Room</a>
            @if (session('staff.role') === 'admin')
                <a href="{{ route('admin.dashboard') }}">Dashboard</a>
            @elseif (session('staff.role') === 'receptionist')
                <a href="{{ route('receptionist.dashboard') }}">Dashboard</a>
            @endif
            @if (session()->has('staff'))
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit">Logout</button>
                </form>
            @endif
        </nav>
    </header>

    <main class="container">
        <section class="welcome">
            <h2>Welcome to RCI Grand Hotel</h2>
            <p>Enjoy comfort, relaxation, and excellent service.</p>
            <a href="#booking" class="btn">Reserve Your Stay</a>
        </section>

        <section id="tracking" class="card">
            <h2>Track Your Reservation</h2>

            @if ($errors->has('reference'))
                <div class="notice notice--error" role="alert">{{ $errors->first('reference') }}</div>
            @endif

            <form method="POST" action="{{ route('reservations.track') }}">
                @csrf
                <label for="reservation-reference">Reference Number</label>
                <input id="reservation-reference" type="text" name="reference" value="{{ old('reference') }}" required>
                <button type="submit">View Reservation</button>
            </form>

            @isset($trackedReservation)
                <div class="notice notice--success" role="status">
                    <p><strong>Reference:</strong> {{ $trackedReservation['id'] }}</p>
                    <p><strong>Status:</strong> {{ $trackedReservation['status'] ?? 'Pending' }}</p>
                    <p><strong>Guest:</strong> {{ $trackedReservation['guestName'] }}</p>
                    <p><strong>Room:</strong> {{ $trackedReservation['roomType'] }}</p>
                    <p><strong>Stay:</strong> {{ $trackedReservation['checkIn'] }} to {{ $trackedReservation['checkOut'] }}</p>
                </div>
            @endisset
        </section>

        <section id="rooms">
            <h2>Our Rooms</h2>

            <div class="card">
                <button class="room-photo-trigger" type="button" aria-label="View larger photo of the Standard Room" aria-haspopup="dialog">
                    <img class="room-image" src="https://images.unsplash.com/photo-1611892440504-42a792e24d32?auto=format&amp;fit=crop&amp;w=1200&amp;q=80" alt="Standard hotel room" loading="lazy">
                </button>
                <h3>Standard Room</h3>
                <p class="room-details">A cozy layout with a comfortable sleeping area and the essential comforts for a relaxing stay.</p>
                <p class="room-inclusions"><strong>Inclusions:</strong> Wi-Fi, air conditioning, a private bathroom, and a TV.</p>
                <p class="room-rate">
                    Rate per night:
                    {{ isset($roomPrices['Standard']) ? '₱'.number_format((float) $roomPrices['Standard'], 2) : 'Contact reception' }}
                </p>
            </div>

            <div class="card">
                <button class="room-photo-trigger" type="button" aria-label="View larger photo of the Deluxe Room" aria-haspopup="dialog">
                    <img class="room-image" src="https://images.unsplash.com/photo-1590490360182-c33d57733427?auto=format&amp;fit=crop&amp;w=1200&amp;q=80" alt="Deluxe hotel room" loading="lazy">
                </button>
                <h3>Deluxe Room</h3>
                <p class="room-details">A more spacious layout with an inviting area to sit back and unwind.</p>
                <p class="room-inclusions"><strong>Inclusions:</strong> Wi-Fi, air conditioning, a private bathroom, a TV, daily breakfast, in-room tea and coffee, and a welcome drink.</p>
                <p class="room-rate">
                    Rate per night:
                    {{ isset($roomPrices['Deluxe']) ? '₱'.number_format((float) $roomPrices['Deluxe'], 2) : 'Contact reception' }}
                </p>
            </div>

            <div class="card">
                <button class="room-photo-trigger room-photo-trigger--suite" type="button" aria-label="View larger photo of the Suite Room" aria-haspopup="dialog">
                <img class="room-image" src="{{ asset('suite-room.jpg') }}" alt="Luxury hotel suite with a bed and sitting area" loading="lazy">
                </button>
                <h3>Suite Room</h3>
                <p class="room-details">A generous layout with distinct sleeping and living spaces for extra room to relax.</p>
                <p class="room-inclusions"><strong>Inclusions:</strong> Wi-Fi, air conditioning, a private bathroom, a TV, daily breakfast, in-room tea and coffee, a welcome drink, and a separate living area.</p>
                <p class="room-rate">
                    Rate per night:
                    {{ isset($roomPrices['Suite']) ? '₱'.number_format((float) $roomPrices['Suite'], 2) : 'Contact reception' }}
                </p>
            </div>
        </section>

        <section id="booking" class="card">
            <h2>Book Your Room</h2>

            @if (session('success'))
                <div class="notice notice--success" role="status">{{ session('success') }}</div>
            @endif
            @if (session('reservationReference'))
                <div class="notice notice--success" role="status">
                    <strong>Reference number:</strong> {{ session('reservationReference') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="notice notice--error" role="alert">
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('booking.store') }}">
                @csrf

                <label for="booking-guest-name">Full Name</label>
                <input id="booking-guest-name" type="text" name="guestName" value="{{ old('guestName') }}" required>

                <label for="booking-email">Email Address</label>
                <input id="booking-email" type="email" name="email" value="{{ old('email') }}" required>

                <label for="booking-contact">Contact Number</label>
                <input id="booking-contact" type="text" name="contact" value="{{ old('contact') }}" required>

                <label for="booking-room-type">Room Type</label>
                <select id="booking-room-type" name="roomType" required>
                    <option value="">Select Room</option>
                    @foreach (['Standard', 'Deluxe', 'Suite'] as $roomType)
                        <option value="{{ $roomType }}" @selected(old('roomType') === $roomType)>{{ $roomType }}</option>
                    @endforeach
                </select>

                <label for="booking-check-in">Check-in Date</label>
                <input id="booking-check-in" type="date" name="checkIn" min="{{ now()->toDateString() }}" value="{{ old('checkIn') }}" required>

                <label for="booking-check-out">Check-out Date</label>
                <input id="booking-check-out" type="date" name="checkOut" value="{{ old('checkOut') }}" required>

                <label for="booking-guests">Number of Guests</label>
                <input id="booking-guests" type="number" name="guests" min="1" max="20" value="{{ old('guests') }}" required>

                <button type="submit">Submit Reservation</button>
            </form>
        </section>
    </main>

    <dialog class="room-photo-viewer" id="roomPhotoViewer" aria-label="Room photo preview">
        <button class="room-photo-viewer-close" id="closeRoomPhotoViewer" type="button" aria-label="Close photo preview">&times;</button>
        <img id="roomPhotoViewerImage" src="" alt="">
    </dialog>

    <footer>
        <p>&copy; 2026 RCI Grand Hotel. All rights reserved.</p>
        @unless (session()->has('staff'))
            <a href="{{ route('login') }}">Staff Login</a>
        @endunless
    </footer>

    <script src="{{ asset('room-photo-viewer.js') }}" defer></script>
</body>
</html>
