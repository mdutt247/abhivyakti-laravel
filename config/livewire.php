<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Payload guards
    |--------------------------------------------------------------------------
    |
    | Filament's rich editor stores ProseMirror documents as nested JSON. Lists,
    | blockquotes, and custom blocks can legitimately exceed Livewire's default
    | dot-path depth of 10. Keep every guard enabled while allowing those editor
    | documents to round-trip through Livewire.
    |
    */
    'payload' => [
        'max_size' => 1024 * 1024,
        'max_nesting_depth' => (int) env('LIVEWIRE_MAX_NESTING_DEPTH', 20),
        'max_calls' => 50,
        'max_components' => 200,
    ],
];
