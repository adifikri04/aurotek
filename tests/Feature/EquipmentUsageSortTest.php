<?php

namespace Tests\Feature;

use Tests\TestCase;

class EquipmentUsageSortTest extends TestCase
{
    public function test_equipment_usage_page_renders_sortable_current_usage_header(): void
    {
        $response = $this->get('/equipment-usage');

        $response->assertStatus(200);
        $response->assertSee('id="sortCurrentUsageHeader"', false);
        $response->assertSee('aria-sort="none"', false);
        $response->assertSee('id="sortCurrentUsageBtn"', false);
        $response->assertSee('onclick="toggleUsageSort()"', false);
        $response->assertSee('id="sortCurrentUsageIcon"', false);
        $response->assertSee('id="usageSearchInput"', false);
        $response->assertSee('id="clearUsageSearchBtn"', false);
        $response->assertSee('onclick="clearUsageSearch()"', false);
        $response->assertSee('Current Usage');
        $response->assertSee('Serial No.');
        $response->assertSee('main.js?v=12', false);
    }
}
