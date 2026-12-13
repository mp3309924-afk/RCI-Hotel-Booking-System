
// =====================================
// RCI GRAND HOTEL
// PART 1: ADMIN LOGIN AND LOGOUT
// =====================================

// ADMIN ACCOUNT
const ADMIN_USERNAME = "admin";
const ADMIN_PASSWORD = "admin123";

// ROOM PRICES
let prices = JSON.parse(
    localStorage.getItem("hotelPrices") ||
    '{"Standard":1500,"Deluxe":2500,"Suite":4000}'
);

// LOAD BOOKINGS
let bookings = JSON.parse(
    localStorage.getItem("hotelBookings") || "[]"
);

// SAVE BOOKINGS
function saveBookings() {
    localStorage.setItem(
        "hotelBookings",
        JSON.stringify(bookings)
    );
}

// SAVE PRICES
function savePrices() {
    localStorage.setItem(
        "hotelPrices",
        JSON.stringify(prices)
    );
}

// GENERATE REFERENCE NUMBER
function generateReference() {
    let reference;

    do {
        reference = "HTL-" +
            Date.now().toString().slice(-8) +
            Math.floor(Math.random() * 100);
    } while (
        bookings.some(b => b.reference === reference)
    );

    return reference;
}

// GET TODAY'S DATE
function getToday() {
    const d = new Date();

    return [
        d.getFullYear(),
        String(d.getMonth() + 1).padStart(2, "0"),
        String(d.getDate()).padStart(2, "0")
    ].join("-");
}

// CHECK ROOM AVAILABILITY
function isRoomAvailable(
    room,
    checkIn,
    checkOut,
    excludeReference = null
) {
    return !bookings.some(booking => {

        if (
            booking.room !== room ||
            booking.status !== "Confirmed" ||
            booking.reference === excludeReference
        ) {
            return false;
        }

        return (
            checkIn < booking.checkOut &&
            checkOut > booking.checkIn
        );
    });
}

// =====================================
// ADMIN LOGIN SYSTEM
// =====================================

const loginSection =
    document.getElementById("adminLogin");

const dashboard =
    document.getElementById("adminDashboard");

const bookingSection =
    document.getElementById("booking");

const adminNav =
    document.getElementById("adminNav");

const logoutBtn =
    document.getElementById("logoutBtn");

// SHOW ADMIN DASHBOARD
function showAdmin() {

    const loggedIn =
        sessionStorage.getItem("adminLoggedIn") === "true";

    dashboard.classList.toggle("hidden", !loggedIn);

    bookingSection.classList.toggle("hidden", loggedIn);

    loginSection.classList.add("hidden");

    document.querySelector(".welcome")
        .classList.toggle("hidden", loggedIn);

    adminNav.classList.toggle("hidden", loggedIn);

    logoutBtn.hidden = !loggedIn;

    if (loggedIn) {
        updateDashboard();
        displayBookings();
        loadPrices();
    }
}

// ADMIN LOGIN BUTTON
adminNav.addEventListener("click", function(e) {

    e.preventDefault();

    loginSection.classList.remove("hidden");

    bookingSection.classList.add("hidden");

    document.querySelector(".welcome")
        .classList.add("hidden");

    loginSection.scrollIntoView({
        behavior: "smooth"
    });
});

// LOGIN FORM
document.getElementById("loginForm")
.addEventListener("submit", function(e) {

    e.preventDefault();

    const username =
        document.getElementById("adminUsername").value.trim();

    const password =
        document.getElementById("adminPassword").value;

    if (
        username === ADMIN_USERNAME &&
        password === ADMIN_PASSWORD
    ) {

        sessionStorage.setItem(
            "adminLoggedIn",
            "true"
        );

        document.getElementById("loginMessage").textContent = "";

        this.reset();

        showAdmin();

        dashboard.scrollIntoView({
            behavior: "smooth"
        });

    } else {

        document.getElementById("loginMessage").style.color = "red";

        document.getElementById("loginMessage").textContent =
            "Invalid username or password!";
    }
});

