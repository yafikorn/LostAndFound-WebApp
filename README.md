# Lost & Found Kampus

![PHP](https://img.shields.io/badge/PHP-8.0%2B-777BB4?logo=php&logoColor=white)
![MariaDB](https://img.shields.io/badge/MySQL%2FMariaDB-PDO-4479A1?logo=mariadb&logoColor=white)
![Bootstrap](https://img.shields.io/badge/Bootstrap-local-7952B3?logo=bootstrap&logoColor=white)
![OWASP](https://img.shields.io/badge/OWASP-Top%2010%202021-000000?logo=owasp)
![License](https://img.shields.io/badge/License-MIT-green)

A secure campus lost-and-found web app with verified ownership claims. Built in native PHP (no framework) for a Secure Programming course, so every security control is explicit and reviewable. The UI is in Indonesian.

## Security Highlights (OWASP Top 10 2021)

| Category | Controls |
|---|---|
| **A01** Broken Access Control | Ownership checks in logic and SQL (anti-IDOR), server-side admin guard, CSRF tokens + `Origin` check on POST |
| **A02** Cryptographic Failures | bcrypt (cost 12), HTTPS redirect, `Secure` cookies |
| **A03** Injection | PDO native prepared statements, centralized output escaping, CSP without inline scripts |
| **A04** Insecure Design | Secret-detail claim verification, rate limiting, hardened image uploads (re-encoded, EXIF/GPS stripped, stored outside webroot) |
| **A05** Security Misconfiguration | Errors hidden, only `public/` exposed, least-privilege DB user, `open_basedir` |
| **A07** Identification & Authentication Failures | Login throttling, anti-enumeration, session ID regeneration, idle/absolute timeouts, session revocation |
| **A09** Logging & Monitoring Failures | Security event logging with log-injection protection |

The team self-tested these controls with 130+ `curl` attack attempts, all of which were rejected.

## Features

- Registration, login, profile and password management
- Lost/found posts with photo, category, location and status
- Search and filtering
- Public comments and private messaging with unread indicators
- Verified claims: claimants describe a detail only the real owner would know
- Admin panel: user management, post/comment moderation, activity logs

## Tech Stack

PHP 8 (native) · PDO · MySQL/MariaDB · Apache · Bootstrap · GD

## Installation (XAMPP, Windows)

Requires PHP 8.0+ with `pdo_mysql`, `mbstring`, `fileinfo` and `gd`. Tested on PHP 8.2 and MariaDB 10.4.

```bash
cd C:\xampp\htdocs
git clone https://github.com/<yafikorn>/LostAndFound-WebApp.git lost-found
cd lost-found
```

1. Enable `extension=gd` in `C:\xampp\php\php.ini`.
2. Start Apache and MySQL.
3. Run the installer:
   ```bash
   C:\xampp\php\php.exe setup\install.php
   ```
   It creates the database, a least-privilege DB user, `.env` and the initial accounts. Save the generated passwords, as they are shown only once.
4. Open `https://localhost/lost-found` (accept the self-signed certificate warning).

If HTTPS is unavailable, set `APP_URL=http://localhost/lost-found` in `.env` (local testing only). For production-style setup, see `setup/apache-lostfound.conf`.

## Folder Structure

```
├── public/      # Web-exposed pages, actions, admin, assets
├── includes/    # Security helpers and shared templates
├── storage/     # Uploads, logs, sessions (not web-accessible)
├── database/    # Schema and DB scripts
├── setup/       # Installer and Apache config
└── docs/        # User guide
```

## Documentation

Usage walkthrough, threat-to-control mapping and troubleshooting: [User Guide (English)](docs/USER_GUIDE.md).

## Team

Built as a team project for a Secure Programming course.

## Disclaimer

Educational project. It has not undergone an independent security audit.

## Security Review & Local Testing

Interested in auditing this codebase or trying to break our defenses? You are welcome to spin it up locally and test it!

- **Scope:** Local XAMPP deployment only (source code review, auth/session handling, IDOR, CSRF, file upload bypass, and injection testing).
- **What to check:** Look into `includes/init.php` (global security middleware), `includes/upload.php` (GD re-encoding pipeline), and `includes/auth.php` (throttling & session versioning).
- **Found a bypass or bug?** Please open an **Issue** with reproduction steps (or a proof-of-concept `curl` command) and the affected file path. Constructive feedback from the infosec community is always appreciated.

> **Note:** Please only test against your own local instance. Do not run automated scanners against any shared or live environment.

## License

[MIT](LICENSE)