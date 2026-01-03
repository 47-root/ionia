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
];