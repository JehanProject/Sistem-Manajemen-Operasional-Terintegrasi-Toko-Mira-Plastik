<?php

namespace App\Controllers;

use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use RuntimeException;
use Throwable;

class UserCenter extends BaseController
{
    public function profile(): string
    {
        helper('form');
        $user = db_connect()->table('pengguna AS u')
            ->select('u.user_id, u.username, u.full_name, u.profile_photo, r.role_name')
            ->join('peran AS r', 'r.role_id = u.role_id')
            ->where('u.user_id', (int) session()->get('user_id'))
            ->get()
            ->getRowArray();
        if ($user === null) {
            throw new RuntimeException('Akun aktif tidak ditemukan.');
        }

        return view('user_center/profile', [
            'user' => $user,
            'error' => session()->getFlashdata('error'),
            'success' => session()->getFlashdata('success'),
        ]);
    }

    public function saveProfile(): RedirectResponse
    {
        $userId = (int) session()->get('user_id');
        $name = trim($this->postString('full_name'));
        $username = trim($this->postString('username'));
        $currentPassword = $this->postString('current_password');
        $newPassword = $this->postString('new_password');
        $confirmPassword = $this->postString('confirm_password');
        if (mb_strlen($name) < 2 || mb_strlen($name) > 150
            || preg_match('/^[A-Za-z0-9._-]{3,100}$/', $username) !== 1
            || ($newPassword !== '' && (strlen($newPassword) < 6 || strlen($newPassword) > 255))) {
            return redirect()->back()->withInput()->with('error', 'Periksa nama, username, atau kata sandi baru (minimal 6 karakter).');
        }
        if ($newPassword !== '' && $newPassword !== $confirmPassword) {
            return redirect()->back()->withInput()->with('error', 'Konfirmasi kata sandi baru tidak sama.');
        }
        if ($newPassword !== '' && $currentPassword === '') {
            return redirect()->back()->withInput()->with('error', 'Kata sandi saat ini wajib diisi untuk mengganti kata sandi.');
        }

        $db = db_connect();
        $user = $db->table('pengguna')
            ->select('username, full_name, password_hash')
            ->where('user_id', $userId)
            ->get()
            ->getRowArray();
        if ($user === null) {
            throw new RuntimeException('Akun aktif tidak ditemukan.');
        }
        if ($db->table('pengguna')->where('username', $username)->where('user_id !=', $userId)->countAllResults() > 0) {
            return redirect()->back()->withInput()->with('error', 'Username sudah digunakan.');
        }
        if ($newPassword !== '' && ! password_verify($currentPassword, $user['password_hash'])) {
            return redirect()->back()->withInput()->with('error', 'Kata sandi saat ini tidak sesuai.');
        }

        $before = ['username' => $user['username'], 'full_name' => $user['full_name']];
        $after = ['username' => $username, 'full_name' => $name];
        $update = ['username' => $username, 'full_name' => $name];
        if ($newPassword !== '') {
            $update['password_hash'] = password_hash($newPassword, PASSWORD_DEFAULT);
        }

        $db->transBegin();
        try {
            if (! $db->table('pengguna')->where('user_id', $userId)->update($update)) {
                throw new RuntimeException('Gagal memperbarui profil.');
            }
            if (! $db->table('log_aktivitas')->insert([
                'user_id' => $userId,
                'action' => 'UPDATE_PROFILE',
                'entity_type' => 'PENGGUNA',
                'entity_id' => (string) $userId,
                'before_data' => json_encode($before, JSON_THROW_ON_ERROR),
                'after_data' => json_encode($after, JSON_THROW_ON_ERROR),
            ])) {
                throw new RuntimeException('Gagal mencatat perubahan profil.');
            }
            if ($db->transStatus() === false) {
                throw new RuntimeException('Transaksi pembaruan profil gagal.');
            }
            $db->transCommit();
        } catch (Throwable $exception) {
            $db->transRollback();
            throw $exception;
        }

        session()->set('full_name', $name);

        return redirect()->to('/profil')->with('success', 'Profil berhasil diperbarui.');
    }

