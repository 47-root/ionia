<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <link rel="icon" href="https://ionia-finance.com/favicon.ico" type="image/x-icon">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>

    <style>
        /* Reset some basic elements */
        html, body {
            margin: 0;
            padding: 0;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen, Cantarell,
                         "Open Sans", "Helvetica Neue", sans-serif;
            color: #333;
            background: #f5f7fb;
        }

        /* Container to center content */
        .container-center {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }

        /* Card styling */
        .login-card {
            background: #ffffff;
            width: 360px;
            padding: 3rem;
            border-radius: 10px;
            box-shadow: 0 8px 20px rgba(0,0,0,0.08);
        }

        .login-card h2 {
            text-align: center;
            margin-bottom: 1.5rem;
            font-weight: 600;
        }

        /* Form element styling */
        .form-group {
            margin-bottom: 1rem;
        }

        .form-group label {
            display: block;
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
            color: #555;
        }

        .form-group input {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ccc;
            border-radius: 4px;
            font-size: 0.95rem;
            transition: border-color 0.2s ease-in-out;
        }

        .form-group input:focus {
            border-color: #4A90E2;
            outline: none;
        }

        /* Button styling */
        .btn-primary {
            display: inline-block;
            width: 100%;
            padding: 0.75rem;
            background-color: #4A90E2;
            color: #fff;
            font-size: 1rem;
            font-weight: 500;
            text-align: center;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            transition: background-color 0.2s ease-in-out;
        }

        .btn-primary:hover {
            background-color: #357ABD;
        }

        /* Text and link styling */
        .additional-info {
            margin-top: 1rem;
            text-align: center;
            font-size: 0.9rem;
        }

        .additional-info a {
            color: #4A90E2;
            text-decoration: none;
            font-weight: 500;
        }

        .additional-info a:hover {
            text-decoration: underline;
        }

        /* Message styles */
        .message-container {
            margin-top: 1rem;
            display: none;
        }

        .message-container.success {
            color: #2E7D32; /* Green */
        }

        .message-container.error {
            color: #C62828; /* Red */
        }

        /* Console container for debug info */
        .console-container {
            margin-top: 1rem;
            font-size: 0.85rem;
            color: #666;
            display: none;
        }

        .console-container pre {
            white-space: pre-wrap;
            word-wrap: break-word;
        }
    </style>
</head>

<body class="antialiased bg-gray-100 dark:bg-gray-900">
    <div class="container-center">
        <div class="login-card">
            <h2>Enter your email and password</h2>

            <!-- Response Handler: Will show success/error messages -->
            <div id="message" class="message-container"></div>
            <!-- Console output for debugging -->
            <div id="console" class="console-container"><pre></pre></div>

            <form id="loginForm" method="POST" action="/api/login" onsubmit="handleLogin(event, this)">
                <div class="form-group">
                    <label for="email">Email:</label>
                    <input id="email" name="email" required />
                </div>
                <div class="form-group">
                    <label for="password">Password:</label>
                    <input id="password" name="password" type="password" required />
                </div>
                <button type="submit" class="btn-primary">Login</button>
            </form>

            <div class="additional-info">
                <p>Don't have an account? <a href="/register">Register Here</a></p>
            </div>
        </div>
    </div>

    <script>
        function showMessage(type, message) {
            const messageContainer = document.getElementById('message');
            messageContainer.className = `message-container ${type}`;
            messageContainer.textContent = message;
            messageContainer.style.display = 'block';
        }

        function showConsole(type, message) {
            const consoleContainer = document.getElementById('console');
            consoleContainer.style.display = 'block';
            const pre = consoleContainer.querySelector('pre');
            pre.textContent += `[${type.toUpperCase()}]: ${message}\n`;
        }

        async function handleLogin(event, formElement) {
            event.preventDefault();

            const formData = new FormData(formElement);
            const headers = { 'Accept': 'application/json' };

            try {
                console.log('Form data being submitted:', [...formData.entries()]);

                const response = await fetch(formElement.action, {
                    method: 'POST',
                    headers: headers,
                    body: formData
                });

                const result = await response.json();

                if (response.ok && result.status === 'success') {
                    localStorage.setItem('authToken', result.token.token);
                    document.cookie = `auth_token=${result.token.token}; path=/; max-age=86400; samesite=lax;`;
                    showMessage('success', `Login successful!`);
                    showConsole('info', `Logged in successfully.`);
                    setTimeout(() => window.location.href = '/', 500);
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
