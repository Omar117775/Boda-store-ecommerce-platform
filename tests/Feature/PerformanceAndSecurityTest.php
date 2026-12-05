<?php

namespace Tests\Feature;

use App\Models\ProductImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\BuildsStore;
use Tests\TestCase;

class PerformanceAndSecurityTest extends TestCase
{
    use BuildsStore, RefreshDatabase;

    private function queriesFor(string $path): int
    {
        $count = 0;
        DB::listen(function () use (&$count) {
            $count++;
        });

        $this->get($path)->assertOk();

        return $count;
    }

    private function stock(int $products): void
    {
        $category = $this->category(['slug' => 'c'.uniqid()]);

        for ($i = 0; $i < $products; $i++) {
            $product = $this->product(['category_id' => $category->id, 'is_featured' => true, 'is_best_seller' => true]);
            ProductImage::create(['product_id' => $product->id, 'path' => 'x.jpg', 'is_primary' => true]);
        }
    }

    public function test_listing_pages_do_not_issue_more_queries_as_the_catalogue_grows(): void
    {
        $this->stock(2);
        $before = ['/' => $this->queriesFor('/'), '/shop' => $this->queriesFor('/shop')];

        $this->stock(8);

        foreach ($before as $path => $count) {
            // A few extra queries are fine; one per product is not.
            $this->assertLessThanOrEqual($count + 4, $this->queriesFor($path), $path);
        }
    }

    public function test_dates_are_shown_in_the_stores_timezone_and_temporary_uploads_are_private(): void
    {
        $this->assertSame('Africa/Cairo', config('app.timezone'));
        $this->assertSame('local', config('livewire.temporary_file_upload.disk'));
    }

    public function test_form_errors_are_tied_to_their_fields_and_announced(): void
    {
        $this->from('/login')->followingRedirects()->post('/login', [])
            ->assertSee('aria-invalid="true" aria-describedby="auth-login-email-error"', false)
            ->assertSee('id="auth-login-email-error" role="alert"', false);
    }

    public function test_security_headers_are_sent(): void
    {
        $this->get('/')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_state_changing_requests_need_a_csrf_token(): void
    {
        // CSRF checks are skipped under unit tests, so assert the stack carries the guard.
        $web = app('router')->getMiddlewareGroups()['web'];

        $this->assertNotEmpty(array_filter($web, fn ($m) => str_contains((string) $m, 'PreventRequestForgery')
            || str_contains((string) $m, 'ValidateCsrfToken')));
    }

    public function test_cms_content_is_sanitised(): void
    {
        \App\Models\Page::create([
            'slug' => 'unsafe', 'title_en' => 'U', 'title_ar' => 'U', 'is_active' => true,
            'content_en' => '<p>Safe</p><script>alert(1)</script><img src=x onerror=alert(2)>',
            'content_ar' => '<p>Safe</p><script>alert(1)</script>',
        ]);

        $this->get('/unsafe?lang=en')->assertOk()->assertSee('<p>Safe</p>', false)
            ->assertDontSee('alert(1)', false)->assertDontSee('onerror', false);
    }
}
