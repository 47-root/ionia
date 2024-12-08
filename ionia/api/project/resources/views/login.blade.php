<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <link rel="icon" href="https://ionia-finance.com/favicon.ico" type="image/x-icon">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="antialiased bg-gray-100 dark:bg-gray-900">
    <div class="container mt-5">
        <div class="card p-4">
            <h2 class="text-center">Select User to Login por favor</h2>

            <!-- Include reusable components -->
            @include('reusable.console')
            @include('reusable.response-handler')

            <form id="loginForm" method="POST" action="/api/login" onsubmit="handleLogin(event, this, '/')">
                <div class="mb-3">
                    <label for="user" class="form-label">Select User:</label>
                    <select id="user" name="name" class="form-control" required></select>
                </div>
                <button type="submit" class="btn btn-primary w-100">Login</button>
            </form>
        </div>
    </div>

    <script>
        /**
         * Fetch users from the backend to populate the dropdown
         */
        async function fetchUsers() {
            try {
                const response = await fetch('/api/users');
                const result = await response.json();

                if (response.ok && result.status === 'success') {
                    const userSelect = document.getElementById('user');
                    userSelect.innerHTML = '';
                    result.users.forEach(user => {
                        const option = document.createElement('option');
                        option.value = user.name;
                        option.textContent = user.name;
                        userSelect.appendChild(option);
                    });
                    showConsole('info', 'Fetched users successfully.');
                } else {
                    showConsole('error', 'Failed to fetch users.');
                    showMessage('error', result.message);
                }
            } catch (error) {
                showConsole('error', `Error fetching users: ${error.message}`);
                showMessage('error', 'Could not load users.');
            }
        }

        fetchUsers();

        /**
         * Handle form submission for login
         */
        async function handleLogin(event, formElement, redirectUrl) {
        event.preventDefault();

        const formData = new FormData(formElement);
        const headers = { 'Accept': 'application/json' };

        try {
            const response = await fetch(formElement.action, {
                method: 'POST',
                headers: headers,
                body: formData
            });

            const result = await response.json();

            if (response.ok && result.status === 'success') {
                // Save the token in localStorage
                localStorage.setItem('authToken', result.token);

                // Save the token as a cookie
                document.cookie = `auth_token=${result.token}; path=/; max-age=86400; samesite=lax;`;

                showMessage('success', 'Login successful!');
                showConsole('info', `Logged in as ${formData.get('name')}`);

                // Redirect after a short delay
                setTimeout(() => window.location.href = redirectUrl, 1500);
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
