<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <link rel="icon" href="https://ionia-finance.com/favicon.ico" type="image/x-icon">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="antialiased bg-gray-100 dark:bg-gray-900">
    <div class="container-center">
        <div class="custom-card-display-90">
            <h2 class="text-center">Create an account on ionia!</h2>

            <!-- Include reusable components -->
            @include('reusable.console')
            @include('reusable.response-handler')
            @include('reusable.general-style')
            @include('reusable.styles')

            <form id="loginForm" method="POST" action="/api/create" onsubmit="handleLogin(event, this)">
            <div class="mb-3">
                    <label for="name" class="form-label">username:</label>
                    <input id="name" name="name" class="form-control" required />
                </div>
                <div class="mb-3">
                    <label for="email" class="form-label">Email:</label>
                    <input id="email" name="email" class="form-control" required />
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label">Password:</label>
                    <input id="password" name="password" type="password" class="form-control" required />
                </div>
                <button type="submit" class="btn btn-primary w-100">Login</button>
            </form>
            <div class="mt-3 text-center">
                <p>Allready have an account?<a href="/login">Login Here</a></p>
            </div>
        </div>
    </div>

    <script>
        async function handleLogin(event, formElement) {
            event.preventDefault();

            const formData = new FormData(formElement);
            const headers = { 'Accept': 'application/json' };

            try {
                // Log the form data to ensure it's being submitted correctly
                console.log('Form data being submitted:', formData);

                const response = await fetch(formElement.action, {
                    method: 'POST',
                    headers: headers,
                    body: formData // Pass form data as the body
                });

                const result = await response.json(); // Only call this once

                if (response.ok && result.status === 'success') {
                    // Save the token in localStorage
                    localStorage.setItem('authToken', result.token.token);

                    // Save the token as a cookie
                    document.cookie = `auth_token=${result.token.token}; path=/; max-age=86400; samesite=lax;`;

                    // Use template literals properly for the username
                    showMessage('success', `Login successful! Logged in as ${formData.get('name')}`);
                    showConsole('info', `Logged in as ${formData.get('name')}`);

                    // Redirect after a short delay
                    setTimeout(() => window.location.href = '/', 1500);
                } else {
                    showConsole('error', `Login failed: ${result.message}`);
                    showMessage('error', result.message);
                }
            } catch (error) {
                showConsole('error', `Error during login: ${error.message}`);
                showMessage('error', 'No response from server.');
            }
        }
    </script>
</body>

</html>