    public function uploadProfilePhoto(): RedirectResponse
    {
        $userId = (int) session()->get('user_id');
        $file = $this->request->getFile('profile_photo');
        if ($file === null || ! $file->isValid() || $file->hasMoved()) {
            return redirect()->to('/profil')->with('error', 'Pilih foto profil JPG, PNG, atau WEBP yang valid.');
        }
        if ($file->getSize() > 2 * 1024 * 1024) {
            return redirect()->to('/profil')->with('error', 'Ukuran foto profil maksimal 2 MB.');
        }

        $temporaryPath = $file->getTempName();
        $mimeType = (new \finfo(FILEINFO_MIME_TYPE))->file($temporaryPath);
        $extensions = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];
        if (! is_string($mimeType) || ! isset($extensions[$mimeType])) {
            return redirect()->to('/profil')->with('error', 'Format foto profil harus JPG, PNG, atau WEBP.');
        }

        $imageInfo = getimagesize($temporaryPath);
        if ($imageInfo === false || ($imageInfo['mime'] ?? null) !== $mimeType) {
            return redirect()->to('/profil')->with('error', 'File yang dipilih bukan gambar yang valid.');
        }
        $width = (int) $imageInfo[0];
        $height = (int) $imageInfo[1];
        if ($width < 1 || $height < 1 || $width > 6000 || $height > 6000 || $width * $height > 20000000) {
            return redirect()->to('/profil')->with('error', 'Dimensi foto profil terlalu besar.');
        }

        $db = db_connect();
        $user = $db->table('pengguna')
            ->select('profile_photo')
            ->where('user_id', $userId)
            ->get()
            ->getRowArray();
        if ($user === null) {
            throw new RuntimeException('Akun aktif tidak ditemukan.');
        }

        $fileName = bin2hex(random_bytes(16)) . '.' . $extensions[$mimeType];
        $uploadDirectory = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'profile-photos';
        if (! is_dir($uploadDirectory) && ! mkdir($uploadDirectory, 0750, true) && ! is_dir($uploadDirectory)) {
            throw new RuntimeException('Folder penyimpanan foto profil tidak dapat dibuat.');
        }
        $file->move($uploadDirectory, $fileName, false);

        $db->transBegin();
        try {
            if (! $db->table('pengguna')->where('user_id', $userId)->update(['profile_photo' => $fileName])) {
                throw new RuntimeException('Gagal memperbarui foto profil.');
            }
            if (! $db->table('log_aktivitas')->insert([
                'user_id' => $userId,
                'action' => 'UPDATE_PROFILE_PHOTO',
                'entity_type' => 'PENGGUNA',
                'entity_id' => (string) $userId,
                'before_data' => json_encode(['profile_photo_set' => $user['profile_photo'] !== null], JSON_THROW_ON_ERROR),
                'after_data' => json_encode(['profile_photo_set' => true], JSON_THROW_ON_ERROR),
            ])) {
                throw new RuntimeException('Gagal mencatat perubahan foto profil.');
            }
            if ($db->transStatus() === false) {
                throw new RuntimeException('Transaksi perubahan foto profil gagal.');
            }
            $db->transCommit();
        } catch (Throwable $exception) {
            $db->transRollback();
            if (! $this->deleteStoredProfilePhoto($fileName)) {
                log_message('error', 'Gagal membersihkan foto profil sementara setelah transaksi gagal.');
            }
            throw $exception;
        }

        $success = 'Foto profil berhasil diperbarui.';
        if (! $this->deleteStoredProfilePhoto(is_string($user['profile_photo']) ? $user['profile_photo'] : null)) {
            return redirect()->to('/profil')->with('success', $success)->with('error', 'Foto lama tidak dapat dibersihkan otomatis. Foto baru sudah tersimpan.');
        }

