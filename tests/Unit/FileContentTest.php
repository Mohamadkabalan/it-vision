<?php

namespace Tests\Unit;

use App\Services\FileContent;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FileContentTest extends TestCase
{
    public function test_extension_comes_from_the_detected_type_not_the_client_name()
    {
        Storage::fake(config('voyager.storage.disk', 'public'));

        // A real 1x1 PNG uploaded under a misleading name (built from bytes so GD is not needed).
        $tmp = tempnam(sys_get_temp_dir(), 'png');
        file_put_contents($tmp, base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg=='
        ));

        try {
            $upload = new UploadedFile($tmp, 'resume.php', 'application/x-php', null, true);
            $path = (new FileContent())->store($upload, 'careers');
        } finally {
            @unlink($tmp);
        }

        $this->assertStringEndsWith('.png', $path);
        $this->assertStringStartsWith('careers/', $path);
        Storage::disk(config('voyager.storage.disk', 'public'))->assertExists($path);
    }

    public function test_disallowed_types_are_never_written()
    {
        Storage::fake(config('voyager.storage.disk', 'public'));

        $path = tempnam(sys_get_temp_dir(), 'up');
        file_put_contents($path, "<?php echo 1;");

        try {
            (new FileContent())->store(new UploadedFile($path, 'cv.pdf', 'application/pdf', null, true), 'careers');
            $this->fail('Expected the upload to be refused.');
        } catch (\InvalidArgumentException $e) {
            $this->assertSame([], Storage::disk(config('voyager.storage.disk', 'public'))->allFiles());
        } finally {
            @unlink($path);
        }
    }
}
