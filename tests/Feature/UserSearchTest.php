<?php

use function Pest\Laravel\{getJson, seed};

it('returns users by keyword via optimized query', function () {
    seed(\Database\Seeders\DemoDataSeeder::class);

    $resp = getJson('/tenants/1/users/search?keyword=math');
    $resp->assertOk();
    $resp->assertJsonStructure([
        'data',
        'current_page',
        'last_page',
        'total',
    ]);
    $data = $resp->json('data');
    expect($data)->toBeArray()->and(count($data))->toBeGreaterThan(0);
});