// LOGOUT BUTTON
logoutBtn.addEventListener("click", function(e) {

    e.preventDefault();

    sessionStorage.removeItem("adminLoggedIn");

    showAdmin();

    window.scrollTo({
        top: 0,
        behavior: "smooth"
    });
});

// END OF PART 1


// =====================================
// PART 2: GUEST BOOKING SYSTEM
// =====================================

// GUEST RESERVATION FORM
document.getElementById("bookingForm")
.addEventListener("submit", function(e) {

    e.preventDefault();

    // GET FORM VALUES
    const name =
        document.getElementById("guestName").value.trim();

    const email =
        document.getElementById("email").value.trim();

    const contact =
        document.getElementById("contact").value.trim();

    const room =
        document.getElementById("roomType").value;

    const checkIn =
        document.getElementById("checkIn").value;

    const checkOut =
        document.getElementById("checkOut").value;

    const guests =
        Number(document.getElementById("guests").value);

    const message =
        document.getElementById("message");

    // VALIDATE EMPTY FIELDS
    if (
        !name ||
        !email ||
        !contact ||
        !room ||
        !checkIn ||
        !checkOut
    ) {
        alert("Please complete all fields.");
        return;
    }

    // VALIDATE EMAIL
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
        alert("Please enter a valid email address.");
        return;
    }

    // VALIDATE GUESTS
    if (
        !Number.isInteger(guests) ||
        guests < 1 ||
        guests > 10
    ) {
        alert("Guests must be between 1 and 10.");
        return;
    }

    // VALIDATE DATES
    if (
        checkIn < getToday() ||
        checkOut <= checkIn
    ) {
        alert("Please select valid check-in and check-out dates.");
        return;
    }

    // CHECK ROOM AVAILABILITY
    if (!isRoomAvailable(room, checkIn, checkOut)) {
        alert("Sorry! This room is already booked for those dates.");
        return;
    }

    // CALCULATE TOTAL
    const start =
        new Date(checkIn + "T00:00:00");

    const end =
        new Date(checkOut + "T00:00:00");

    const nights = Math.round(
        (end - start) / (1000 * 60 * 60 * 24)
    );

    const total = nights * prices[room];

    // CREATE RESERVATION
    const booking = {
        reference: generateReference(),
        name: name,
        email: email,
        contact: contact,
        room: room,
        checkIn: checkIn,
        checkOut: checkOut,
        guests: guests,
        nights: nights,
        total: total,
        status: "Confirmed"
    };

    // SAVE RESERVATION
    bookings.push(booking);

    saveBookings();

    // SUCCESS MESSAGE
    message.style.color = "green";

    message.textContent =
        "Reservation successful! Your Reference Number is: " +
        booking.reference;

    // RESET FORM
    this.reset();

    document.getElementById("checkIn").min = getToday();

    document.getElementById("checkOut").min = getToday();

});

// =====================================
// SET MINIMUM BOOKING DATES
// =====================================

document.getElementById("checkIn").min = getToday();

document.getElementById("checkOut").min = getToday();

// UPDATE CHECK-OUT MINIMUM DATE
document.getElementById("checkIn")
.addEventListener("change", function() {

    document.getElementById("checkOut").min =
        this.value || getToday();

});

// END OF PART 2


// =====================================
// PART 3: ADMIN DASHBOARD
// =====================================

// CHECK ADMIN LOGIN
function isAdmin() {
    return sessionStorage.getItem("adminLoggedIn") === "true";
}

// UPDATE DASHBOARD STATISTICS
function updateDashboard() {

    const confirmed = bookings.filter(
        b => b.status === "Confirmed"
    );

    const cancelled = bookings.filter(
        b => b.status === "Cancelled"
    );

    const revenue = confirmed.reduce(
        (sum, b) => sum + Number(b.total), 0
    );

    document.getElementById("totalBookings").textContent =
        bookings.length;

    document.getElementById("confirmedBookings").textContent =
        confirmed.length;

    document.getElementById("cancelledBookings").textContent =
        cancelled.length;

    document.getElementById("totalRevenue").textContent =
        "₱" + revenue.toLocaleString("en-PH");
}

