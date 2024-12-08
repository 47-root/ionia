<!DOCTYPE html> 
<html lang="en" class="bg-opacity-50 bg-primary placeholder placeholder-glow"> 
    <head> 
        <meta charset="UTF-8"> 
        <meta name="viewport" content="width=device-width, initial-scale=1.0"> 
        <title>Dashboard</title>         
        <!-- Include Bootstrap and general styling -->         
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"> 
        @include('reusable.general-style')
    </head>     
    <body class="bg-opacity-10 bg-primary shadow-none"> 
        <div class="container custom-container"> 
            <h2 class="custom-heading mt-4 text-center text-dark-emphasis">Wallet Manager</h2> 
            @include('reusable.console')
            @include('reusable.response-handler')
            <!-- Wallet Actions Section -->             
            <div class="bg-warning-subtle card custom-card mt-5 p-4"> 
                <div class="mb-4"> 
                    <button class="btn custom-btn" onclick="generateWallet()">Generate Wallets</button>                     
                </div>                 
                <div class="mb-4"> 
                    <button class="btn custom-btn" onclick="importWallet()">Import Wallet</button>                     
                </div>                 
                <div class="mb-4"> 
                    <button class="btn custom-btn" onclick="editWallet()">Edit Wallet Assets</button>                     
                </div>                 
                <div class="mb-4"> 
                    <button class="btn custom-btn" onclick="detectAssets()">Detect Assets</button>                     
                </div>                 
                <div class="mb-4"> 
                    <button class="btn custom-btn" onclick="deleteWallet()">Delete Wallet</button>                     
                </div>                 
            </div>             
            <!-- Message Display Section -->             
            <div id="message" class="d-none"></div>             
        </div>         
        <script>
        // Function to handle wallet actions using your reusable API handler
        async function generateWallet() {
            const numWallets = prompt("Enter the number of wallets to generate:");
            if (numWallets) {
                const data = new FormData();
                data.append('num_wallets', numWallets);
                await handleApiRequest('/api/wallets/generate', 'POST', data);
            }
        }

        async function importWallet() {
            const privateKey = prompt("Enter private key:");
            const walletName = prompt("Enter wallet name (optional):");
            if (privateKey) {
                const data = new FormData();
                data.append('private_key', privateKey);
                data.append('wallet_name', walletName || '');
                await handleApiRequest('/api/wallets/import', 'POST', data);
            }
        }

        async function editWallet() {
            await handleApiRequest('/api/wallets/edit', 'GET');
        }

        async function detectAssets() {
            const walletAddress = prompt("Enter wallet address to detect assets:");
            if (walletAddress) {
                const data = new FormData();
                data.append('address', walletAddress);
                await handleApiRequest('/api/wallets/detect', 'POST', data);
            }
        }

        async function deleteWallet() {
            const walletName = prompt("Enter the wallet name to delete:");
            if (walletName) {
                const data = new FormData();
                data.append('wallet_name', walletName);
                await handleApiRequest('/api/wallets/delete', 'POST', data);
            }
        }
    </script>         
    </body>     
</html>
