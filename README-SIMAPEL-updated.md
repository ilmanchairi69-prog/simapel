# SIMAPEL

**Sistem Informasi Pengelolaan Pelatihan**  
BLSDM Komdigi Yogyakarta · Wilayah layanan DIY, Jawa Tengah, dan Bali

SIMAPEL merupakan sistem pendukung administrasi dan pemantauan pelatihan regional yang dikembangkan berdasarkan tiga SOP resmi. Sistem ini membantu pengelolaan data pegawai dan tim kerja, informasi pelatihan, penugasan, administrasi, serta pemantauan beban kerja.

SIMAPEL **tidak menggantikan DTS/Digitalent pusat**. Aplikasi ini berfokus pada kebutuhan administrasi dan koordinasi internal BLSDM Komdigi Yogyakarta.

> **Status proyek:** MVP-1 siap menjalani User Acceptance Test (UAT) per 7 November 2026. Status UAT, keputusan pemilik proyek, batasan yang diketahui, dan langkah lanjutan dicatat dalam [Dokumen Serah Terima](docs/serah-terima.md). Status siap UAT bukan berarti aplikasi telah disetujui untuk penggunaan produksi.

## Teknologi

| Komponen | Teknologi |
|---|---|
| Backend | Laravel 13 |
| Bahasa | PHP 8.4 atau lebih baru (image pengembangan menggunakan PHP 8.5) |
| Database | MySQL 8.4 LTS |
| Tampilan | Laravel Blade, CSS, dan JavaScript statis |
| Lingkungan lokal | Docker Compose |
| Pengujian backend | PHPUnit |
| Analisis statis | Larastan level 8 |
| Standar kode | Laravel Pint |
| Pengujian UI | Playwright di Docker |

Frontend menggunakan Blade dan aset CSS/JavaScript yang tersedia di repository. Project tidak menggunakan framework frontend atau proses build frontend tambahan.

## Fitur dan cakupan MVP-1

Modul yang telah tercatat selesai dalam dokumen serah terima:

- **Identitas dan pegawai:** autentikasi menggunakan NIP, pengelolaan akun dan data pegawai.
- **Organisasi:** tim kerja dan peran Ketua, Sekretaris, serta Anggota.
- **Pengaturan dan SOP:** pengaturan tautan serta ketentuan SOP berversi per tim kerja dan tahun anggaran.
- **Pelatihan:** pengelolaan pelatihan dari Draft hingga Final dan penyimpanan salinan ketentuan SOP saat pelatihan difinalisasi.
- **Penugasan:** penetapan Admin dan Panitia serta pemeriksaan bentrok jadwal/beban kerja.
- **Komunikasi:** template pesan WhatsApp.
- **Administrasi:** pemantauan kelengkapan BAP, SK, dan ST serta peringatan administratif.
- **Mitra dan wilayah kerja:** pengelolaan mitra, wilayah kerja, dan jam penutupan pendaftaran.
- **Beban kerja:** pemetaan beban kerja pegawai berdasarkan penugasan pelatihan.
- **Audit:** pencatatan aktivitas penting aplikasi.

Assessment dan sertifikat belum termasuk cakupan MVP-1. Rincian status setiap area dan keputusan bisnis dapat dilihat pada [docs/serah-terima.md](docs/serah-terima.md).

## Persyaratan

Sebelum menjalankan aplikasi secara lokal, siapkan:

- Docker Desktop atau Docker Engine dengan Docker Compose v2;
- `make`;
- Git;
- WSL2 jika menggunakan Windows.

Perintah `make` dijalankan dari root repository. Untuk lingkungan Windows, gunakan terminal WSL2.

## Instalasi dan menjalankan aplikasi

1. Clone repository dan masuk ke direktori project:

   ```sh
   git clone <URL-REPOSITORY>
   cd simapel
   ```

   Ganti `<URL-REPOSITORY>` dengan alamat repository yang diberikan oleh pengelola project.

2. Siapkan environment, image, dependensi, application key, database, dan data awal:

   ```sh
   make setup
   ```

   Perintah ini membuat `.env` dengan kata sandi acak, membangun image Docker, menjalankan service, memasang dependensi Composer, membuat `APP_KEY` bila belum tersedia, menjalankan migrasi, dan seeder awal.

