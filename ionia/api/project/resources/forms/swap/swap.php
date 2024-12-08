<?php
use App\Models\Blockchain;
return
[
    [
        'name' => 'blockchain',
        'type' => 'select',
        'value' => '',
        'mandatory' => true,
        'display' => true,
        'disabled' => false,
        'errors' => null,
        'values' => Blockchain::all(),
        'validation' => []
    ],
    [
        'name' => 'wallet',
        'type' => 'select',
        'value' => '',
        'values' => [],
        'mandatory' => true,
        'display' => true,
        'disabled' => false,
        'errors' => null,
        'validation' => []
    ],
    [
        'name' => 'token_in',
        'type' => 'select',
        'value' => '',
        'values' => [],
        'mandatory' => true,
        'display' => true,
        'disabled' => false,
        'errors' => null,
        'validation' => []
    ],
    [
        'name' => 'token_out',
        'type' => 'select',
        'value' => '',
        'values' => [],
        'mandatory' => true,
        'display' => true,
        'disabled' => false,
        'errors' => null,
        'validation' => []
    ],
    [
        'name' => 'amount',
        'type' => 'text',
        'value' => '',
        'values' => [],
        'mandatory' => true,
        'display' => true,
        'disabled' => false,
        'errors' => null,
        'validation' => []
    ],
];