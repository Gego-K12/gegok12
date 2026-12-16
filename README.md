# GegoK12

Open-source school management system built with Laravel. One install runs a school's web portals for administrators, teachers, staff, students and parents, plus the API behind the GegoK12 parent and teacher mobile apps.

[![GitHub Forks](https://img.shields.io/github/forks/Gego-K12/gegok12?style=for-the-badge)](https://github.com/Gego-K12/gegok12/network/members)
[![GitHub Issues](https://img.shields.io/github/issues/Gego-K12/gegok12?style=for-the-badge)](https://github.com/Gego-K12/gegok12/issues)
[![License: MIT](https://img.shields.io/badge/license-MIT-blue?style=for-the-badge)](LICENSE)

**Current version: v2.1.1**

---

## Features

- **People:** students, parents, teachers, non-teaching staff, alumni, with profiles, import/export and custom fields
- **Academics:** classes and sections, subjects, a basic timetable, lesson plans, homework and assignments
- **Daily operations:** attendance, leave requests, admissions, visitors, library
- **Communication:** notice board, class wall and feeds, events, holidays, messages
- **Portals:** admin, teacher, student/parent, accountant, reception, library, non-teaching and alumni, all on one shared layout
- **Mobile API:** powers the GegoK12 parent and teacher apps
- **Plugins:** extra modules install from **Site Admin → Plugin Management** without editing core code. See [docs/PLUGIN_ARCHITECTURE.md](docs/PLUGIN_ARCHITECTURE.md).

Premium modules, such as fees, exams, transport, inventory, quiz, chat, video rooms, certificates, income and expense, RFID attendance, and the timetable generator, are available as plugins from [gegok12.com](https://gegok12.com).

## Tech stack

| | |
|---|---|
| Backend | PHP 8.4+, Laravel 12, Livewire 3 |
| Frontend | Vue 3, Tailwind CSS 3, Laravel Mix |
| Database | MySQL |

---

## Requirements

- **PHP 8.4+**, with the `php` command available in your terminal
- **MySQL**
- **Composer**
- PHP extensions: `pdo`, `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `json`, `curl`, `fileinfo`, `gd`, `bcmath`, `xml`, `zip`
- Optional: **Node.js 24 + npm** (to build front-end assets), **Redis**

---

## Install

### Option 1: Visual installer (recommended)

1. Clone the repository and point your web server at the `public/` folder.
2. Make `storage/` and `bootstrap/cache/` writable.
3. Open `/installer/` in your browser, for example `http://localhost:9000/installer/`.
4. Follow the wizard: requirements check, database setup, app and admin setup, then the automated install. The automated step runs `composer install`, generates the app key, links storage, migrates and seeds the database, builds the front-end assets if npm is available, and caches the configuration.
5. Sign in from the final screen.
6. **Security:** remove or rename `public/installer/` once you have confirmed the install works.

To run the installer again on a dev machine, delete `storage/installed`, clear your browser cookies for the site, and run `php artisan optimize:clear`.

### Option 2: Command line

```bash
composer install
cp .env.example .env          # then set your database details in .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
npm install && npm run prod   # builds the JS/CSS
```

### Option 3: Docker

```bash
cp .env.example .env
docker-compose up -d --build
docker exec -it school_app composer install
docker exec -it school_app php artisan key:generate
docker exec -it school_app php artisan migrate --seed
docker exec -it node_app npm install
```

Then open `http://localhost:8090/`. phpMyAdmin runs at `http://localhost:8092/`.

### Installation video

[![GegoK12 installation video](public/images/gegok12_cover.jpg)](https://www.youtube.com/watch?v=dh1DuLLP-Xk)

---

## Running the tests

```bash
php artisan test
```

---

## Plugins

Plugins are Composer packages that hook into defined extension points: sidebar menus, dashboard widgets, profile tabs, page content and the login page. Install them from **Site Admin → Plugin Management** by uploading a zip or giving a git URL. To build your own, run `php artisan gegok12:newPlugin` and read [docs/PLUGIN_ARCHITECTURE.md](docs/PLUGIN_ARCHITECTURE.md).

---

## Support

- Bugs and questions: [open an issue](https://github.com/Gego-K12/gegok12/issues)
- Professional support, implementation help, premium modules and custom module development: [gegok12.com](https://gegok12.com)

## Contributing

Issues and pull requests are welcome. If GegoK12 helps you, please star the repository.

## License

GegoK12 is open-source software licensed under the [MIT license](LICENSE).
