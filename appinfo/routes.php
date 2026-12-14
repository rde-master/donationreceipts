<?php

declare(strict_types=1);

return [
    'routes' => [
        ['name' => 'page#index', 'url' => '/', 'verb' => 'GET'],

        ['name' => 'stats#index', 'url' => '/api/stats', 'verb' => 'GET'],

        ['name' => 'settings#get', 'url' => '/api/settings', 'verb' => 'GET'],
        ['name' => 'settings#update', 'url' => '/api/settings', 'verb' => 'PUT'],
        ['name' => 'settings#setFolder', 'url' => '/api/settings/folders/{variant}', 'verb' => 'PUT', 'requirements' => ['variant' => '(unsigned|signed|logos)']],
        ['name' => 'image#show', 'url' => '/api/images/{kind}', 'verb' => 'GET', 'requirements' => ['kind' => '(signature|stamp)']],
        ['name' => 'image#upload', 'url' => '/api/images/{kind}', 'verb' => 'POST', 'requirements' => ['kind' => '(signature|stamp)']],
        ['name' => 'image#destroy', 'url' => '/api/images/{kind}', 'verb' => 'DELETE', 'requirements' => ['kind' => '(signature|stamp)']],

        ['name' => 'donor#index', 'url' => '/api/donors', 'verb' => 'GET'],
        ['name' => 'donor#create', 'url' => '/api/donors', 'verb' => 'POST'],
        ['name' => 'donor#show', 'url' => '/api/donors/{id}', 'verb' => 'GET', 'requirements' => ['id' => '\d+']],
        ['name' => 'donor#update', 'url' => '/api/donors/{id}', 'verb' => 'PUT', 'requirements' => ['id' => '\d+']],
        ['name' => 'donor#destroy', 'url' => '/api/donors/{id}', 'verb' => 'DELETE', 'requirements' => ['id' => '\d+']],

        ['name' => 'receipt#index', 'url' => '/api/receipts', 'verb' => 'GET'],
        ['name' => 'receipt#create', 'url' => '/api/donors/{donorId}/receipts', 'verb' => 'POST', 'requirements' => ['donorId' => '\d+']],
        ['name' => 'receipt#show', 'url' => '/api/receipts/{id}', 'verb' => 'GET', 'requirements' => ['id' => '\d+']],
        ['name' => 'receipt#update', 'url' => '/api/receipts/{id}', 'verb' => 'PUT', 'requirements' => ['id' => '\d+']],
        ['name' => 'receipt#file', 'url' => '/api/receipts/{id}/file/{variant}', 'verb' => 'GET', 'requirements' => ['id' => '\d+', 'variant' => '(unsigned|signed)']],

        ['name' => 'mail#preview', 'url' => '/api/receipts/{id}/mail', 'verb' => 'GET', 'requirements' => ['id' => '\d+']],
        ['name' => 'mail#send', 'url' => '/api/receipts/{id}/mail', 'verb' => 'POST', 'requirements' => ['id' => '\d+']],
        ['name' => 'mail#render', 'url' => '/api/receipts/{id}/mail/preview', 'verb' => 'POST', 'requirements' => ['id' => '\d+']],
        ['name' => 'mailImage#upload', 'url' => '/api/mail-images', 'verb' => 'POST'],
        ['name' => 'mailImage#show', 'url' => '/api/mail-images/{id}', 'verb' => 'GET', 'requirements' => ['id' => '[a-f0-9]{32}']],
        ['name' => 'mail#test', 'url' => '/api/mail/test', 'verb' => 'POST'],

        ['name' => 'sponsor#index', 'url' => '/api/sponsors', 'verb' => 'GET'],
        ['name' => 'sponsor#create', 'url' => '/api/sponsors', 'verb' => 'POST'],
        ['name' => 'sponsor#import', 'url' => '/api/sponsors/import', 'verb' => 'POST'],
        ['name' => 'sponsor#importCsv', 'url' => '/api/sponsors/import-csv', 'verb' => 'POST'],
        ['name' => 'sponsor#overview', 'url' => '/api/sponsors/overview', 'verb' => 'GET'],
        ['name' => 'sponsor#show', 'url' => '/api/sponsors/{id}', 'verb' => 'GET', 'requirements' => ['id' => '\d+']],
        ['name' => 'sponsor#update', 'url' => '/api/sponsors/{id}', 'verb' => 'PUT', 'requirements' => ['id' => '\d+']],
        ['name' => 'sponsor#destroy', 'url' => '/api/sponsors/{id}', 'verb' => 'DELETE', 'requirements' => ['id' => '\d+']],

        ['name' => 'letterTemplate#index', 'url' => '/api/letter-templates', 'verb' => 'GET'],
        ['name' => 'letterTemplate#create', 'url' => '/api/letter-templates', 'verb' => 'POST'],
        ['name' => 'letterTemplate#update', 'url' => '/api/letter-templates/{id}', 'verb' => 'PUT', 'requirements' => ['id' => '\d+']],
        ['name' => 'letterTemplate#destroy', 'url' => '/api/letter-templates/{id}', 'verb' => 'DELETE', 'requirements' => ['id' => '\d+']],

        ['name' => 'campaign#index', 'url' => '/api/campaigns', 'verb' => 'GET'],
        ['name' => 'campaign#create', 'url' => '/api/campaigns', 'verb' => 'POST'],
        ['name' => 'campaign#show', 'url' => '/api/campaigns/{id}', 'verb' => 'GET', 'requirements' => ['id' => '\d+']],
        ['name' => 'campaign#update', 'url' => '/api/campaigns/{id}', 'verb' => 'PUT', 'requirements' => ['id' => '\d+']],
        ['name' => 'campaign#destroy', 'url' => '/api/campaigns/{id}', 'verb' => 'DELETE', 'requirements' => ['id' => '\d+']],
        ['name' => 'campaign#preview', 'url' => '/api/campaigns/{id}/preview', 'verb' => 'POST', 'requirements' => ['id' => '\d+']],
        ['name' => 'campaign#send', 'url' => '/api/campaigns/{id}/send', 'verb' => 'POST', 'requirements' => ['id' => '\d+']],
        ['name' => 'campaign#previewReminder', 'url' => '/api/campaigns/{id}/reminder-preview', 'verb' => 'POST', 'requirements' => ['id' => '\d+']],
        ['name' => 'campaign#remind', 'url' => '/api/campaigns/{id}/remind', 'verb' => 'POST', 'requirements' => ['id' => '\d+']],
        ['name' => 'campaign#outcome', 'url' => '/api/campaigns/{id}/sponsors/{sponsorId}/outcome', 'verb' => 'PUT', 'requirements' => ['id' => '\d+', 'sponsorId' => '\d+']],
        ['name' => 'campaign#respond', 'url' => '/api/campaigns/{id}/sponsors/{sponsorId}/response', 'verb' => 'PUT', 'requirements' => ['id' => '\d+', 'sponsorId' => '\d+']],

        ['name' => 'inquiry#open', 'url' => '/api/inquiries/open', 'verb' => 'GET'],
        ['name' => 'inquiry#responses', 'url' => '/api/inquiries/responses', 'verb' => 'GET'],
        ['name' => 'inquiry#receive', 'url' => '/api/inquiries/{id}/receive', 'verb' => 'POST', 'requirements' => ['id' => '\d+']],
        ['name' => 'inquiry#logo', 'url' => '/api/inquiries/{id}/logo', 'verb' => 'GET', 'requirements' => ['id' => '\d+']],

        ['name' => 'reply#index', 'url' => '/api/replies', 'verb' => 'GET'],
        ['name' => 'reply#count', 'url' => '/api/replies/count', 'verb' => 'GET'],
        ['name' => 'reply#fetch', 'url' => '/api/replies/fetch', 'verb' => 'POST'],
        ['name' => 'reply#test', 'url' => '/api/replies/test', 'verb' => 'POST'],
        ['name' => 'reply#update', 'url' => '/api/replies/{id}', 'verb' => 'PUT', 'requirements' => ['id' => '\d+']],

        // MCP endpoint for AI assistants (Streamable HTTP, POST only)
        ['name' => 'mcp#handle', 'url' => '/mcp', 'verb' => 'POST'],
        ['name' => 'mcp#notAllowed', 'url' => '/mcp', 'verb' => 'GET', 'postfix' => 'get'],
        ['name' => 'mcp#notAllowed', 'url' => '/mcp', 'verb' => 'DELETE', 'postfix' => 'delete'],

        ['name' => 'adminSettings#setMcp', 'url' => '/api/admin/mcp', 'verb' => 'PUT'],
        ['name' => 'adminSettings#setGroup', 'url' => '/api/admin/group', 'verb' => 'PUT'],

        // public response form for sponsors (no login)
        ['name' => 'response#show', 'url' => '/r/{token}', 'verb' => 'GET', 'requirements' => ['token' => '[A-Za-z0-9]{32}']],
        ['name' => 'response#submit', 'url' => '/r/{token}', 'verb' => 'POST', 'requirements' => ['token' => '[A-Za-z0-9]{32}']],
    ],
];
