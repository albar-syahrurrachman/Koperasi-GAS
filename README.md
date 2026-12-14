# Koperasi GAS

Digital cooperative savings and loan management system featuring a PHP web backend/admin portal, member portal, and a Flutter mobile application.

<p>
  <img src="https://img.shields.io/badge/Flutter-Dart_3.9-02569B?style=flat-square&logo=flutter&logoColor=white" alt="Flutter" />
  <img src="https://img.shields.io/badge/PHP-8.x-777BB4?style=flat-square&logo=php&logoColor=white" alt="PHP" />
  <img src="https://img.shields.io/badge/MySQL-Database-4479A1?style=flat-square&logo=mysql&logoColor=white" alt="MySQL" />
  <img src="https://img.shields.io/badge/Firebase-FCM-FFCA28?style=flat-square&logo=firebase&logoColor=black" alt="Firebase" />
  <img src="https://img.shields.io/badge/License-MIT-blue?style=flat-square" alt="License" />
</p>

## Key Features

- **Member Onboarding & Verification (`gas_web`):** Account registration, activation (`aktivasi_akun.php`), OTP verification (`verifikasi_otp.php`), PIN setup (`set_pin.php`), and admin approval workflows.
- **Cooperative Savings & Ledger:** Mandatory & principal savings (`bayar_simpanan_pokok.php`, `bayar_simpanan_wajib.php`), savings deposits (`buat_mulai_nabung.php`), withdrawals (`add_penarikan.php`, `approve_penarikan.php`), and wallet ledger tracking.
- **Transfers & Loans:** Member-to-member transfers (`add_transfer.php`), cash payment approvals, and loan workflows (`api/pinjaman/`).
- **Mobile Application (`gas_mobile`):** Flutter app using GetX/Provider with QR scanning (`mobile_scanner`, `qr_flutter`), camera verification, push notifications (`firebase_messaging`), and `.env` configuration (`flutter_dotenv`).
- **Member Information Portal (`anggota`):** Static informational pages, terms, privacy policy, and user guides.

## Tech Stack

- **Backend:** PHP, MySQL, SQL migrations (`sql/migrations/`)
- **Mobile:** Flutter, Dart `^3.9.2`, GetX, Provider, `flutter_dotenv`, `mobile_scanner`, `firebase_core`, `firebase_messaging`

## Screenshots

![Koperasi GAS Web & Mobile Preview](docs/screenshots/web-landing.jpg)

## Installation & Running

### Backend (`gas_web`)
1. Clone the repository:
   ```bash
   git clone https://github.com/albar-syahrurrachman/Koperasi-GAS.git
   cd Koperasi-GAS/gas_web
   ```
2. Configure environment variables and database:
   ```bash
   cp .env.example .env
   ```
   Import the SQL schema/migrations from `../sql/migrations/` into your MySQL database and configure your database & gateway credentials in `.env` / web config.
3. Serve `gas_web/` via Apache/Nginx or PHP built-in server.

### Mobile (`gas_mobile`)
1. Enter the mobile directory and configure `.env`:
   ```bash
   cd Koperasi-GAS/gas_mobile
   cp .env.example .env
   ```
2. Install dependencies and run:
   ```bash
   flutter pub get
   flutter run
   ```

### Hostinger Domain Routing

- Set the primary domain `koperasi.coglinetech.com` document root to `public_html`, the parent folder containing `anggota/`, `gas_web/`, and `assets/`.
- The root `.htaccess` serves the member portal at `/`, its public pages at clean URLs, and the existing admin login at `/login/`.
- Keep the `anggota.koperasi.coglinetech.com` subdomain pointed at the `anggota/` folder until its redirect to the primary domain has been deployed and verified. Keeping that redirect preserves old links while the primary domain remains canonical.
- Deploy only the intended web folders and public assets to `public_html`; do not upload repository metadata, mobile source, SQL dumps, or local logs.

## Project Structure

```text
gas/
├── gas_web/        # PHP web admin & Flutter REST API endpoints
├── gas_mobile/     # Flutter mobile application
├── anggota/        # Public member portal & guide pages
├── sql/            # Database schema & migration scripts
└── .gitignore
```

## License

Licensed under the [MIT License](LICENSE).
