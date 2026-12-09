<?php
declare(strict_types=1);

namespace UMM\Pemweb\Controllers;

use PDOException;
use UMM\Pemweb\Core\Auth;
use UMM\Pemweb\Core\Controller;
use UMM\Pemweb\Core\Json;
use UMM\Pemweb\Model\User;
use UMM\Pemweb\Repository\UserRepository;

/** Autentikasi JWT untuk web (cookie) dan API (JSON + Bearer). */
class AuthController extends Controller
{
    private UserRepository $repo;

    public function __construct()
    {
        $this->repo = new UserRepository(require BASE_PATH . '/src/config/koneksi.php');
    }

    // ================= WEB =================
    public function formLogin(): void
    {
        if (Auth::user() !== null) {
            $this->redirect('/mahasiswa');
        }
        $this->view('auth/login', ['judul' => 'Login', 'errors' => [], 'data' => ['username' => '']]);
    }

    public function login(): void
    {
        $data = ['username' => $this->input('username')];
        $user = $this->cekKredensial($data['username'], (string) ($_POST['password'] ?? ''));
        if ($user === null) {
            $this->view('auth/login', ['judul' => 'Login', 'data' => $data, 'errors' => ['umum' => 'Username atau password salah.']], 401);
            return;
        }
        Auth::login($user);
        $this->redirect('/mahasiswa', 'Selamat datang, ' . $user['username'] . '!');
    }

    public function formRegister(): void
    {
        $this->view('auth/register', ['judul' => 'Daftar Akun', 'errors' => [], 'data' => ['username' => '']]);
    }

    public function register(): void
    {
        $data = ['username' => $this->input('username')];
        $errors = $this->validasiRegister($data['username'], (string) ($_POST['password'] ?? ''));
        if ($errors === []) {
            try {
                $id = $this->repo->save(new User($data['username'], password_hash((string) $_POST['password'], PASSWORD_DEFAULT)));
                Auth::login(['id' => $id, 'username' => $data['username'], 'role' => 'user']);
                $this->redirect('/mahasiswa', 'Akun berhasil dibuat.');
            } catch (PDOException $ex) {
                if ($ex->getCode() !== '23000') {
                    throw $ex;
                }
                $errors['username'] = 'Username sudah dipakai.';
            }
        }
        $this->view('auth/register', ['judul' => 'Daftar Akun', 'data' => $data, 'errors' => $errors], 422);
    }

    public function logout(): void
    {
        Auth::logout();
        $this->redirect('/login', 'Anda sudah logout.');
    }

    // ================= API =================
    public function apiRegister(): void
    {
        $b = Json::body();
        $username = trim((string) ($b['username'] ?? ''));
        $password = (string) ($b['password'] ?? '');
        $errors = $this->validasiRegister($username, $password);
        if ($errors !== []) {
            Json::kirim(['error' => 'Validasi gagal.', 'errors' => $errors], 422);
        }
        try {
            $id = $this->repo->save(new User($username, password_hash($password, PASSWORD_DEFAULT)));
        } catch (PDOException $ex) {
            if ($ex->getCode() !== '23000') {
                throw $ex;
            }
            Json::kirim(['error' => 'Username sudah dipakai.'], 409);
        }
        Json::kirim(['pesan' => 'Akun berhasil dibuat.', 'data' => ['id' => $id, 'username' => $username]], 201);
    }

    public function apiLogin(): void
    {
        $b = Json::body();
        $user = $this->cekKredensial(trim((string) ($b['username'] ?? '')), (string) ($b['password'] ?? ''));
        if ($user === null) {
            Json::kirim(['error' => 'Username atau password salah.'], 401);
        }
        $token = \UMM\Pemweb\Core\Jwt::encode(['sub' => (int) $user['id'], 'username' => $user['username'], 'role' => $user['role']]);
        Json::kirim(['token' => $token, 'token_type' => 'Bearer', 'expires_in' => \UMM\Pemweb\Core\Jwt::ttl()]);
    }

    public function apiMe(): void
    {
        Auth::guardApi();
        $u = Auth::user();
        Json::kirim(['id' => $u['sub'], 'username' => $u['username'], 'role' => $u['role'], 'exp' => $u['exp']]);
    }

    // ---- helper ----
    private function cekKredensial(string $username, string $password): ?array
    {
        $row = $this->repo->findByUsername($username);
        // password_verify tetap dijalankan agar waktu respons tidak membocorkan keberadaan user.
        $hash = $row['password'] ?? '$2y$10$usesomesillystringforsaltuQ4Q4Q4Q4Q4Q4Q4Q4Q4Q4Q4Q4Q4Q4Q';
        return (password_verify($password, $hash) && $row !== null) ? $row : null;
    }

    private function validasiRegister(string $username, string $password): array
    {
        $e = [];
        if (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $username)) {
            $e['username'] = 'Username 3-30 karakter (huruf, angka, underscore).';
        }
        if (strlen($password) < 6) {
            $e['password'] = 'Password minimal 6 karakter.';
        }
        return $e;
    }
}
