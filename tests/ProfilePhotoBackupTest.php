<?php

use App\Libraries\ProfilePhotoBackup;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../app/Libraries/ProfilePhotoBackup.php';

class ProfilePhotoBackupTest extends TestCase
{
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADUlEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC';

    /**
     * @var list<string>
     */
    private array $temporaryDirectories = [];

    protected function tearDown(): void
    {
        foreach ($this->temporaryDirectories as $directory) {
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
                RecursiveIteratorIterator::CHILD_FIRST,
            );
            foreach ($iterator as $entry) {
                if ($entry->isDir()) {
                    rmdir($entry->getPathname());
                } else {
                    unlink($entry->getPathname());
                }
            }
            rmdir($directory);
        }

        parent::tearDown();
    }

    public function testCapturesValidatesAndRestoresPhotoFiles(): void
    {
        $source = $this->createTemporaryDirectory();
        $destination = $this->createTemporaryDirectory();
        $fileName = str_repeat('a', 32) . '.png';
        $contents = base64_decode(self::PNG, true);
        self::assertIsString($contents);
        self::assertNotFalse(file_put_contents($source . DIRECTORY_SEPARATOR . $fileName, $contents));

        $backup = new ProfilePhotoBackup();
        $captured = $backup->capture($source);
        $validated = $backup->validate($captured);

        self::assertSame($fileName, $captured[0]['file_name']);
        self::assertSame([$fileName], $backup->restore($validated, $destination));
        self::assertSame($contents, file_get_contents($destination . DIRECTORY_SEPARATOR . $fileName));
        self::assertSame([], $backup->restore($validated, $destination));
    }

    public function testRejectsInvalidPhotoName(): void
    {
        $backup = new ProfilePhotoBackup();
        $contents = base64_encode(base64_decode(self::PNG, true));

        $this->expectException(RuntimeException::class);
        $backup->validate([['file_name' => '../photo.png', 'contents' => $contents]]);
    }

    public function testRejectsInvalidPhotoContents(): void
    {
        $backup = new ProfilePhotoBackup();
        $this->expectException(RuntimeException::class);
        $backup->validate([['file_name' => str_repeat('b', 32) . '.png', 'contents' => base64_encode('not an image')]]);
    }

    public function testRejectsBackupsMissingAReferencedPhoto(): void
    {
        $backup = new ProfilePhotoBackup();

        $this->expectException(RuntimeException::class);
        $backup->assertReferencesAvailable(
            [['profile_photo' => str_repeat('c', 32) . '.png']],
            [],
        );
    }

    public function testDetectsExistingValidPhotoFiles(): void
    {
        $directory = $this->createTemporaryDirectory();
        $fileName = str_repeat('e', 32) . '.png';
        $contents = base64_decode(self::PNG, true);
        self::assertIsString($contents);
        file_put_contents($directory . DIRECTORY_SEPARATOR . $fileName, $contents);

        $backup = new ProfilePhotoBackup();

        self::assertTrue($backup->isAvailable($fileName, $directory));
        self::assertFalse($backup->isAvailable(str_repeat('f', 32) . '.png', $directory));
    }

    public function testDoesNotOverwriteConflictingPhotoFile(): void
    {
        $destination = $this->createTemporaryDirectory();
        $fileName = str_repeat('d', 32) . '.png';
        $contents = base64_decode(self::PNG, true);
        self::assertIsString($contents);
        file_put_contents($destination . DIRECTORY_SEPARATOR . $fileName, 'existing content');

        $backup = new ProfilePhotoBackup();
        $validated = $backup->validate([[
            'file_name' => $fileName,
            'contents' => base64_encode($contents),
        ]]);

        try {
            $backup->restore($validated, $destination);
            self::fail('Expected a conflicting file to be rejected.');
        } catch (RuntimeException) {
            self::assertSame('existing content', file_get_contents($destination . DIRECTORY_SEPARATOR . $fileName));
        }
    }

    private function createTemporaryDirectory(): string
    {
        $directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'mira-profile-photo-' . bin2hex(random_bytes(8));
        mkdir($directory, 0700, true);
        $this->temporaryDirectories[] = $directory;

        return $directory;
    }
}
