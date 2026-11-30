<?php

namespace App\Libraries;

use RuntimeException;
use Throwable;

class ProfilePhotoBackup
{
    private const MAX_FILE_BYTES = 2 * 1024 * 1024;
    private const MAX_TOTAL_BYTES = 50 * 1024 * 1024;
    private const MAX_FILES = 10000;

    /**
     * @return list<array{file_name: string, contents: string}>
     */
    public function capture(?string $directory = null): array
    {
        $directory ??= WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'profile-photos';
        if (! is_dir($directory)) {
            return [];
        }
        if (is_link($directory)) {
            throw new RuntimeException('Direktori foto profil tidak boleh berupa symbolic link.');
        }

        $entries = scandir($directory);
        if ($entries === false) {
            throw new RuntimeException('Direktori foto profil tidak dapat dibaca.');
        }

        $photos = [];
        $totalBytes = 0;
        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            if (count($photos) >= self::MAX_FILES) {
                throw new RuntimeException('Jumlah file foto profil melebihi batas backup.');
            }

            $path = $directory . DIRECTORY_SEPARATOR . $entry;
            if (is_link($path) || ! is_file($path)) {
                throw new RuntimeException('Direktori foto profil berisi entri yang tidak valid.');
            }
            $contents = file_get_contents($path);
            if ($contents === false) {
                throw new RuntimeException('File foto profil tidak dapat dibaca: ' . $entry);
            }

            $this->assertValidPhoto($entry, $contents);
            $totalBytes += strlen($contents);
            if ($totalBytes > self::MAX_TOTAL_BYTES) {
                throw new RuntimeException('Total ukuran foto profil melebihi batas backup.');
            }

            $photos[] = [
                'file_name' => $entry,
                'contents' => base64_encode($contents),
            ];
        }

