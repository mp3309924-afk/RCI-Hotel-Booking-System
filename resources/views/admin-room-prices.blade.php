@extends('staff-layout', ['staffRole' => 'admin', 'dashboardRoute' => 'admin.dashboard'])

@section('title', 'Manage Room Rates')

@section('content')
    <section class="card staff-card">
        <h2>Manage Room Rates</h2>
        <p>Set the nightly rates shown to guests on the booking page.</p>

        <form class="staff-form staff-form--rates" method="POST" action="{{ route('admin.room-prices.update') }}">
            @csrf
            @method('PUT')

            <label for="standard-rate">Standard room rate per night</label>
            <div class="currency-input">
                <span aria-hidden="true">₱</span>
                <input id="standard-rate" type="number" name="standard" min="0" max="10000000" step="0.01" value="{{ old('standard', $roomPrices['Standard'] ?? '') }}" required>
            </div>

            <label for="deluxe-rate">Deluxe room rate per night</label>
            <div class="currency-input">
                <span aria-hidden="true">₱</span>
                <input id="deluxe-rate" type="number" name="deluxe" min="0" max="10000000" step="0.01" value="{{ old('deluxe', $roomPrices['Deluxe'] ?? '') }}" required>
            </div>

            <label for="suite-rate">Suite room rate per night</label>
            <div class="currency-input">
                <span aria-hidden="true">₱</span>
                <input id="suite-rate" type="number" name="suite" min="0" max="10000000" step="0.01" value="{{ old('suite', $roomPrices['Suite'] ?? '') }}" required>
            </div>

            <button type="submit">Save Room Rates</button>
        </form>
    </section>

    <section class="card staff-card">
        <h2>Room Inventory</h2>
        <p>Pending, confirmed, and checked-in reservations occupy rooms for their stay dates.</p>

        <form class="staff-form staff-form--inventory" method="POST" action="{{ route('admin.room-inventory.update') }}">
            @csrf
            @method('PUT')

            <label for="standard-rooms">Total Standard rooms</label>
            <input id="standard-rooms" type="number" name="standardRooms" min="0" max="1000" step="1" value="{{ old('standardRooms', $roomInventory['Standard']) }}" required>

            <label for="deluxe-rooms">Total Deluxe rooms</label>
            <input id="deluxe-rooms" type="number" name="deluxeRooms" min="0" max="1000" step="1" value="{{ old('deluxeRooms', $roomInventory['Deluxe']) }}" required>

            <label for="suite-rooms">Total Suite rooms</label>
            <input id="suite-rooms" type="number" name="suiteRooms" min="0" max="1000" step="1" value="{{ old('suiteRooms', $roomInventory['Suite']) }}" required>

            <button type="submit">Save Room Inventory</button>
        </form>
    </section>
@endsection
