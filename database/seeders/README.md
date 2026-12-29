# Database Seeders

Struktur seeder dipisahkan berdasarkan domain agar mudah dirawat ketika aplikasi berkembang.

```text
database/seeders/
├── DatabaseSeeder.php
├── README.md
└── Security/
    ├── RoleSeeder.php
    └── UserSeeder.php
```

## Security

### `RoleSeeder`

Membuat role aplikasi melalui Spatie Laravel Permission:

- `super_admin`
- `admin`
- `asesor`
- `peserta`
- `pengawas`
- `pelaksana`
- `pimpinan`
- `pengelola`

Nama role disimpan di `App\\Enums\\Security\\RoleName` agar tidak tersebar sebagai string literal di banyak file.

### `UserSeeder`

Membuat akun development/staging dan memberikan role masing-masing. Seeder bersifat idempotent:

- akun dicari berdasarkan email;
- akun yang sudah ada tidak dibuat ulang;
- password akun yang sudah ada tidak ditimpa;
- role disinkronkan menggunakan `syncRoles()`;
- di production seeder ini dilewati, jadi akun administrator pertama harus dibuat terpisah.

Email memakai domain `.test` yang tidak pernah dipakai orang sungguhan, sehingga tidak bertabrakan dengan email dari Metabase.

## Menjalankan

Pastikan Spatie Permission sudah terpasang dan migration-nya sudah dijalankan.

```bash
php artisan migrate
php artisan db:seed
```

Untuk development dengan database kosong:

```bash
php artisan migrate:fresh --seed
```

Akun yang dibuat:

| Role | Email |
|---|---|
| Super Admin | `superadmin@survey.test` |
| Admin | `admin@survey.test` |
| Asesor | `asesor@survey.test` |
| Peserta | `peserta@survey.test` |
| Pengawas | `pengawas@survey.test` |
| Pelaksana | `pelaksana@survey.test` |
| Pimpinan (Level 1) | `pimpinan@survey.test` |
| Pengelola (Level 1) | `pengelola.level1@survey.test` |

Akun baru menggunakan nilai `DEFAULT_PASSWORD` pada `Security/UserSeeder.php` saat pertama kali dibuat.
