<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login | DL-VN Flood Monitoring</title>

    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>

<body>
    <div class="login-container">
        <div class="login-card">
            <div class="login-logo">DL&middot;VN</div>
            <p class="login-subtitle">Sistem Monitoring dan Mitigasi Banjir</p>

            <form id="loginForm" method="POST" action="{{ route('login.process') }}">
                @csrf

                @if ($errors->any())
                    <div
                        id="errorMessage"
                        style="background: #fee2e2; color: #b91c1c; padding: 12px; border-radius: 8px; margin-bottom: 16px; font-size: 14px; text-align: center;">
                        {{ $errors->first() }}
                    </div>
                @endif

                <div class="form-group">
                    <label for="username">Username</label>
                    <input
                        type="text"
                        id="username"
                        name="username"
                        class="form-control"
                        placeholder="Masukkan username"
                        value="{{ old('username') }}"
                        autocomplete="username"
                        required
                        autofocus>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>

                    <div style="position: relative;">
                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="form-control"
                            placeholder="••••••••"
                            autocomplete="current-password"
                            required
                            style="padding-right: 40px;">

                        <i
                            class="fas fa-eye"
                            id="togglePassword"
                            style="position: absolute; right: 12px; top: 50%; transform: translateY(-50%); cursor: pointer; color: var(--text-secondary);">
                        </i>
                    </div>
                </div>

                <button type="submit" class="btn-primary" id="loginBtn">Masuk</button>
            </form>
        </div>
    </div>

    <script>
        const loginForm = document.getElementById("loginForm");
        const loginBtn = document.getElementById("loginBtn");
        const togglePassword = document.getElementById("togglePassword");
        const passwordInput = document.getElementById("password");

        togglePassword.addEventListener("click", function () {
            const isPassword = passwordInput.getAttribute("type") === "password";
            passwordInput.setAttribute("type", isPassword ? "text" : "password");

            this.classList.toggle("fa-eye");
            this.classList.toggle("fa-eye-slash");
        });

        loginForm.addEventListener("submit", function () {
            loginBtn.innerText = "Memverifikasi...";
            loginBtn.disabled = true;
        });
    </script>
</body>

</html>