// REFRESH DASHBOARD
function refreshDashboard() {

    saveBookings();
    displayBookings();
    updateDashboard();
}

// =====================================
// DISPLAY RESERVATIONS
// =====================================

function displayBookings() {

    if (!isAdmin()) return;

    const table = document.getElementById("bookingTable");

    const search = document.getElementById("search")
        .value.toLowerCase();

    const filter = document.getElementById("filter").value;

    table.innerHTML = "";

    const filtered = bookings.filter(b => {

        const matchesSearch =
            b.name.toLowerCase().includes(search) ||
            b.reference.toLowerCase().includes(search);

        const matchesStatus =
            filter === "All" || b.status === filter;

        return matchesSearch && matchesStatus;
    });

    if (filtered.length === 0) {

        table.innerHTML =
            '<tr><td colspan="11">No reservations found.</td></tr>';

        return;
    }

    filtered.forEach(b => {

        const row = document.createElement("tr");

        const values = [
            b.reference,
            b.name,
            b.email,
            b.contact,
            b.room,
            b.checkIn,
            b.checkOut,
            b.guests,
            "₱" + Number(b.total).toLocaleString("en-PH"),
            b.status
        ];

        values.forEach(value => {

            const cell = document.createElement("td");

            cell.textContent = value;

            row.appendChild(cell);
        });

        // ACTION BUTTONS
        const action = document.createElement("td");

        // EDIT BUTTON
        const edit = document.createElement("button");

        edit.textContent = "Edit";
        edit.className = "edit-btn";

        edit.addEventListener("click", function() {
            editBooking(b.reference);
        });

        action.appendChild(edit);

        // CANCEL OR RESTORE BUTTON
        if (b.status === "Confirmed") {

            const cancel = document.createElement("button");

            cancel.textContent = "Cancel";
            cancel.className = "cancel-btn";

            cancel.addEventListener("click", function() {
                cancelBooking(b.reference);
            });

            action.appendChild(cancel);

        } else {

            const restore = document.createElement("button");

            restore.textContent = "Restore";

            restore.addEventListener("click", function() {
                restoreBooking(b.reference);
            });

            action.appendChild(restore);
        }

        row.appendChild(action);

        table.appendChild(row);
    });
}

// =====================================
// ADD RESERVATION (ADMIN)
// =====================================

document.getElementById("addBookingBtn")
.addEventListener("click", function() {

    if (!isAdmin()) return;

    const name = prompt("Enter guest name:");

    if (name === null) return;

    const email = prompt("Enter guest email:");

    if (email === null) return;

    const contact = prompt("Enter contact number:");

    if (contact === null) return;

    const room = prompt(
        "Enter room type: Standard, Deluxe, Suite"
    );

    if (room === null) return;

    const checkIn = prompt(
        "Enter check-in date (YYYY-MM-DD):"
    );

    if (checkIn === null) return;

    const checkOut = prompt(
        "Enter check-out date (YYYY-MM-DD):"
    );

    if (checkOut === null) return;

    const guests = Number(
        prompt("Enter number of guests (1-10):")
    );

    const normalizedRoom = room.trim();

    if (
        !name.trim() ||
        !email.trim() ||
        !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.trim()) ||
        !contact.trim() ||
        !Object.hasOwn(prices, normalizedRoom) ||
        !/^\d{4}-\d{2}-\d{2}$/.test(checkIn) ||
        !/^\d{4}-\d{2}-\d{2}$/.test(checkOut) ||
        checkIn < getToday() ||
        checkOut <= checkIn ||
        !Number.isInteger(guests) ||
        guests < 1 ||
        guests > 10
    ) {
        alert("Invalid reservation information.");
        return;
    }

    if (!isRoomAvailable(normalizedRoom, checkIn, checkOut)) {

        alert("Sorry! This room is unavailable.");

        return;
    }

    const nights = Math.round(
        (
            new Date(checkOut + "T00:00:00") -
            new Date(checkIn + "T00:00:00")
        ) / 86400000
    );

    const booking = {

        reference: generateReference(),

        name: name.trim(),

        email: email.trim(),

        contact: contact.trim(),

        room: normalizedRoom,

        checkIn,

        checkOut,

        guests,

        nights,

        total: nights * prices[normalizedRoom],

        status: "Confirmed"
    };

    bookings.push(booking);

    refreshDashboard();

    alert("Reservation successfully added!");
});

