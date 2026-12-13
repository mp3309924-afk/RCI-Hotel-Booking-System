
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RCI Grand Hotel</title>
    <link rel="stylesheet" href="{{ asset('hotel.css') }}">
</head>
<body>

<header>
    <h1>RCI GRAND HOTEL</h1>
    <p>Hotel Booking and Reservation System</p>
</header>

<nav>
    <a href="#home">Home</a>
    <a href="#booking">Book a Room</a>
    <a href="#adminLogin" id="adminNav">Admin Login</a>
    <a href="#" id="logoutBtn" hidden>Logout</a>
</nav>

<section class="welcome" id="home">
    <h2>Welcome to RCI Grand Hotel</h2>
    <p>Experience comfort, luxury, and convenient booking.</p>
    <a href="#booking" class="btn">Book Now</a>
</section>

<div class="container">

    <!-- GUEST BOOKING -->
    <section id="booking" class="card">
        <h2>Room Reservation</h2>

        <form id="bookingForm">
            <label>Guest Name</label>
            <input type="text" id="guestName" required>

            <label>Email Address</label>
            <input type="email" id="email" required>

            <label>Contact Number</label>
            <input type="tel" id="contact" required>

            <label>Room Type</label>
            <select id="roomType" required>
                <option value="">Select Room</option>
                <option value="Standard">Standard</option>
                <option value="Deluxe">Deluxe</option>
                <option value="Suite">Suite</option>
            </select>

            <label>Check-in Date</label>
            <input type="date" id="checkIn" required>

            <label>Check-out Date</label>
            <input type="date" id="checkOut" required>

            <label>Number of Guests</label>
            <input type="number" id="guests"
                   min="1" max="10" value="1" required>

            <button type="submit">Confirm Reservation</button>
        </form>

        <div id="message"></div>
    </section>

    <!-- ADMIN LOGIN -->
    <section id="adminLogin" class="card hidden">
        <h2>Administrator Login</h2>

        <form id="loginForm">
            <label>Username</label>
            <input type="text" id="adminUsername"
                   placeholder="Enter username" required>

            <label>Password</label>
            <input type="password" id="adminPassword"
                   placeholder="Enter password" required>

            <button type="submit">Login</button>
        </form>

        <div id="loginMessage"></div>
    </section>

    <!-- ADMIN DASHBOARD -->
    <section id="adminDashboard" class="hidden">

        <div class="card">
            <h2>Admin / Manager Dashboard</h2>
            <p>Welcome, Administrator!</p>

            <div class="stats">

                <div class="stat-box">
                    <h3>Total Reservations</h3>
                    <p id="totalBookings">0</p>
                </div>

                <div class="stat-box">
                    <h3>Confirmed</h3>
                    <p id="confirmedBookings">0</p>
                </div>

                <div class="stat-box">
                    <h3>Cancelled</h3>
                    <p id="cancelledBookings">0</p>
                </div>

                <div class="stat-box">
                    <h3>Total Revenue</h3>
                    <p id="totalRevenue">₱0</p>
                </div>

            </div>
        </div>

        <!-- RESERVATION MANAGEMENT -->
        <div class="card">
            <h2>Manage Reservations</h2>

            <div class="actions">
                <input type="text" id="search"
                       placeholder="Search guest or reference number...">

                <select id="filter">
                    <option value="All">All Reservations</option>
                    <option value="Confirmed">Confirmed</option>
                    <option value="Cancelled">Cancelled</option>
                </select>

                <button type="button" id="addBookingBtn">
                    + Add Reservation
                </button>
            </div>

            <div class="table-container">
                <table>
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
                            <th>Total</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody id="bookingTable"></tbody>
                </table>
            </div>

            <div class="actions">
                <button type="button" id="exportBtn">
                    Export JSON
                </button>

                <label class="upload-btn">
                    Import JSON
                    <input type="file" id="importFile"
                           accept=".json" hidden>
                </label>
            </div>
        </div>

        <!-- ROOM PRICE MANAGEMENT -->
        <div class="card">
            <h2>Manage Room Prices</h2>

            <form id="priceForm">
                <label>Standard Room Price (₱)</label>
                <input type="number" id="standardPrice"
                       min="1" required>

                <label>Deluxe Room Price (₱)</label>
                <input type="number" id="deluxePrice"
                       min="1" required>

                <label>Suite Room Price (₱)</label>
                <input type="number" id="suitePrice"
                       min="1" required>

                <button type="submit">Update Room Prices</button>
            </form>

            <p id="priceMessage"></p>
        </div>

    </section>

</div>

<footer>
    <p>© 2026 RCI Grand Hotel | Hotel Booking System</p>
</footer>

<script src="Hotels.js"></script>

</body>
</html>
