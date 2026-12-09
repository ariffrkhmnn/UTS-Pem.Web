# Proyek Pemrograman Web - PHP MVC (UTS + Tugas Minggu 12)

Aplikasi CRUD **Mahasiswa** dan **Mata Kuliah** (PHP 8.1+, MySQL, PDO prepared statement) yang pada tugas Minggu 12
dilengkapi **autentikasi JWT**, **File Upload**, dan **File Storage**, serta **REST API** (JSON).
Arsitektur MVC native (Router, Controller, Model, Repository, View) dari tugas sebelumnya tetap dipertahankan.

## Daftar Isi
1. [Fitur](#fitur) · 2. [Cara Menjalankan](#cara-menjalankan) · 3. [Tampilan](#tampilan-screenshot)
4. [Penerapan JWT](#1-autentikasi-jwt) · 5. [Penerapan File Upload](#2-file-upload) · 6. [Penerapan File Storage](#3-file-storage)
7. [Dokumentasi API](#rest-api) · 8. [Rute](#rute-web) · 9. [Pembagian Tugas](#pembagian-tugas)

## Fitur
- CRUD Mahasiswa & Mata Kuliah (web + REST API).
- Register, login, logout berbasis **JWT** (cookie HttpOnly untuk web, header `Bearer` untuk API).
- Seluruh halaman CRUD, API, dan pengunduhan berkas **hanya bisa diakses dengan JWT valid**.
- **Upload foto** mahasiswa (JPG/PNG/WEBP, maks. 2 MB) dan **upload silabus** mata kuliah (PDF, maks. 5 MB).
- **File storage** aman: berkas disimpan di luar folder `public/`, diberi nama acak, dan disajikan lewat rute terproteksi.
- Berkas lama otomatis dihapus saat diganti atau saat datanya dihapus.

## Cara Menjalankan
1. Import `database/schema.sql` ke MySQL (sudah berisi tabel `users` dan kolom upload).
   *Jika database `pemweb` lama sudah ada*, jalankan `database/migrasi_minggu12.sql`.
2. Sesuaikan `src/config/koneksi.php` (atau env `DB_HOST DB_NAME DB_USER DB_PASS`).
3. (Disarankan) set secret JWT: `export JWT_SECRET="isi-rahasia-panjang-acak"` (opsional `JWT_TTL`, detik, default 3600).
4. Pastikan folder `storage/uploads/` dapat ditulis oleh PHP.
5. `php -S localhost:8000 -t public public/index.php`
6. Buka http://localhost:8000 — akun demo: **admin / admin123** (atau daftar di `/register`).

## Tampilan (Screenshot)
| Belum login → diarahkan ke `/login` | Login gagal |
|---|---|
| ![](docs/screenshots/01-redirect-login-belum-auth.png) | ![](docs/screenshots/02-login-gagal.png) |

| Login berhasil | Upload ditolak (tipe palsu) |
|---|---|
| ![](docs/screenshots/03-login-berhasil-daftar-mahasiswa.png) | ![](docs/screenshots/04-upload-ditolak-tipe-palsu.png) |

| Upload foto berhasil | Upload silabus PDF berhasil |
|---|---|
| ![](docs/screenshots/05-upload-foto-berhasil.png) | ![](docs/screenshots/06-upload-silabus-berhasil.png) |

| Logout |
|---|
| ![](docs/screenshots/07-logout.png) |

---

## 1. Autentikasi JWT
Berkas: `src/Core/Jwt.php`, `src/Core/Auth.php`, `src/Controllers/AuthController.php`.

**JWT** adalah token bertanda tangan berformat `header.payload.signature` (Base64URL). Server tidak menyimpan sesi:
setiap request membawa token, dan server cukup memverifikasi tanda tangannya.

Alur:
1. User mengirim username + password ke `/login` (web) atau `POST /api/login` (API).
2. Password dicek dengan `password_verify` terhadap hash bcrypt (`password_hash`) di tabel `users`.
3. Jika benar, server membuat token **HS256** dengan payload `sub` (id user), `username`, `role`, `iat`, `exp` (default 1 jam).
4. Token dikirim kembali: **web** → cookie `token` (`HttpOnly`, `SameSite=Lax`); **API** → body JSON, lalu dipakai klien lewat `Authorization: Bearer <token>`.
5. Setiap controller memanggil `Auth::guardWeb()` (redirect ke `/login`) atau `Auth::guardApi()` (balas `401` JSON). Token diverifikasi:
   - format 3 bagian dan header `alg` harus `HS256` (menolak `alg: none`),
   - signature dihitung ulang dengan `hash_hmac` dan dibandingkan `hash_equals` (constant-time),
   - klaim `exp` belum lewat.

Keamanan: cookie HttpOnly (tidak terbaca JavaScript), SameSite=Lax (mitigasi CSRF), password di-hash, secret dari environment variable.

## 2. File Upload
Berkas: `src/Core/FileStorage.php` (`simpan()`), form `views/mahasiswa/form.php` & `views/matakuliah/form.php` (`enctype="multipart/form-data"`).

| Entitas | Field | Tipe diizinkan | Maks. |
|---|---|---|---|
| Mahasiswa | `foto` | JPG, PNG, WEBP | 2 MB |
| Mata Kuliah | `silabus` | PDF | 5 MB |

Validasi berlapis:
1. Cek kode error upload PHP (`UPLOAD_ERR_*`).
2. Cek ukuran maksimum.
3. Cek **MIME dari isi berkas** dengan `finfo` — bukan dari ekstensi atau header klien, sehingga `.txt` yang di-rename `.png` ditolak (lihat screenshot #4).
4. Untuk foto, dicek ulang dengan `getimagesize()`.
5. Nama berkas diganti acak (`bin2hex(random_bytes(16))` + ekstensi dari MIME) → tidak menimpa berkas lain dan kebal path traversal / nama berbahaya.

## 3. File Storage
- Lokasi: `storage/uploads/foto/` dan `storage/uploads/silabus/` — **di luar `public/`**, jadi URL langsung `/storage/...` memberi 404.
- Database hanya menyimpan **nama berkas** (kolom `mahasiswa.foto`, `mata_kuliah.silabus`).
- Berkas ditampilkan lewat `GET /berkas?k=<foto|silabus>&f=<nama>` (`BerkasController`) yang: mewajibkan JWT valid, memvalidasi pola nama (`^[a-f0-9]{32}\.[a-z]{3,4}$`) untuk mencegah path traversal, dan mengirim `Content-Type` yang benar + `X-Content-Type-Options: nosniff`.
- Siklus hidup: ganti foto/silabus → berkas lama dihapus; hapus data → berkas ikut dihapus; DB gagal menyimpan → berkas baru di-rollback.
- `.gitignore` mengabaikan isi upload, folder dijaga dengan `.gitkeep`.

---

## REST API
Semua endpoint (kecuali register/login) memerlukan header `Authorization: Bearer <token>`. Respons berupa JSON.

| Method | Path | Keterangan |
|---|---|---|
| POST | `/api/register` | body JSON `{username, password}` → 201 |
| POST | `/api/login` | body JSON → `{token, token_type, expires_in}` |
| GET | `/api/me` | info user dari token |
| GET / POST | `/api/mahasiswa` | list / tambah (multipart, field `foto` opsional) |
| GET / PUT / POST / DELETE | `/api/mahasiswa/{id}` | detail / ubah JSON / ubah multipart (ganti foto) / hapus |
| GET / POST | `/api/mata-kuliah` | list / tambah (multipart, field `silabus` opsional) |
| GET / PUT / POST / DELETE | `/api/mata-kuliah/{id}` | idem |
| GET | `/berkas?k=foto&f=...` | ambil berkas (wajib token) |

Kode status: `200/201` sukses · `401` token tidak ada/invalid/kedaluwarsa · `404` tidak ditemukan · `409` NIM/kode duplikat · `422` validasi gagal.

Contoh (curl):
```bash
# 1. Login, ambil token
TOKEN=$(curl -s -X POST localhost:8000/api/login -H 'Content-Type: application/json' \
  -d '{"username":"admin","password":"admin123"}' | python3 -c 'import sys,json;print(json.load(sys.stdin)["token"])')

# 2. Tambah mahasiswa + upload foto
curl -X POST localhost:8000/api/mahasiswa -H "Authorization: Bearer $TOKEN" \
  -F nim=20240002 -F nama="Budi Santoso" -F prodi=Informatika -F foto=@foto.png

# 3. Tanpa token -> 401
curl -i localhost:8000/api/mahasiswa
```

## Rute Web
| Method | Path | Fungsi |
|---|---|---|
| GET/POST | `/login`, `/register` | form & proses login / daftar |
| POST | `/logout` | hapus cookie JWT |
| GET | `/mahasiswa`, `/mahasiswa/tambah`, `/mahasiswa/edit?id=` | list, form tambah, form edit *(JWT)* |
| POST | `/mahasiswa/simpan`, `/update`, `/hapus` | create, update, delete *(JWT)* |
| GET | `/mata-kuliah`, `/mata-kuliah/tambah`, `/mata-kuliah/edit?id=` | idem *(JWT)* |
| POST | `/mata-kuliah/simpan`, `/update`, `/hapus` | idem *(JWT)* |

## Struktur Tambahan Minggu 12
```
src/Core/{Jwt,Auth,FileStorage,Json}.php      inti JWT, guard, storage, helper JSON
src/Controllers/{Auth,Berkas,ApiMahasiswa,ApiMataKuliah}Controller.php
src/Model/User.php  src/Repository/UserRepository.php
src/Routes/{auth,api}.php
views/auth/{login,register}.php
storage/uploads/{foto,silabus}/               penyimpanan berkas
database/migrasi_minggu12.sql
```

## Pembagian tugas
| Anggota | Branch | Tanggung jawab |
|---|---|---|
| Arif | `feature/core` | Front controller, Router, base Controller, koneksi, layout, CSS, schema SQL |
| Adi | `feature/mahasiswa` | Model, Repository, Controller, rute, view Mahasiswa |
| Idris | `feature/mata-kuliah` | Model, Repository, Controller, rute, view Mata Kuliah |

> Untuk Minggu 12, sesuaikan kolom ini dengan siapa mengerjakan JWT / upload / storage / API di kelompok kalian.

## Alur Git
1. Arif push inti ke `main` (atau merge PR `feature/core`) lebih dulu.
2. Adi & Idris: `git pull`, `git checkout -b feature/<nama>`, salin file bagian masing-masing, commit, push, buka Pull Request.
3. Saling review PR (minimal 1 approve) lalu merge ke `main`.
