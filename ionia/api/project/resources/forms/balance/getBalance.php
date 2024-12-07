<?php
use App\Models\Blockchain;
return
[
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
        'name' => 'blockchain',
        'type' => 'multiselect',
        'value' => '',
        'mandatory' => true,
        'display' => true,
        'disabled' => false,
        'errors' => null,
        'values' => Blockchain::all(),
        'validation' => []
    ],
];

