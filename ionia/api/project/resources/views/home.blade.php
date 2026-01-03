
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="https://ionia-finance.com/favicon.ico" type="image/x-icon">
    @include('reusable.general-style')
    @include('reusable.navigation')
    @include('reusable.styles')
</head>
<body>
    @include('reusable.console')
    @include('reusable.response-handler')

    <div class="container mt-5">
        <h2 class="custom-heading mt-4 text-left">Ionia Home</h2>
    </div>


    <div class="container-flex">
    <div class="custom-card-display-50">
    @include('reusable.form', ['name' => 'Swaps','id' => 'swaps-eth', 'endpoint' => '/api/swap/eth'])

    </div>
    </div>



</body>
</html>
