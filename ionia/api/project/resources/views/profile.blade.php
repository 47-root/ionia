<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile</title>
</head>
<body>
@include('reusable.form', ['id' => 'balance-check', 'endpoint' => '/api/balance/test'])
@include('reusable.general-style')
</body>
</html>