        return redirect()->to('/profil')->with('success', $success);
    }

    public function removeProfilePhoto(): RedirectResponse
    {
        $userId = (int) session()->get('user_id');
        $db = db_connect();
        $user = $db->table('pengguna')
            ->select('profile_photo')
            ->where('user_id', $userId)
            ->get()
            ->getRowArray();
        if ($user === null) {
            throw new RuntimeException('Akun aktif tidak ditemukan.');
        }
        if (! is_string($user['profile_photo']) || $user['profile_photo'] === '') {
            return redirect()->to('/profil')->with('success', 'Belum ada foto profil untuk dihapus.');
        }

        $db->transBegin();
        try {
            if (! $db->table('pengguna')->where('user_id', $userId)->update(['profile_photo' => null])) {
                throw new RuntimeException('Gagal menghapus foto profil.');
            }
            if (! $db->table('log_aktivitas')->insert([
                'user_id' => $userId,
                'action' => 'REMOVE_PROFILE_PHOTO',
                'entity_type' => 'PENGGUNA',
                'entity_id' => (string) $userId,
                'before_data' => json_encode(['profile_photo_set' => true], JSON_THROW_ON_ERROR),
                'after_data' => json_encode(['profile_photo_set' => false], JSON_THROW_ON_ERROR),
            ])) {
                throw new RuntimeException('Gagal mencatat penghapusan foto profil.');
            }
            if ($db->transStatus() === false) {
                throw new RuntimeException('Transaksi penghapusan foto profil gagal.');
            }
            $db->transCommit();
        } catch (Throwable $exception) {
            $db->transRollback();
            throw $exception;
        }

        if (! $this->deleteStoredProfilePhoto($user['profile_photo'])) {
            return redirect()->to('/profil')->with('success', 'Foto profil sudah dihapus dari akun.')->with('error', 'File foto lama tidak dapat dibersihkan otomatis.');
        }

        return redirect()->to('/profil')->with('success', 'Foto profil berhasil dihapus.');
    }

    public function profilePhoto(string $id, string $fileName): ResponseInterface
    {
        $userId = ctype_digit($id) ? (int) $id : 0;
        $currentUserId = (int) session()->get('user_id');
        if ($userId < 1 || ($userId !== $currentUserId && session()->get('role_code') !== 'OWNER')) {
            return $this->response->setStatusCode(404);
        }

        $user = db_connect()->table('pengguna')
            ->select('profile_photo')
            ->where('user_id', $userId)
            ->get()
            ->getRowArray();
        if ($user === null || ! is_string($user['profile_photo']) || $user['profile_photo'] !== $fileName) {
            return $this->response->setStatusCode(404);
        }

        $filePath = $this->profilePhotoPath($fileName);
        $mimeTypes = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
        $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        if ($filePath === null || ! isset($mimeTypes[$extension]) || ! is_file($filePath)) {
            return $this->response->setStatusCode(404);
        }

        $contents = file_get_contents($filePath);
        if ($contents === false) {
            throw new RuntimeException('Foto profil tidak dapat dibaca.');
        }

        return $this->response
            ->setContentType($mimeTypes[$extension])
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Cache-Control', 'private, max-age=86400')
            ->setBody($contents);
    }

    public function notifications(): string
    {
        helper('form');
        $userId = (int) session()->get('user_id');
        $db = db_connect();

        return view('user_center/notifications', [
            'notifications' => $db->table('notifikasi_pengguna')
                ->where('user_id', $userId)
                ->orderBy('created_at', 'DESC')
                ->orderBy('notification_id', 'DESC')
                ->limit(100)
                ->get()
                ->getResultArray(),
            'unreadCount' => $db->table('notifikasi_pengguna')
                ->where('user_id', $userId)
                ->where('is_read', false)
                ->countAllResults(),
            'success' => session()->getFlashdata('success'),
            'error' => session()->getFlashdata('error'),
        ]);
    }

    public function notificationUpdates(): ResponseInterface
    {
        $lastNotificationId = $this->request->getGet('after');
        if (! is_string($lastNotificationId) || ! ctype_digit($lastNotificationId)) {
            return $this->response->setStatusCode(400)->setJSON([
                'error' => 'ID notifikasi terakhir tidak valid.',
            ]);
        }

        $db = db_connect();
        $userId = (int) session()->get('user_id');
        $notifications = $db->query(
            'SELECT notification_id, title, message, target_url, created_at, is_read
             FROM notifikasi_pengguna
             WHERE user_id = ? AND notification_id > ?
             ORDER BY notification_id ASC
             LIMIT 20',
            [$userId, $lastNotificationId],
        )->getResultArray();
        $unreadCount = $db->table('notifikasi_pengguna')
            ->where('user_id', $userId)
            ->where('is_read', false)
            ->countAllResults();
        $lastFetchedNotification = $notifications === []
            ? (int) $lastNotificationId
            : (int) $notifications[count($notifications) - 1]['notification_id'];

        return $this->response->setJSON([
            'latest_id' => $lastFetchedNotification,
            'unread_count' => $unreadCount,
            'notifications' => array_map(static fn (array $notification): array => [
                'notification_id' => (int) $notification['notification_id'],
                'title' => (string) $notification['title'],
                'message' => (string) $notification['message'],
                'target_url' => $notification['target_url'] === null
                    ? null
                    : (string) $notification['target_url'],
                'mark_read_url' => site_url('notifikasi/' . $notification['notification_id'] . '/baca'),
                'is_read' => (bool) $notification['is_read'],
                'created_at' => date('c', strtotime((string) $notification['created_at'])),
            ], $notifications),
        ]);
    }

    public function markNotificationRead(string $id): RedirectResponse
    {
        $notificationId = ctype_digit($id) ? (int) $id : 0;
        $db = db_connect();
        $notification = $db->table('notifikasi_pengguna')
            ->select('notification_id, is_read')
            ->where('notification_id', $notificationId)
            ->where('user_id', (int) session()->get('user_id'))
            ->get()
            ->getRowArray();
        if ($notification === null) {
            return redirect()->to('/notifikasi')->with('error', 'Notifikasi tidak ditemukan.');
        }
        if (! (bool) $notification['is_read']
            && ! $db->table('notifikasi_pengguna')
                ->where('notification_id', $notificationId)
                ->where('user_id', (int) session()->get('user_id'))
                ->update(['is_read' => true, 'read_at' => date('Y-m-d H:i:s')])) {
            throw new RuntimeException('Gagal menandai notifikasi sudah dibaca.');
        }

        return redirect()->to('/notifikasi');
    }

    public function markAllNotificationsRead(): RedirectResponse
    {
        $db = db_connect();
        if (! $db->table('notifikasi_pengguna')
            ->where('user_id', (int) session()->get('user_id'))
            ->where('is_read', false)
            ->update(['is_read' => true, 'read_at' => date('Y-m-d H:i:s')])) {
            throw new RuntimeException('Gagal menandai semua notifikasi sudah dibaca.');
        }

        return redirect()->to('/notifikasi')->with('success', 'Semua notifikasi sudah ditandai dibaca.');
    }

    private function postString(string $key): string
    {
        $value = $this->request->getPost($key);

        return is_string($value) ? $value : '';
    }

    private function profilePhotoPath(string $fileName): ?string
    {
        if (preg_match('/\A[a-f0-9]{32}\.(?:jpg|png|webp)\z/', $fileName) !== 1) {
            return null;
        }

        return WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'profile-photos' . DIRECTORY_SEPARATOR . $fileName;
    }

    private function deleteStoredProfilePhoto(?string $fileName): bool
    {
        if ($fileName === null || $fileName === '') {
            return true;
        }
        $filePath = $this->profilePhotoPath($fileName);
        if ($filePath === null) {
            log_message('error', 'Nama file foto profil di database tidak valid; file tidak dihapus.');

            return false;
        }
        if (! is_file($filePath)) {
            return true;
        }

        return unlink($filePath);
    }
}