        return $photos;
    }

    /**
     * @return list<array{file_name: string, contents: string}>
     */
    public function validate(mixed $photos): array
    {
        if (! is_array($photos) || ! array_is_list($photos) || count($photos) > self::MAX_FILES) {
            throw new RuntimeException('Daftar foto profil pada backup tidak valid.');
        }

        $validated = [];
        $seen = [];
        $totalBytes = 0;
        foreach ($photos as $photo) {
            if (! is_array($photo)
                || count($photo) !== 2
                || ! is_string($photo['file_name'] ?? null)
                || ! is_string($photo['contents'] ?? null)) {
                throw new RuntimeException('Data foto profil pada backup tidak valid.');
            }

            $fileName = $photo['file_name'];
            if (isset($seen[$fileName])) {
                throw new RuntimeException('Backup memuat nama file foto profil duplikat.');
            }
            $seen[$fileName] = true;

            $contents = base64_decode($photo['contents'], true);
            if ($contents === false || base64_encode($contents) !== $photo['contents']) {
                throw new RuntimeException('Isi foto profil pada backup tidak valid.');
            }
            $this->assertValidPhoto($fileName, $contents);
            $totalBytes += strlen($contents);
            if ($totalBytes > self::MAX_TOTAL_BYTES) {
                throw new RuntimeException('Total ukuran foto profil pada backup melebihi batas.');
            }

            $validated[] = [
                'file_name' => $fileName,
                'contents' => $contents,
            ];
        }

        return $validated;
    }

    /**
     * @param list<array<string, mixed>> $users
     * @param list<array{file_name: string, contents?: string}> $photos
     */
    public function assertReferencesAvailable(array $users, array $photos): void
    {
        $available = [];
        foreach ($photos as $photo) {
            $available[$photo['file_name']] = true;
        }

        foreach ($users as $user) {
            $fileName = $user['profile_photo'] ?? null;
            if ($fileName === null || $fileName === '') {
                continue;
            }
            if (! is_string($fileName) || ! isset($available[$fileName])) {
                throw new RuntimeException('Foto profil yang dirujuk data pengguna tidak ada di backup.');
            }
        }
    }

    public function isAvailable(?string $fileName, ?string $directory = null): bool
    {
        if ($fileName === null
            || preg_match('/\A[a-f0-9]{32}\.(?:jpg|png|webp)\z/', $fileName) !== 1) {
            return false;
        }

        $directory ??= WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'profile-photos';
        if (is_link($directory)) {
            throw new RuntimeException('Direktori foto profil lokal tidak boleh berupa symbolic link.');
        }
        if (! is_dir($directory)) {
            return false;
        }
        $path = $directory . DIRECTORY_SEPARATOR . $fileName;
        if (is_link($path)) {
            throw new RuntimeException('File foto profil lokal tidak boleh berupa symbolic link.');
        }
        if (! is_file($path)) {
            return false;
        }

        $contents = file_get_contents($path);
        if ($contents === false) {
            throw new RuntimeException('File foto profil lokal tidak dapat dibaca.');
        }
        $this->assertValidPhoto($fileName, $contents);

        return true;
    }

    /**
     * @param list<array{file_name: string, contents: string}> $photos
     * @return list<string> Names of files created by this restore operation.
     */
    public function restore(array $photos, ?string $directory = null): array
    {
        if ($photos === []) {
            return [];
        }

        $directory ??= WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'profile-photos';
        if (! is_dir($directory) && ! mkdir($directory, 0750, true) && ! is_dir($directory)) {
            throw new RuntimeException('Direktori foto profil tidak dapat dibuat saat pemulihan.');
        }
        if (is_link($directory) || ! is_dir($directory)) {
            throw new RuntimeException('Direktori foto profil untuk pemulihan tidak valid.');
        }

        $created = [];
        try {
            foreach ($photos as $photo) {
                $fileName = $photo['file_name'];
                $contents = $photo['contents'];
                $this->assertValidPhoto($fileName, $contents);
                $path = $directory . DIRECTORY_SEPARATOR . $fileName;

                if (is_link($path)) {
                    throw new RuntimeException('File foto profil tujuan tidak valid.');
                }
                if (file_exists($path)) {
                    if (! is_file($path)) {
                        throw new RuntimeException('Tujuan pemulihan foto profil bukan file biasa.');
                    }
                    $existing = file_get_contents($path);
                    if ($existing === false || ! hash_equals(hash('sha256', $contents), hash('sha256', $existing))) {
                        throw new RuntimeException('Nama file foto profil sudah digunakan oleh isi yang berbeda.');
                    }
                    continue;
                }

                $handle = fopen($path, 'xb');
                if ($handle === false) {
                    throw new RuntimeException('File foto profil tidak dapat dibuat saat pemulihan.');
                }
                try {
                    $length = strlen($contents);
                    $written = 0;
                    while ($written < $length) {
                        $count = fwrite($handle, substr($contents, $written));
                        if ($count === false || $count === 0) {
                            throw new RuntimeException('File foto profil tidak dapat ditulis sepenuhnya.');
                        }
                        $written += $count;
                    }
                    if (! fflush($handle)) {
                        throw new RuntimeException('File foto profil tidak dapat disimpan sepenuhnya.');
                    }
                } catch (Throwable $exception) {
                    fclose($handle);
                    unlink($path);
                    throw $exception;
                }
                if (! fclose($handle)) {
                    unlink($path);
                    throw new RuntimeException('File foto profil tidak dapat ditutup dengan benar.');
                }
                if (! chmod($path, 0640)) {
                    unlink($path);
                    throw new RuntimeException('Izin file foto profil tidak dapat diatur.');
                }

                $created[] = $fileName;
            }
        } catch (Throwable $exception) {
            $this->removeCreated($created, $directory);
            throw $exception;
        }

        return $created;
    }

    /**
     * @param list<string> $fileNames
     */
    public function removeCreated(array $fileNames, ?string $directory = null): void
    {
        $directory ??= WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'profile-photos';
        foreach ($fileNames as $fileName) {
            if (preg_match('/\A[a-f0-9]{32}\.(?:jpg|png|webp)\z/', $fileName) !== 1) {
                throw new RuntimeException('Nama file foto profil untuk rollback tidak valid.');
            }
            $path = $directory . DIRECTORY_SEPARATOR . $fileName;
            if (is_file($path) && ! unlink($path)) {
                log_message('error', 'Gagal membersihkan foto profil hasil pemulihan yang dibatalkan: {file}', [
                    'file' => $fileName,
                ]);
            }
        }
    }

    private function assertValidPhoto(string $fileName, string $contents): void
    {
        if (preg_match('/\A[a-f0-9]{32}\.(jpg|png|webp)\z/', $fileName, $matches) !== 1
            || $contents === ''
            || strlen($contents) > self::MAX_FILE_BYTES) {
            throw new RuntimeException('Nama atau ukuran file foto profil tidak valid.');
        }

        $mimeTypes = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
        $extension = $matches[1];
        $mimeType = (new \finfo(FILEINFO_MIME_TYPE))->buffer($contents);
        $imageInfo = getimagesizefromstring($contents);
        if (! is_string($mimeType)
            || $mimeType !== $mimeTypes[$extension]
            || $imageInfo === false
            || ($imageInfo['mime'] ?? null) !== $mimeType) {
            throw new RuntimeException('Isi file foto profil pada backup bukan gambar yang valid.');
        }

        $width = $imageInfo[0];
        $height = $imageInfo[1];
        if ($width < 1 || $height < 1 || $width > 6000 || $height > 6000 || $width * $height > 20000000) {
            throw new RuntimeException('Dimensi foto profil pada backup tidak valid.');
        }
    }
}
