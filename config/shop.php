<?php

return [
    // Orders of at least this amount (after discounts) ship free; smaller ones pay the flat rate.
    'free_shipping_over' => (float) env('SHOP_FREE_SHIPPING_OVER', 50),
    'shipping_flat' => (float) env('SHOP_SHIPPING_FLAT', 5),
    'max_per_line' => 20,
    'max_lines' => 30,
];
