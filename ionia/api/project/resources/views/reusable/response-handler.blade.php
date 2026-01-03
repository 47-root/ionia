<style>
    #message {
        position: fixed;
        top: 20px;
        right: 20px;
        z-index: 9999;
        padding: 15px;
        border-radius: 8px;
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
        transition: opacity 0.5s ease;
        opacity: 0;
    }

    .alert {
        padding: 10px;
        margin: 10px 0;
        border-radius: 5px;
    }

    .alert-success {
        background-color: #28a745;
        color: #fff;
    }

    .alert-error {
        background-color: #dc3545;
        color: #fff;
    }
</style>
<script>
    /**
     * Display a message on the UI
     * @param {string} type - The type of message ('success', 'error', etc.)
     * @param {string} message - The message to display
     */
    function showMessage(type, message) {
        const alertDiv = document.getElementById('message');

        if (!alertDiv) {
            console.error("Element with ID 'message' not found.");
            return;
        }

        const alertClass = type === 'success' ? 'alert-success' : 'alert-error';
        alertDiv.className = `alert ${alertClass}`;
        alertDiv.innerHTML = message;
        alertDiv.style.opacity = '1';
        alertDiv.style.visibility = 'visible';

        // Hide the message after a few seconds
        setTimeout(() => {
            alertDiv.style.opacity = '0';
            alertDiv.style.visibility = 'hidden';
        }, 3000);
    }


    /**
     * Extract a readable message from the server response
     */
    function extractMessage(response) {
        if (typeof response === 'string') {
            return response;
        }

        if (response.message) {
            if (typeof response.message === 'object') {
                return Object.values(response.message).flat().join(', ');
            }
            return response.message;
        }

        return 'An unknown error occurred';
    }

    /**
     * Utility function to handle backend requests
     */
    async function apiRequest(url, method = 'GET', data = null, headers = {}, redirectUrl = null) {
        headers['Accept'] = 'application/json';

        const token = localStorage.getItem('authToken');
        if (token) {
            headers['Authorization'] = `Bearer ${token}`;
        }

        const options = { method, headers };

        // Handle request data
        if (data) {
            if (data instanceof FormData) {
                options.body = data;
            } else {
                headers['Content-Type'] = 'application/json';
                options.body = JSON.stringify(data);
            }
        }

        showConsole('request', `Sending ${method} request to ${url} with data: ${JSON.stringify(data)}`);

        try {
            const response = await fetch(url, options);
            const contentType = response.headers.get('Content-Type');
            let result;

            // Handle JSON or text response
            if (contentType && contentType.includes('application/json')) {
                result = await response.json();
            } else {
                result = await response.text();
            }

            // Check if the response is successful
            if (response.ok) {
                const statusType = result.status === 'success' ? 'success' : 'error';
                const message = result.status ? `${result.status}: ${result.message}` : result.message;
                showMessage(statusType, message);

                if (redirectUrl) {
                    setTimeout(() => window.location.href = redirectUrl, 1500);
                }
                return result;
            } else {
                showMessage('error', result.message || 'Failed to process request');
                return null;
            }
        } catch (error) {
            showMessage('error', 'No response from server');
            console.error('Fetch error:', error);
            return null;
        }
    }

    /**
     * Handle form submissions dynamically
     */

    async function handleFormSubmit(event, formElement, url, method = 'POST', redirectUrl = null) {
        event.preventDefault();
        const formData = new FormData(formElement);

        try {
            const response = await apiRequest(url, method, formData, {}, redirectUrl);
            if (response) {
                // Display message if available
                showMessage(response.status, response.message);

                // Redirect if a URL is provided
                if (redirectUrl && response.status === 'success') {
                    setTimeout(() => window.location.href = redirectUrl, 1000);
                }
            }
        } catch (error) {
            console.error('Error submitting form:', error);
            showMessage('error', 'Failed to submit form');
        }
    }


</script>