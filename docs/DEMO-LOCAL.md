# ARK-GS demo lokal (SQLite)

## Login

| Field | Value |
|--------|--------|
| URL | http://127.0.0.1:8080/login |
| Username | `demo` |
| Password | `password` |

Role: `superadmin` + permission `upload_data` (menu lengkap).

## Jalankan server

Dari root project:

```powershell
cd D:\project\new-ark-fleet
php -S 127.0.0.1:8080 server.php
```

(`server.php` di root mengarahkan semua URL ke Laravel; jangan buka `/home` — itu dulu 404, sekarang redirect ke dashboard.)

Alternatif jika bind OK:

```powershell
php artisan serve --host=127.0.0.1 --port=8080
```

Catatan: `DB_DATABASE` di `.env` memakai path absolut ke `database/database.sqlite`.

## Data dummy

Seeder: `database/seeders/DemoSeeder.php` (budget, history, POWITHETA, GRPO, MIGI, incoming, produksi harian, production plan).

Reset ulang:

```powershell
php artisan migrate:fresh --seed --force
php artisan cache:clear
```

## Halaman yang layak dicek

- Dashboard Daily — KPI + grafik
- Dashboard Monthly / Yearly
- Upload: POWITHETA, GRPO, MIGI, Incoming
- Toggle **Dark mode** / **Light mode** (navbar kanan, pill putih)
- UI refresh: navbar biru gradient, background abu lembut, kartu shadow, login gradient, badge footer **UI refresh**
- Jika masih tampak seperti AdminLTE lama: hard refresh (`Ctrl+F5`) dan pastikan CSS ter-load: http://127.0.0.1:8080/css/ark-theme.css