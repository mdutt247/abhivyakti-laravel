<?php

test('livewire accepts deeply nested rich editor payloads while retaining payload guards', function () {
    expect(config('livewire.payload.max_nesting_depth'))->toBe(20)
        ->and(config('livewire.payload.max_size'))->toBe(1024 * 1024)
        ->and(config('livewire.payload.max_calls'))->toBe(50)
        ->and(config('livewire.payload.max_components'))->toBe(200);
});
