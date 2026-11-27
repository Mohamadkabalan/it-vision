<?php

namespace Tests\Feature;

use App\Contact;
use Tests\TestCase;

class ContactFormTest extends TestCase
{
    /** @var array|null attributes of the model the controller tried to save */
    private $saved;

    protected function setUp(): void
    {
        parent::setUp();

        // Capture the model instead of writing to a database: returning false
        // from "saving" stops Eloquent before any query runs.
        $this->saved = null;
        Contact::saving(function (Contact $contact) {
            $this->saved = $contact->getAttributes();

            return false;
        });
    }

    protected function tearDown(): void
    {
        Contact::flushEventListeners();
        parent::tearDown();
    }

    private function validData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Jane Visitor',
            'email' => 'jane@example.com',
            'subject' => 'Website quote',
            'message' => 'Hello, I would like a quote.',
        ], $overrides);
    }

    public function test_valid_message_is_saved_with_only_the_expected_fields()
    {
        $this->postJson('/contact/create', $this->validData(['id' => 999, 'is_admin' => 1]))
            ->assertOk()
            ->assertJson(['status' => 200]);

        $this->assertSame([
            'name' => 'Jane Visitor',
            'email' => 'jane@example.com',
            'subject' => 'Website quote',
            'message' => 'Hello, I would like a quote.',
        ], $this->saved);
    }

    /**
     * @dataProvider invalidSubmissions
     */
    public function test_invalid_submissions_are_rejected(array $overrides, string $message)
    {
        $this->postJson('/contact/create', $this->validData($overrides))
            ->assertStatus(422)
            ->assertJson(['status' => 422, 'message' => $message]);

        $this->assertNull($this->saved);
    }

    public function invalidSubmissions(): array
    {
        return [
            'missing name' => [['name' => ''], 'Please fill in all required fields.'],
            'bad email' => [['email' => 'not-an-email'], 'Please enter a valid email address.'],
            'header injection' => [['email' => "jane@example.com\r\nBcc: x@example.com"], 'Please enter a valid email address.'],
            'array instead of string' => [['subject' => ['x']], 'Please fill in all required fields.'],
            'too long' => [['message' => str_repeat('a', 5001)], 'One of the fields is too long.'],
        ];
    }

    public function test_submissions_are_rate_limited_per_ip()
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/contact/create', [])->assertStatus(422);
        }

        $this->postJson('/contact/create', $this->validData())
            ->assertStatus(429)
            ->assertJson(['status' => 429]);

        $this->assertNull($this->saved);
    }

    public function test_form_routes_are_csrf_protected()
    {
        // The CSRF middleware is bypassed while running tests, so check the
        // routes sit in the "web" group and are not excluded from it.
        foreach (['contact.store', 'career.store'] as $name) {
            $route = app('router')->getRoutes()->getByName($name);
            $this->assertContains('web', $route->gatherMiddleware());
        }

        $except = (new \ReflectionClass(\App\Http\Middleware\VerifyCsrfToken::class))
            ->getDefaultProperties()['except'];
        $this->assertSame([], $except);
    }
}
