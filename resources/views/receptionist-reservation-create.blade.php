@extends('staff-layout', ['staffRole' => 'receptionist', 'dashboardRoute' => 'receptionist.dashboard'])

@section('title', 'Register Guest Booking')

@section('content')
    <section class="card staff-card">
        <h2>Register Guest Booking</h2>
        <p>Enter the guest and stay details to create a pending reservation.</p>

        <form class="staff-form" method="POST" action="{{ route('receptionist.reservations.store') }}">
            @csrf

            <label for="guest-name">Full name</label>
            <input id="guest-name" type="text" name="guestName" value="{{ old('guestName') }}" maxlength="100" required>

            <label for="guest-email">Email address</label>
            <input id="guest-email" type="email" name="email" value="{{ old('email') }}" maxlength="150" required>

            <label for="guest-contact">Contact number</label>
            <input id="guest-contact" type="text" name="contact" value="{{ old('contact') }}" maxlength="30" required>

            <label for="room-type">Room type</label>
            <select id="room-type" name="roomType" required>
                <option value="">Select a room</option>
                @foreach (['Standard', 'Deluxe', 'Suite'] as $roomType)
                    <option value="{{ $roomType }}" @selected(old('roomType') === $roomType)>{{ $roomType }}</option>
                @endforeach
            </select>

            <label for="check-in">Check-in date</label>
            <input id="check-in" type="date" name="checkIn" value="{{ old('checkIn') }}" min="{{ now()->toDateString() }}" required>

            <label for="check-out">Check-out date</label>
            <input id="check-out" type="date" name="checkOut" value="{{ old('checkOut') }}" required>

            <label for="guest-count">Number of guests</label>
            <input id="guest-count" type="number" name="guests" value="{{ old('guests', 1) }}" min="1" max="20" required>

            <button type="submit">Save Reservation</button>
        </form>
    </section>
@endsection
