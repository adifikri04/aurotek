<?php

namespace Tests\Feature;

use Tests\TestCase;

class SubmitRequestCategoryTest extends TestCase
{
    public function test_category_card_appears_above_equipment_details_on_submit_request_page(): void
    {
        $response = $this->get('/submit-request');

        $response->assertStatus(200);
        $response->assertSeeInOrder([
            'Category',
            'Equipment Details',
            'id="equipment_id"',
        ], false);
        $response->assertSee('main.js?v=12', false);
        $response->assertSee('value="Facility"', false);
        $response->assertDontSee('value="Electrical"', false);
    }
}
