
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RCI Grand Hotel - Login</title>
    <link rel="stylesheet" href="{{ asset('hotel.css') }}">
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #101c2c;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
        }

        .login-box {
            background: white;
            padding: 30px;
            width: 320px;
            border-radius: 12px;
            text-align: center;
        }

        .login-box form {
            display: block;
        }

        h2 { color: #b38b45; }

        input, select, button {
            width: 100%;
            padding: 12px;
            margin: 10px 0;
            box-sizing: border-box;
        }

        button {
            background: #b38b45;
            color: white;
            border: none;
            cursor: pointer;
            border-radius: 5px;
        }
    </style>
</head>
<body>

<div class="login-box">
    <h2>RCI GRAND HOTEL</h2>
    <p>Staff Login</p>
    <form method="POST" action="{{ route('login.submit') }}">
        @csrf

        <label for="role">Select Account Type</label>
        <select id="role" name="role" required>
            <option value="admin">Admin</option>
            <option value="receptionist">Receptionist</option>
        </select>

        <input type="text" name="username"
               placeholder="Username" required>

        <input type="password" name="password"
               placeholder="Password" required>

        <button type="submit">LOGIN</button>
    </form>

    @if ($errors->any())
        <p style="color:red;">{{ $errors->first() }}</p>
    @endif
</div>

</body>
</html>
