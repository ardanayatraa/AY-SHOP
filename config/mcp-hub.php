<?php

return [
    'app_key' => env('MCP_HUB_APP_KEY'),
    'environment' => env('MCP_HUB_ENVIRONMENT'),
    'enabled' => env('MCP_HUB_ENABLED'),
    'url' => env('MCP_HUB_URL'),
    'client_key' => env('MCP_HUB_CLIENT_KEY', env('MCP_HUB_TOKEN')),
    'source_url' => env('MCP_HUB_BASE_URL', env('MCP_HUB_SOURCE_URL', env('APP_URL'))),
    'app_token' => env('MCP_HUB_APP_TOKEN', env('MCP_HUB_SOURCE_KEY')),
    'delegation_secret' => env('MCP_HUB_DELEGATION_SECRET'),
    'require_https' => env('MCP_HUB_REQUIRE_HTTPS', env('APP_ENV') === 'production'),
    'timeout' => (int) env('MCP_HUB_TIMEOUT', 12),
    'chat_timeout' => (int) env('MCP_HUB_CHAT_TIMEOUT', 120),
    'protocol_version' => '2026-07-28',
    // throttle: "requests,minutes" for all Hub calls together (they share the Hub's address).
    'routes' => ['enabled' => true, 'prefix' => 'api/ai/v1', 'throttle' => env('MCP_HUB_SOURCE_THROTTLE', '120,1')],
    'commands' => ['enabled' => false, 'ttl' => 300],
    'exports' => ['enabled' => false, 'ttl' => 600, 'connection' => null, 'queue' => 'default'],
    'maintenance' => ['scheduled_prune' => true],
    // The Hub's embedded chat (seller center and shop). Empty widget id turns it off.
    'embed' => [
        'script' => env('MCP_HUB_EMBED_SCRIPT', 'https://mcp1.texcel.biz.id/api/embed/v1/embed.js'),
        // The Login embed, for buyers and sellers: the Hub gives sellers its admin settings (they may change
        // stock and visibility after confirming).
        'widget' => env('MCP_HUB_EMBED_WIDGET', 'w_psZZecxYXD8niuFX7hjR'),
        'additional_widget' => env('MCP_HUB_EMBED_ADDITIONAL_WIDGET', 'w_d4OASaxCJnMJYrhU7i4d'),
        // The shop speaks Indonesian, so the chat does too.
        'lang' => env('MCP_HUB_EMBED_LANG', 'id'),
    ],
    'web' => ['enabled' => true, 'prefix' => 'mcp-hub', 'guard' => null,
        'manage_gate' => 'mcp-hub.manage', 'chat_gate' => 'mcp-hub.chat', 'export_gate' => 'mcp-hub.export'],
    'actor_resolver' => \App\Mcp\ActorResolver::class,
    'resource_grants' => null,
    'record_references' => 'opaque',
    // Application-owned definitions only.
    'models' => [
        'products' => [
            'model' => \App\Models\Product::class,
            'policy' => \App\Mcp\Policies\ProductPolicy::class,
            'enabled' => true,
            'read' => true,
            'lookup' => 'slug',
            'fields' => [
                'name' => 'string',
                'slug' => 'string',
                'price' => 'number',
                'discount_price' => 'number',
                'stock' => 'number',
                'material' => 'string',
                'is_featured' => 'boolean',
                'is_active' => 'boolean',
                'sold_count' => 'number',
            ],
        ],
        'categories' => [
            'model' => \App\Models\Category::class,
            'policy' => \App\Mcp\Policies\CategoryPolicy::class,
            'enabled' => true,
            'read' => true,
            'lookup' => 'slug',
            'fields' => [
                'name' => 'string',
                'slug' => 'string',
                'description' => 'string',
            ],
        ],
        'sellers' => [
            'model' => \App\Models\Seller::class,
            'policy' => \App\Mcp\Policies\SellerPolicy::class,
            'enabled' => true,
            'read' => true,
            'lookup' => 'slug',
            'fields' => [
                'store_name' => 'string',
                'slug' => 'string',
                'city' => 'string',
                'rating' => 'number',
                'is_verified' => 'boolean',
                'is_active' => 'boolean',
            ],
        ],
        'orders' => [
            'model' => \App\Models\Order::class,
            'policy' => \App\Mcp\Policies\OrderPolicy::class,
            'enabled' => true,
            'read' => true,
            'lookup' => 'order_number',
            'fields' => [
                'order_number' => 'string',
                'customer_name' => 'string',
                'city' => 'string',
                'payment_method' => 'string',
                'subtotal' => 'number',
                'shipping_cost' => 'number',
                'total' => 'number',
                'status' => 'string',
            ],
            'filters' => [
                'status' => ['pending', 'processing', 'shipped', 'completed', 'cancelled'],
                'payment_method' => ['transfer', 'cod', 'ewallet'],
            ],
        ],
        'order_items' => [
            'model' => \App\Models\OrderItem::class,
            'policy' => \App\Mcp\Policies\OrderItemPolicy::class,
            'enabled' => true,
            'read' => true,
            'lookup' => 'product_name',
            'fields' => [
                'product_name' => 'string',
                'size' => 'string',
                'color' => 'string',
                'quantity' => 'number',
                'price' => 'number',
                'subtotal' => 'number',
                'status' => 'string',
            ],
            'filters' => [
                'status' => ['pending', 'processing', 'shipped', 'completed', 'cancelled'],
            ],
        ],
    ],
];