3. Buat akun pengguna pertama dengan hak Super Admin:

   ```sh
   make user
   ```

   Ikuti prompt pada terminal. Kata sandi diminta secara interaktif.

4. Buka aplikasi melalui alamat berikut:

   ```text
   http://localhost:8080
   ```

   Masuk menggunakan NIP dan kata sandi akun yang dibuat pada langkah sebelumnya. Jika port lokal diubah melalui `.env` (`APP_PORT`), gunakan port tersebut.

Untuk menjalankan aplikasi kembali setelah instalasi:

```sh
make up
```

Untuk menghentikan service:

```sh
make down
```

`make down` menghentikan container tanpa menghapus volume database. **Jangan menjalankan `make fresh` atau `make demo` pada database yang berisi data yang ingin dipertahankan**, karena keduanya menghapus data lokal sebelum mengisi ulang database.

## Perintah pengembangan

Jalankan perintah berikut dari root repository:

| Perintah | Kegunaan |
|---|---|
| `make help` | Menampilkan daftar perintah yang tersedia |
| `make up` / `make down` | Menjalankan / menghentikan seluruh service |
| `make restart` | Memulai ulang service |
| `make ps` | Melihat status container |
| `make logs` | Mengikuti log container |
| `make shell` | Membuka shell container aplikasi |
| `make migrate` | Menjalankan migrasi database |
| `make user` | Membuat akun pengguna melalui CLI |
| `make test` | Menjalankan seluruh PHPUnit test suite |
| `make test-unit` | Menjalankan unit test |
| `make test-feature` | Menjalankan feature test |
| `make test-arch` | Menguji aturan arsitektur dan dependensi antar-layer |
| `make coverage` | Menjalankan test dengan laporan coverage; ambang bawaan 80% |
| `make lint` / `make fix` | Memeriksa / merapikan gaya kode dengan Pint |
| `make stan` | Menjalankan analisis statis Larastan level 8 |
| `make e2e` | Menjalankan seluruh pengujian UI Playwright |
| `make e2e-affected` | Menjalankan pengujian UI pada area yang terdampak perubahan |
| `make audit` | Memeriksa kerentanan dependensi Composer dan npm |
| `make ci` | Menjalankan lint, analisis statis, coverage, dan UI test terdampak |
| `make tools` | Menjalankan Adminer untuk administrasi database lokal |

Adminer dapat dibuka di `http://localhost:8081` setelah menjalankan `make tools`. Detail perintah Docker, konfigurasi, dan pemecahan masalah tersedia di [docs/pengembangan.md](docs/pengembangan.md).

### Data demo untuk UAT

Untuk menyiapkan ulang database lokal dengan data demo sintetis:

```sh
make demo
```

Perintah tersebut menjalankan `migrate:fresh` dan mengisi data demo. Seluruh data pada database lokal akan dihapus. Gunakan hanya pada lingkungan pengembangan/UAT, bukan pada database produksi atau database yang berisi data penting.

## Struktur repository

```text
app/
├── Domain/          Aturan dan model bisnis inti
├── Application/     Use case dan kontrak/port aplikasi
├── Infrastructure/  Implementasi teknis untuk port aplikasi
├── Http/            Controller, request, middleware, dan komponen HTTP
├── Models/          Model Eloquent untuk persistensi
├── Providers/       Pendaftaran binding dan service provider
├── View/            Komponen pendukung tampilan
└── Console/         Integrasi perintah aplikasi

bootstrap/           Bootstrap aplikasi Laravel
config/              Konfigurasi aplikasi
database/           Migration, factory, dan seeder
docker/              Konfigurasi image, Nginx, dan inisialisasi MySQL
e2e/                 Pengujian UI Playwright dan peta area terdampak
public/              Entry point dan aset statis
resources/           View Blade dan sumber aset
routes/              Definisi route
tests/               Unit, Architecture, dan Feature test
docs/                Dokumentasi teknis, bisnis, keamanan, UAT, dan ADR
```

Struktur di atas merupakan gambaran direktori utama; lihat isi repository untuk rincian file dan subdirektori.