// =====================================
// EDIT RESERVATION (ADMIN)
// =====================================

function editBooking(reference) {

    if (!isAdmin()) return;

    const b = bookings.find(
        booking => booking.reference === reference
    );

    if (!b) return;

    const name = prompt("Guest name:", b.name);

    if (name === null) return;

    const email = prompt("Guest email:", b.email);

    if (email === null) return;

    const contact = prompt("Contact number:", b.contact);

    if (contact === null) return;

    const room = prompt(
        "Room type (Standard, Deluxe, Suite):",
        b.room
    );

    if (room === null) return;

    const checkIn = prompt("Check-in date:", b.checkIn);

    if (checkIn === null) return;

    const checkOut = prompt("Check-out date:", b.checkOut);

    if (checkOut === null) return;

    const guests = Number(
        prompt("Number of guests:", b.guests)
    );

    const normalizedRoom = room.trim();

    if (
        !name.trim() ||
        !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.trim()) ||
        !contact.trim() ||
        !Object.hasOwn(prices, normalizedRoom) ||
        !/^\d{4}-\d{2}-\d{2}$/.test(checkIn) ||
        !/^\d{4}-\d{2}-\d{2}$/.test(checkOut) ||
        checkIn < getToday() ||
        checkOut <= checkIn ||
        !Number.isInteger(guests) ||
        guests < 1 ||
        guests > 10
    ) {

        alert("Invalid reservation information.");

        return;
    }

    if (
        b.status === "Confirmed" &&
        !isRoomAvailable(
            normalizedRoom,
            checkIn,
            checkOut,
            reference
        )
    ) {

        alert("Room is already booked for those dates.");

        return;
    }

    const nights = Math.round(
        (
            new Date(checkOut + "T00:00:00") -
            new Date(checkIn + "T00:00:00")
        ) / 86400000
    );

    Object.assign(b, {

        name: name.trim(),

        email: email.trim(),

        contact: contact.trim(),

        room: normalizedRoom,

        checkIn,

        checkOut,

        guests,

        nights,

        total: nights * prices[normalizedRoom]

    });

    refreshDashboard();

    alert("Reservation successfully updated!");
}

// =====================================
// CANCEL RESERVATION
// =====================================

function cancelBooking(reference) {

    if (!isAdmin()) return;

    const b = bookings.find(
        booking => booking.reference === reference
    );

    if (!b) return;

    if (b.checkIn <= getToday()) {

        alert("Only future reservations can be cancelled.");

        return;
    }

    if (confirm("Are you sure you want to cancel this reservation?")) {

        b.status = "Cancelled";

        refreshDashboard();

        alert("Reservation successfully cancelled!");
    }
}

// =====================================
// RESTORE CANCELLED RESERVATION
// =====================================

function restoreBooking(reference) {

    if (!isAdmin()) return;

    const b = bookings.find(
        booking => booking.reference === reference
    );

    if (!b) return;

    if (b.checkIn < getToday()) {

        alert("Past reservations cannot be restored.");

        return;
    }

    if (!isRoomAvailable(b.room, b.checkIn, b.checkOut)) {

        alert("Room is already booked for those dates.");

        return;
    }

    b.status = "Confirmed";

    refreshDashboard();

    alert("Reservation successfully restored!");
}

// =====================================
// SEARCH AND FILTER
// =====================================

document.getElementById("search")
.addEventListener("input", displayBookings);

