<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ionia Home</title>

    <!-- Tailwind CSS CDN for Styling -->
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="antialiased bg-gray-100 dark:bg-gray-900">
    <div class="flex items-center justify-center min-h-screen">
        <div class="max-w-3xl w-full bg-white dark:bg-gray-800 shadow-lg rounded-lg p-10">
            <!-- Header -->
            <div class="text-center">
                <h1 class="text-4xl font-bold text-gray-800 dark:text-white mb-4">Welcome to Ionia</h1>
                <p class="text-gray-600 dark:text-gray-400">A Laravel project for exploring blockchain functionalities.</p>
            </div>

            <!-- Links Section -->
            <div class="grid gap-6 mt-8 lg:grid-cols-3">
                <a href="/docs" class="block p-6 bg-blue-100 dark:bg-blue-800 rounded-lg shadow hover:shadow-md transition">
                    <h2 class="text-xl font-semibold text-gray-800 dark:text-white">Documentation</h2>
                    <p class="text-gray-600 dark:text-gray-300 mt-2">Learn more about the project.</p>
                </a>

                <a href="/blockchain/test" class="block p-6 bg-green-100 dark:bg-green-800 rounded-lg shadow hover:shadow-md transition">
                    <h2 class="text-xl font-semibold text-gray-800 dark:text-white">Blockchain Test</h2>
                    <p class="text-gray-600 dark:text-gray-300 mt-2">Run your blockchain tests here.</p>
                </a>

                <a href="/api" class="block p-6 bg-yellow-100 dark:bg-yellow-800 rounded-lg shadow hover:shadow-md transition">
                    <h2 class="text-xl font-semibold text-gray-800 dark:text-white">API Endpoints</h2>
                    <p class="text-gray-600 dark:text-gray-300 mt-2">Explore the available APIs.</p>
                </a>
            </div>

            <!-- Footer -->
            <div class="mt-12 text-center">
                <p class="text-gray-500 dark:text-gray-400">Powered by Laravel v{{ Illuminate\Foundation\Application::VERSION }} (PHP v{{ PHP_VERSION }})</p>
            </div>
        </div>
    </div>
</body>
</html>
