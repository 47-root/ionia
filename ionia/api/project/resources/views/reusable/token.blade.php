<script>
    // Check if the token exists in localStorage
    const token = localStorage.getItem('authToken');

    // If no token is found, redirect to the login page
    if (!token) {
        window.location.href = '/login';
    }

    // Override the fetch function to include the token in every request
    (function() {
        const originalFetch = window.fetch;

        window.fetch = async function(url, options = {}) {
            options.headers = options.headers || {};

            // Add the Authorization header if a token exists
            if (token) {
                options.headers['Authorization'] = `Bearer ${token}`;
            }

            try {
                const response = await originalFetch(url, options);

                // Check if the response status is 401 or 403 and redirect
                if (response.status === 401 || response.status === 403) {
                    localStorage.removeItem('authToken');
                    window.location.href = '/login';
                    return response;
                }

                // Check if the response is JSON
                const contentType = response.headers.get('content-type');
                if (contentType && contentType.includes('application/json')) {
                    const data = await response.json();

                    // Check for the specific unauthenticated error code
                    if (data.code === 'unauthenticated') {
                        localStorage.removeItem('authToken');
                        window.location.href = '/login';
                        return response;
                    }
                }

                return response;
            } catch (error) {
                console.error('Fetch error:', error);
                window.location.href = '/login';
                return Promise.reject(error);
            }
        };
    })();
</script>
