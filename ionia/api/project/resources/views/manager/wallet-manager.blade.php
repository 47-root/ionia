<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @include('reusable.general-style')
    @include('reusable.navigation')
    @include('reusable.styles')
</head>
<body>
    @include('reusable.console')
    @include('reusable.response-handler')

    <div class="container">
        <h2 class="custom-heading mt-4 text-left">Wallet Manager</h2>

        <!-- Wallet Actions Section -->
        <div class="card custom-card mt-5 p-4 text-black-50">
        <div id="walletList"></div>
        <button class="btn custom-btn" onclick="apiRequest('/api/wallet/create', 'POST').then(() => listRefreshCallbacks['walletList']())">Generate Wallet</button>

        </div>
    </div>
    <div class="container-flex">
    @include('reusable.display-list', [
    'title' => 'Wallets List',
    'apiUrl' => '/api/wallet/list',
    'fields' => ['name', 'address'],
    'include_delete' => true,
    'listId' => 'walletList'])
    @include('dependency.wallet-import')
    </div>
</body>
</html>
