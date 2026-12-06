<?php

declare(strict_types=1);

return [
    'title' => 'Inventory',
    'new_item' => '+ New item',
    'edit_item' => 'Edit product',
    'add_qty' => 'Add quantity',
    'price_note' => 'Subscription and private package prices are edited from Subscriptions & activation.',
    'categories' => ['clothing' => 'Clothing', 'equipment' => 'Equipment'],
    'alerts' => [
        'size_sold_out' => 'Size :size sold out - order quantity',
        'size_low' => 'Size :size low quantity',
        'sold_out' => 'Sold out - order quantity',
        'low' => 'Low quantity',
    ],
    'table' => ['item' => 'Item', 'price' => 'Price', 'total' => 'Total', 'alerts' => 'Alerts', 'actions' => 'Actions', 'edit' => 'Edit'],
    'form' => [
        'name_ar' => 'Arabic name',
        'name_en' => 'English name',
        'category' => 'Category',
        'price' => 'Price (EGP)',
        'has_sizes' => 'Has sizes (from kit_sizes)',
        'kit_item' => 'Linked kit item (optional)',
        'no_kit' => 'None',
        'threshold' => 'Low stock threshold',
        'is_active' => 'Active for sale',
        'initial_qty' => 'Initial quantity',
        'size_qty' => 'Size :size quantity',
        'product' => 'Product',
        'size' => 'Size (if sized)',
        'quantity' => 'Quantity to add',
        'save' => 'Save product',
        'back' => 'Back to shift & inventory',
    ],
    'flash' => ['product_created' => 'Product created.', 'product_updated' => 'Product updated.', 'stock_added' => 'Stock quantity added.'],
    'errors' => [
        'insufficient' => 'Insufficient stock for :name.',
        'insufficient_sized' => 'Insufficient stock for :name (size :size).',
        'size_required' => 'Player kit size must be set before delivering :name.',
    ],
];
