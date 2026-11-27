<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Home and Works read the galleries table. The content tables have no
 * migrations in this repository, so the test creates the columns it needs
 * in an in-memory SQLite database.
 */
class GalleryPagesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (! in_array('sqlite', \PDO::getAvailableDrivers(), true)) {
            $this->markTestSkipped('The pdo_sqlite extension is required for database-backed page tests.');
        }

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');

        Schema::create('galleries', function (Blueprint $table) {
            $table->id();
            $table->string('type')->nullable();
            $table->string('image')->nullable();
            $table->string('link')->nullable();
            $table->timestamps();
        });

        DB::table('galleries')->insert([
            'type' => 'web design',
            'image' => 'galleries/July2022/example.png',
            'link' => 'https://example.com',
        ]);
    }

    /**
     * @dataProvider galleryPages
     */
    public function test_gallery_pages_render_items(string $uri)
    {
        $this->get($uri)
            ->assertOk()
            ->assertSee('data-filter=".web-design"', false)
            ->assertSee('storage/galleries/July2022/example.png', false)
            ->assertSee('loading="lazy"', false);
    }

    public function galleryPages(): array
    {
        return [
            'home' => ['/'],
            'works' => ['/works'],
        ];
    }

    public function test_missing_service_returns_404()
    {
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
        });

        $this->get('/service-details/12345')->assertNotFound();
    }
}
