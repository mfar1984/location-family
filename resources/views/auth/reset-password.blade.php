<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New password - LocaFam</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, #2c3e50, #3498db);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            color: #2c3e50;
        }

        .card {
            width: 100%;
            max-width: 420px;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.25);
            padding: 36px 32px 32px;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 26px;
        }

        .brand img { width: 44px; height: 44px; }
        .brand strong { font-size: 20px; display: block; }
        .brand span { font-size: 13px; color: #7f8c8d; }

        h1 { font-size: 22px; margin-bottom: 6px; }
        .lead { font-size: 14px; color: #7f8c8d; margin-bottom: 24px; line-height: 1.5; }

        .field { margin-bottom: 18px; }

        label {
            display: block;
            font-size: 12px;
            font-weight: 600;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            margin-bottom: 8px;
        }

        .input-wrapper { position: relative; }

        input {
            width: 100%;
            padding: 14px 44px 14px 16px;
            border: 2px solid #e1e8ed;
            border-radius: 6px;
            font-size: 15px;
            background: #fafbfc;
            transition: border-color 0.2s, background 0.2s;
        }

        input:focus { outline: none; border-color: #3498db; background: #fff; }
        input[readonly] { color: #7f8c8d; background: #f1f4f6; }

        .toggle {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            border: none;
            background: none;
            color: #95a5a6;
            cursor: pointer;
            padding: 4px;
        }

        .hint { font-size: 12px; color: #95a5a6; margin-top: 6px; }

        .error-message {
            background: #fee;
            color: #c33;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .btn {
            width: 100%;
            padding: 16px;
            margin-top: 6px;
            border: none;
            border-radius: 6px;
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: #fff;
            font-size: 15px;
            font-weight: 600;
            letter-spacing: 0.5px;
            cursor: pointer;
        }

        .btn:hover { background: linear-gradient(135deg, #2980b9, #21618c); }

        .back { display: block; text-align: center; margin-top: 20px; font-size: 14px; color: #3498db; text-decoration: none; }
        .back:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="card">
        <div class="brand">
            <img src="{{ asset('locafam.svg') }}" alt="">
            <div>
                <strong>LocaFam</strong>
                <span>Family Location Tracker</span>
            </div>
        </div>

        <h1>Choose a new password</h1>
        <p class="lead">Use at least 8 characters. After saving, sign in again on the website and in the app.</p>

        @if ($errors->any())
            <div class="error-message">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('password.update') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div class="field">
                <label for="email">Email address</label>
                <input type="email" id="email" name="email" value="{{ old('email', $email) }}" required
                       autocomplete="username" @if ($email) readonly @endif>
            </div>

            <div class="field">
                <label for="password">New password</label>
                <div class="input-wrapper">
                    <input type="password" id="password" name="password" required minlength="8" maxlength="100"
                           autocomplete="new-password" autofocus>
                    <button type="button" class="toggle" data-for="password" aria-label="Show password">
                        <span class="material-icons">visibility</span>
                    </button>
                </div>
            </div>

            <div class="field">
                <label for="password_confirmation">Confirm new password</label>
                <div class="input-wrapper">
                    <input type="password" id="password_confirmation" name="password_confirmation" required
                           minlength="8" maxlength="100" autocomplete="new-password">
                    <button type="button" class="toggle" data-for="password_confirmation" aria-label="Show password">
                        <span class="material-icons">visibility</span>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn">Save new password</button>
        </form>

        <a class="back" href="{{ route('login') }}">Back to sign in</a>
    </div>

    <script>
        document.querySelectorAll('.toggle').forEach((button) => {
            button.addEventListener('click', () => {
                const input = document.getElementById(button.dataset.for);
                const show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                button.querySelector('.material-icons').textContent = show ? 'visibility_off' : 'visibility';
                button.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
            });
        });
    </script>
</body>
</html>