document.getElementById("filter")
.addEventListener("change", displayBookings);

// END OF PART 3


// =====================================
// PART 4: ROOM PRICE MANAGEMENT
// =====================================

// LOAD ROOM PRICES
function loadPrices() {

    document.getElementById("standardPrice").value =
        prices.Standard;

    document.getElementById("deluxePrice").value =
        prices.Deluxe;

    document.getElementById("suitePrice").value =
        prices.Suite;
}

// UPDATE ROOM PRICES
document.getElementById("priceForm")
.addEventListener("submit", function(e) {

    e.preventDefault();

    if (!isAdmin()) return;

    const standard = Number(
        document.getElementById("standardPrice").value
    );

    const deluxe = Number(
        document.getElementById("deluxePrice").value
    );

    const suite = Number(
        document.getElementById("suitePrice").value
    );

    if (
        ![standard, deluxe, suite].every(
            price => Number.isSafeInteger(price) && price > 0
        )
    ) {
        alert("Please enter valid room prices.");
        return;
    }

    prices = {
        Standard: standard,
        Deluxe: deluxe,
        Suite: suite
    };

    savePrices();

    document.getElementById("priceMessage").style.color = "green";

    document.getElementById("priceMessage").textContent =
        "Room prices successfully updated!";

});

// =====================================
// EXPORT RESERVATIONS TO JSON
// =====================================

document.getElementById("exportBtn")
.addEventListener("click", function() {

    if (!isAdmin()) return;

    const data = JSON.stringify(bookings, null, 4);

    const blob = new Blob([data], {
        type: "application/json"
    });

    const url = URL.createObjectURL(blob);

    const link = document.createElement("a");

    link.href = url;

    link.download = "hotel_reservations.json";

    link.click();

    URL.revokeObjectURL(url);

});

// =====================================
// IMPORT RESERVATIONS FROM JSON
// =====================================

document.getElementById("importFile")
.addEventListener("change", function(e) {

    if (!isAdmin()) {
        e.target.value = "";
        return;
    }

    const file = e.target.files[0];

    if (!file) return;

    const reader = new FileReader();

    reader.onload = function(event) {

        try {

            const imported = JSON.parse(event.target.result);

            const valid = Array.isArray(imported) &&
                imported.every(b =>

                    b &&
                    typeof b.reference === "string" &&
                    typeof b.name === "string" &&
                    typeof b.email === "string" &&
                    typeof b.contact === "string" &&

                    Object.hasOwn(prices, b.room) &&

                    typeof b.checkIn === "string" &&
                    /^\d{4}-\d{2}-\d{2}$/.test(b.checkIn) &&

                    typeof b.checkOut === "string" &&
                    /^\d{4}-\d{2}-\d{2}$/.test(b.checkOut) &&
                    b.checkOut > b.checkIn &&

                    Number.isInteger(b.guests) &&
                    b.guests >= 1 &&
                    b.guests <= 10 &&

                    Number.isFinite(b.total) &&

                    ["Confirmed", "Cancelled"].includes(b.status)
                );

            if (!valid) {
                throw new Error("Invalid reservation data.");
            }

            const existing = new Set(
                bookings.map(b => b.reference)
            );

            const newRecords = imported.filter(
                b => !existing.has(b.reference)
            );

            bookings.push(...newRecords);

            refreshDashboard();

            alert(
                newRecords.length +
                " reservation(s) successfully imported!"
            );

        } catch (error) {

            alert("Invalid JSON file. Please check your file.");

        }

        e.target.value = "";

    };

    reader.readAsText(file);

});

// =====================================
// INITIALIZE SYSTEM
// =====================================

// SET MINIMUM CHECK-IN DATE
document.getElementById("checkIn").min = getToday();

// SET MINIMUM CHECK-OUT DATE
document.getElementById("checkOut").min = getToday();

// INITIALIZE ADMIN DASHBOARD
showAdmin();

// END OF RCI GRAND HOTEL SYSTEM
// =====================================
