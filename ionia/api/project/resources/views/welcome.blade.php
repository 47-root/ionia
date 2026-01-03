
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="https://ionia-finance.com/favicon.ico" type="image/x-icon">
    <title>Welcome to Ionia</title>

    <!-- Tailwind CSS CDN for styling -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Alpine.js for animations -->
    <script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>

    <!-- Custom Styles -->
    <style>
        body {
            background: linear-gradient(120deg, #1e3a8a, #1e40af, #1d4ed8);
        }
        .fade-in {
            opacity: 0;
            transform: translateY(20px);
            animation: fadeIn 1s forwards ease-out;
        }
        @keyframes fadeIn {
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        .btn:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 15px rgba(30, 58, 138, 0.3);
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center text-white font-sans antialiased">

    <div class="max-w-3xl text-center" x-data="{ show: false }" x-init="show = true" x-transition>
        <!-- Page Title -->
        <h1 class="text-5xl font-bold fade-in">Welcome to Ionia</h1>
        <p class="mt-4 text-lg text-blue-200 fade-in" style="animation-delay: 0.5s;">
            Your blockchain journey starts here.
        </p>

        <!-- Button to Dashboard -->
        <div class="mt-10 fade-in" style="animation-delay: 0.8s;">
            <a href="{{ url('/dashboard') }}"
               class="btn inline-block bg-blue-600 hover:bg-blue-700 text-white font-semibold py-3 px-6 rounded-lg transition duration-300 ease-in-out transform hover:scale-105">
                Enter Dashboard
            </a>
        </div>
    </div>
</body>
</html>
