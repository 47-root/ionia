<?php
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Auth\AuthenticationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Custom token check before redirecting guests
        $middleware->redirectGuestsTo(function (Request $request) {
            // Check for the token in the Authorization header
            $token = $request->bearerToken();

            // If not found, check the 'auth_token' cookie
            if (!$token) {
                $cookie = $request->headers->get('cookie');
                if ($cookie) {
                    $cookieParts = explode(';', $cookie);

                    // Initialize a variable for the auth_token
                    $authToken = null;

                    // Loop through each cookie part to find the 'auth_token'
                    foreach ($cookieParts as $cookiePart) {
                        // Split each part into key-value pairs
                        list($key, $value) = explode('=', $cookiePart, 2);

                        // Trim spaces and check if the key is 'auth_token'
                        if (trim($key) == 'auth_token') {
                            $token = trim($value);
                            break; // Stop once we find the auth_token
                        }
                    }
                }
            }

            // If token is missing, redirect to the login page
            if (!$token) {
                return '/login';
            }

            // If token is present, validate it
            if (!App\Helpers\JWT::validate($token)) {
                return '/login';
            }

            return null; // Allow access if the token is valid
        });

        // Append any additional middleware you need
        $middleware->append(SetLocale::class);
    })
    ->withExceptions(function (Exceptions $exceptions) {

        // 401 Unauthorized - Handle missing or invalid token
        $exceptions->render(function (AuthenticationException $e, Request $request) {
            \Log::error('Authentication error', [
                'message' => $e->getMessage(),
                'request_headers' => $request->headers->all(),
                'token' => $request->bearerToken(),
                'cookie_token' => $request->cookie('auth_token')
            ]);

            return redirect('/login')->send();
        });

        // 403 Forbidden - Access denied
        $exceptions->render(function (AccessDeniedHttpException $e, Request $request) {
            return response()->json([
                'status' => 'error',
                'code' => 'unauthorized',
                'message' => __('auth.unauthorized'),
                'error' => $e->getMessage()
            ], 403);
        });

        // 404 Not Found
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            return response()->json([
                'status' => 'error',
                'code' => 'not_found',
                'message' => $e->getMessage(),
            ], 404);
        });

        // Optional 500 Internal Server Error handling
        /*
        $exceptions->render(function (\Exception $e, Request $request) {
            return response()->json([
                'status' => 'error',
                'code' => 'internal_server_error',
                'message' => $e->getMessage(),
            ], 500);
        });
        */
    })->create();