## Arsitektur dan aturan kontribusi

SIMAPEL menerapkan **Clean Architecture** dengan pemisahan tanggung jawab:

1. **Domain** berisi aturan bisnis inti dan tidak bergantung pada framework.
2. **Application** berisi use case dan kontrak/port; tidak bergantung pada Eloquent maupun Infrastructure.
3. **Infrastructure** menyediakan implementasi teknis untuk kontrak yang didefinisikan Application.
4. **Presentation** menangani interaksi HTTP, tampilan, dan CLI. Lapisan ini tidak mengakses Infrastructure secara langsung.

Sebelum mengubah kode, baca [AGENTS.md](AGENTS.md) dan [CLAUDE.md](CLAUDE.md). Keduanya menjadi panduan kerja bagi developer dan AI coding agent. Ringkasan aturan penting:

- Pertahankan stack dan arsitektur yang telah ditetapkan.
- Letakkan aturan bisnis pada lapisan Domain/Application yang sesuai, bukan di Controller.
- Setiap perubahan logika harus disertai pengujian yang relevan.
- Perubahan UI perlu memperbarui pengujian Playwright dan peta area terdampak.
- Ikuti kontrol keamanan dan ketentuan perlindungan data pribadi.
- Jangan menambah dependensi, mengubah kontrol keamanan, atau mengubah aturan bisnis/SOP yang belum jelas tanpa persetujuan pemilik proyek.
- Kerjakan perubahan melalui branch dan Pull Request; jangan mengubah atau melakukan push langsung ke `main`.
- Perbarui dokumentasi dan catatan perubahan sesuai Definition of Done di `AGENTS.md`.

## Dokumentasi

Mulai dari [Indeks Dokumentasi](docs/README.md). Dokumen penting:

| Dokumen | Keterangan |
|---|---|
| [Serah Terima](docs/serah-terima.md) | Status proyek, keputusan pemilik proyek, batasan, dan langkah berikutnya |
| [Panduan MVP-1](docs/mvp-1/panduan.md) | Rencana dan tahapan pengembangan MVP-1 |
| [Checklist UAT](docs/mvp-1/uat.md) | Skenario UAT berdasarkan peran |
| [Panduan Pengguna](docs/mvp-1/panduan-pengguna.md) | Panduan penggunaan aplikasi |
| [Spesifikasi Teknis](docs/teknis/spesifikasi-teknis.md) | Stack, modul, endpoint, keamanan, dan kebutuhan non-fungsional |
| [Model Data](docs/teknis/model-data.md) | ERD dan kamus data |
| [Arsitektur](docs/arsitektur.md) | Prinsip Clean Architecture dan aturan dependensi |
| [Pengembangan](docs/pengembangan.md) | Setup, perintah harian, dan pemecahan masalah |
| [Pengujian](docs/pengujian.md) | Strategi PHPUnit, coverage, dan Playwright |
| [Keamanan](docs/keamanan.md) | Kontrol keamanan aplikasi |
| [Kepatuhan PDP](docs/kepatuhan-pdp.md) | Catatan perlindungan data pribadi |
| [CI/CD](docs/ci-cd.md) | Alur pemeriksaan dan rilis |
| [ADR](docs/adr/) | Catatan keputusan arsitektur |

## Keamanan dan data

- Jangan commit file `.env`, kredensial, kata sandi, token, atau data pribadi nyata.
- Gunakan data sintetis untuk pengujian dan demonstrasi.
- Terapkan otorisasi di backend; menyembunyikan menu saja tidak cukup.
- Perlakukan data produksi sesuai kebijakan keamanan dan perlindungan data pribadi instansi.
- Konfigurasi lokal pada `.env.example` bukan konfigurasi siap produksi. Sebelum deployment, tinjau [docs/keamanan.md](docs/keamanan.md), [docs/kepatuhan-pdp.md](docs/kepatuhan-pdp.md), dan checklist pada dokumen operasional.

## Lisensi

Repository ini bersifat **proprietary** dan ditujukan untuk pengembangan SIMAPEL BLSDM Komdigi Yogyakarta. Penggunaan, penyalinan, dan distribusi mengikuti izin pemilik repository.
