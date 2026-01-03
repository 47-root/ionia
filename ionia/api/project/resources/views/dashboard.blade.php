<!DOCTYPE html>
<html lang="en">

<head>
<link rel="icon" href="https://ionia-finance.com/favicon.ico" type="image/x-icon">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @include('reusable.general-style')
    @include('reusable.navigation')
    @include('reusable.styles')
</head>

<body>
    @include('reusable.console')
    @include('reusable.response-handler')

    <div class="container mt-5">
        <h2 class="custom-heading mt-4 text-left">Ionia Dashboard</h2>
        <!-- Navigation Buttons -->
        <div class="d-flex justify-content-center gap-3 my-4">
            <form method="POST" action="/api/run-bot" onsubmit="handleFormSubmit(event, this)">
                <button type="submit" class="btn custom-btn">Run Bot</button>
            </form>

            <button class="btn custom-btn" onclick="window.location.href='/wallet-manager';">
                Wallets</button>
        </div>
    </div>
    <div class="container-flex">
        <div class="custom-card-display-50">
            @include('reusable.form', ['name' => 'Check your balance', 'id' => 'balance-check', 'endpoint' => '/api/balance/test'])

        </div>


        @include('dependency.blockchain-list', [
    'title' => 'BLockchain List',
    'apiUrl' => '/api/blockchain/list',
    'fields' => ['name', 'node_url'],
    'include_delete' => true,
    'listId' => 'blockchainList'
])
    </div>
    <div class="container-flex">
        <div class="custom-card-display-50">
            @include('reusable.form', ['name' => 'List tokens', 'id' => 'tokens-list', 'endpoint' => '/api/tokens/list'])
        </div>
    </div>



</body>

</html>