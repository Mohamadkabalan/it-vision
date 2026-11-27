<?php

namespace Tests\Feature;

use App\Career;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CareerFormTest extends TestCase
{
    /** @var array|null attributes of the model the controller tried to save */
    private $saved;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake($this->disk());

        // Capture the model instead of writing to a database.
        $this->saved = null;
        Career::saving(function (Career $career) {
            $this->saved = $career->getAttributes();

            return false;
        });
    }

    protected function tearDown(): void
    {
        Career::flushEventListeners();
        parent::tearDown();
    }

    private function disk(): string
    {
        return config('voyager.storage.disk', 'public');
    }

    private function validData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Sam Applicant',
            'email' => 'sam@example.com',
            'phone' => '+961 76 053 730',
            'position' => 'Web Developer',
            'message' => 'Please find my resume attached.',
            'resume' => UploadedFile::fake()->create('my-cv.pdf', 120, 'application/pdf'),
        ], $overrides);
    }

    private function submit(array $data)
    {
        return $this->post('/career/create', $data, ['Accept' => 'application/json']);
    }

    public function test_valid_application_stores_the_resume_under_careers()
    {
        $this->submit($this->validData())
            ->assertOk()
            ->assertJson(['status' => 200]);

        $this->assertSame('Web Developer', $this->saved['position']);
        $this->assertMatchesRegularExpression('#^careers/[A-Za-z]+\d{4}/[A-Za-z0-9]{20}\.pdf$#', $this->saved['resume']);
        Storage::disk($this->disk())->assertExists($this->saved['resume']);
    }

    public function test_php_file_disguised_as_pdf_is_rejected()
    {
        $path = tempnam(sys_get_temp_dir(), 'cv');
        file_put_contents($path, "<?php echo 'pwned';");

        try {
            $upload = new UploadedFile($path, 'cv.pdf', 'application/pdf', null, true);

            $this->submit($this->validData(['resume' => $upload]))
                ->assertStatus(422)
                ->assertJson(['message' => 'The resume must be a PDF, Word document or image (JPG, PNG).']);
        } finally {
            @unlink($path);
        }

        $this->assertNull($this->saved);
        $this->assertSame([], Storage::disk($this->disk())->allFiles());
    }

    /**
     * @dataProvider invalidSubmissions
     */
    public function test_invalid_submissions_are_rejected(string $field, $value, string $message)
    {
        if ($value instanceof \Closure) {
            $value = $value();
        }

        $this->submit($this->validData([$field => $value]))
            ->assertStatus(422)
            ->assertJson(['status' => 422, 'message' => $message]);

        $this->assertNull($this->saved);
    }

    public function invalidSubmissions(): array
    {
        $typeMessage = 'The resume must be a PDF, Word document or image (JPG, PNG).';

        return [
            'missing resume' => ['resume', null, 'Please attach your resume.'],
            'executable upload' => ['resume', function () {
                return UploadedFile::fake()->create('cv.php', 1, 'application/x-php');
            }, $typeMessage],
            'html upload' => ['resume', function () {
                return UploadedFile::fake()->create('cv.html', 1, 'text/html');
            }, $typeMessage],
            'oversized resume' => ['resume', function () {
                return UploadedFile::fake()->create('cv.pdf', 6000, 'application/pdf');
            }, 'The resume must be 5 MB or smaller.'],
            'unknown position' => ['position', 'CEO', 'Please select a position from the list.'],
            'bad phone' => ['phone', '<script>', 'Please enter a valid phone number.'],
        ];
    }
}
