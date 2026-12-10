<?php

namespace Tests\Feature;

use App\Support\WritableStorage;
use ErrorException;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Compiled templates when storage/framework/views cannot be written, and a clear message instead of PHP's tempnam()
 * notice. Tests run as root, which can write anywhere, so "cannot be written" is a path under a file.
 */
class WritableStorageTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dir = sys_get_temp_dir().'/uls-writable-test-'.bin2hex(random_bytes(4));
        mkdir($this->dir);
        WritableStorage::$tempDir = $this->dir;
    }

    protected function tearDown(): void
    {
        WritableStorage::$tempDir = null;
        File::deleteDirectory($this->dir);
        parent::tearDown();
    }

    private function blocked(): string
    {
        touch($this->dir.'/a-file');

        return $this->dir.'/a-file/views'; // cannot be made, even by root
    }

    public function test_a_writable_folder_is_kept(): void
    {
        $this->assertSame(storage_path('framework/views'), WritableStorage::viewsPath(storage_path('framework/views')));
    }

    public function test_an_unwritable_folder_falls_back_to_a_private_temp_folder(): void
    {
        $path = WritableStorage::viewsPath($this->blocked());

        $this->assertSame(WritableStorage::fallbackPath(), $path);
        $this->assertStringStartsWith($this->dir.'/uls-academics-views-', $path);
        $this->assertSame(0700, fileperms($path) & 0777);
        $this->assertSame(posix_geteuid(), fileowner($path));

        // Pages compile there.
        config(['view.compiled' => $path]);
        app()->forgetInstance('blade.compiler');
        app()->forgetInstance('view.engine.resolver');
        app()->forgetInstance('view');
        \Illuminate\Support\Facades\View::clearResolvedInstances();
        $this->assertSame('<p>compiled</p>', \Illuminate\Support\Facades\Blade::render('<p>{{ $word }}</p>', ['word' => 'compiled']));
        $this->assertNotEmpty(glob($path.'/*.php'));
    }

    public function test_a_fallback_folder_someone_else_could_have_planted_is_not_used(): void
    {
        $blocked = $this->blocked();

        mkdir(WritableStorage::fallbackPath(), 0777); // open to every user
        chmod(WritableStorage::fallbackPath(), 0777);
        $this->assertSame($blocked, WritableStorage::viewsPath($blocked));

        rmdir(WritableStorage::fallbackPath());
        mkdir($this->dir.'/elsewhere', 0700);
        symlink($this->dir.'/elsewhere', WritableStorage::fallbackPath()); // a link to another folder
        $this->assertSame($blocked, WritableStorage::viewsPath($blocked));
    }

    public function test_the_tempnam_notice_becomes_a_message_that_says_what_to_fix(): void
    {
        config(['app.debug' => true]);
        Route::get('/_test/tempnam', fn () => throw new ErrorException("tempnam(): file created in the system's temporary directory"));

        $this->get('/_test/tempnam')->assertStatus(500)
            ->assertSee('StorageNotWritable')
            ->assertSee('could not write a file in storage or bootstrap/cache')
            ->assertSee('chmod -R ug+rwX storage bootstrap/cache');
    }
}
