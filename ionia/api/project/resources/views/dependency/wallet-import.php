<style>
    /* Custom Card Styling */
    .custom-card-wallet-import {
        background-color: #1e1e2d;
        border-radius: 20px;
        padding: 20px;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3);
        color: #f0f0f5;

        width: 40%;
    }

    /* Custom Input Fields */
    .custom-input {
        background-color: #292933;
        border: none;
        color: #f0f0f5;
        padding: 10px;
        border-radius: 5px;
    }

    .custom-input::placeholder {
        color: #b0b0b5;
    }

    .custom-input:focus {
        outline: none;
        box-shadow: 0 0 5px #007bff;
    }

    /* Custom Button Styling */
    .custom-btn-wallet-import {
        background-color: #007bff;
        border: none;
        color: #fff;
        padding: 10px;
        border-radius: 5px;
        cursor: pointer;
        transition: background-color 0.3s ease;
    }

    .custom-btn-wallet-import:hover {
        background-color: #0056b3;
    }
</style>

<body>

    <div class="custom-card-wallet-import p-4">
        <h2 class="text-center mb-4">Import Wallet</h2>

        <!-- Import Wallet Form -->
        <form method="POST" action="/api/wallet/import" id="importForm"
            onsubmit="handleFormSubmit(event, this, '/api/wallet/import', 'POST').then(() => listRefreshCallbacks['walletList']())">
            <div class="mb-3">
                <label for="name" class="form-label">Wallet Name (Optional):</label>
                <input type="text" id="name" name="name" class="form-control" placeholder="Enter wallet name">
            </div>
            <div class="mb-3">
                <label for="private_key" class="form-label">Private Key:</label>
                <input type="text" id="private_key" name="private_key" class="form-control" required>
            </div>
            <button type="submit" class="btn custom-btn">Import Wallet</button>
        </form>
    </div>
</body>
    </html>