<?php

namespace Tests\Api;

use BookStack\Entities\Models\Page;
use Carbon\Carbon;
use Tests\TestCase;

class PagesReviewTest extends TestCase
{
    use TestsApi;

    protected string $baseEndpoint = '/api/pages';

    public function test_review_due_endpoint_returns_due_pages_ordered_by_date()
    {
        $this->actingAsApiEditor();
        // Create pages with various review dates
        $past = Page::factory()->create(['review_at' => Carbon::yesterday()->toDateString()]);
        $today = Page::factory()->create(['review_at' => Carbon::today()->toDateString()]);
        $future = Page::factory()->create(['review_at' => Carbon::tomorrow()->toDateString()]);
        $noDate = Page::factory()->create(['review_at' => null]);

        $resp = $this->getJson($this->baseEndpoint . '/review-due');
        $resp->assertOk();
        // Should only contain past and today, ordered oldest first
        $data = $resp->json('data');
        $this->assertCount(2, $data);
        $this->assertEquals($past->id, $data[0]['id']);
        $this->assertEquals($today->id, $data[1]['id']);
        // Ensure review_at field present
        $this->assertArrayHasKey('review_at', $data[0]);
        $this->assertArrayHasKey('review_at', $data[1]);
    }

    public function test_search_filter_review_due_returns_correct_pages()
    {
        $this->actingAsApiEditor();
        $past = Page::factory()->create(['review_at' => Carbon::yesterday()->toDateString()]);
        $today = Page::factory()->create(['review_at' => Carbon::today()->toDateString()]);
        $future = Page::factory()->create(['review_at' => Carbon::tomorrow()->toDateString()]);

        // Use search endpoint with filter {review_due}
        $resp = $this->getJson('/api/search?filters[review_due]=true');
        $resp->assertOk();
        $ids = array_column($resp->json('data'), 'id');
        $this->assertContains($past->id, $ids);
        $this->assertContains($today->id, $ids);
        $this->assertNotContains($future->id, $ids);
    }

    public function test_search_filter_review_before_returns_pages_before_given_date()
    {
        $this->actingAsApiEditor();
        $date = Carbon::create(2023, 1, 15);
        $before = Page::factory()->create(['review_at' => $date->subDays(5)->toDateString()]);
        $after = Page::factory()->create(['review_at' => $date->addDays(5)->toDateString()]);

        $resp = $this->getJson('/api/search?filters[review_before]=' . $date->toDateString());
        $resp->assertOk();
        $ids = array_column($resp->json('data'), 'id');
        $this->assertContains($before->id, $ids);
        $this->assertNotContains($after->id, $ids);
    }
}
?>