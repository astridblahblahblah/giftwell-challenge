<?php

use App\Models\Campaign;
use App\Models\Organisation;

it('lists active campaigns', function () {
    Campaign::factory()->count(2)->create();
    Campaign::factory()->closed()->create();

    $this->getJson('/api/campaigns')
        ->assertOk()
        ->assertJsonCount(2);
});

it('shows a campaign with its organisation', function () {
    $organisation = Organisation::factory()->create(['name' => 'Northside Tenants Union']);
    $campaign = Campaign::factory()->for($organisation)->create(['slug' => 'mould-is-not-a-lifestyle']);

    $this->getJson('/api/campaigns/mould-is-not-a-lifestyle?include=organisation')
        ->assertOk()
        ->assertJsonPath('id', $campaign->id)
        ->assertJsonPath('organisation.name', 'Northside Tenants Union');
});
