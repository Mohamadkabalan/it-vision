<?php

namespace Tests\Feature;

use App\Career;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    /**
     * Pages that render without touching the database.
     * (Home and Works read the galleries table; see GalleryPagesTest.)
     *
     * @dataProvider staticPages
     */
    public function test_static_pages_render(string $uri, string $expected)
    {
        $this->get($uri)
            ->assertOk()
            ->assertSee($expected, false)
            ->assertSee('<html class="no-js" lang="en">', false)
            ->assertDontSee('href="./"', false);
    }

    public function staticPages(): array
    {
        return [
            'about' => ['/about', '<title>It Vision |'],
            'services' => ['/services', '<h1>Services</h1>'],
            'career' => ['/career', '<h1>Career</h1>'],
            'contact' => ['/contact-us', '<h1>Contact</h1>'],
        ];
    }

    /**
     * The unauthenticated maintenance routes and the dead AJAX endpoint are gone.
     *
     * @dataProvider removedRoutes
     */
    public function test_removed_routes_are_not_exposed(string $uri)
    {
        $this->get($uri)->assertNotFound();
    }

    public function removedRoutes(): array
    {
        return [
            ['/clear-cache'], ['/clear-route'], ['/clear-config'], ['/storage-link'], ['/migrate'],
            ['/services/fetch_data'],
        ];
    }

    public function test_service_details_rejects_non_numeric_ids()
    {
        $this->get('/service-details/abc')->assertNotFound();
    }

    public function test_twitter_proxy_script_is_gone()
    {
        $this->assertDirectoryDoesNotExist(public_path('twitter'));
    }

    public function test_careers_form_lists_the_validated_positions()
    {
        $response = $this->get('/career')->assertOk();

        foreach (Career::POSITIONS as $position) {
            $response->assertSee('<option value="'.e($position).'">', false);
        }
    }

    public function test_contact_page_takes_the_maps_key_from_config()
    {
        config(['services.google_maps.key' => null]);
        $this->get('/contact-us')->assertOk()->assertDontSee('maps.googleapis.com', false);

        config(['services.google_maps.key' => 'test-maps-key']);
        $this->get('/contact-us')->assertOk()->assertSee('maps/api/js?key=test-maps-key', false);
    }

    public function test_pages_do_not_contain_hard_coded_secrets()
    {
        foreach (['/about', '/services', '/career', '/contact-us'] as $uri) {
            $this->get($uri)
                ->assertDontSee('AIza', false)
                ->assertDontSee('instagramToken', false);
        }
    }
}
