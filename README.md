# Core Pilates Studio: class booking

Online booking for **Core Pilates Studio**, a Reformer Pilates studio in Ferizaj, Kosovo.
A real client project, live at **[corepilatesks.com](https://corepilatesks.com)**.

Clients book a class in three steps, with no account and no online payment (they pay
at the studio). The studio owners run everything from a small admin panel.

![Booking page](docs/screenshots/booking-desktop.png)

<p>
  <img src="docs/screenshots/booking-mobile.png" alt="Choosing a day and class on a phone" width="300">
  &nbsp;
  <img src="docs/screenshots/studio-gallery.png" alt="Studio photo gallery" width="470">
</p>

## What it does

**For clients** (public page, in Albanian)
- Pick a package: a single session (15€), or a monthly plan of 2× a week (Tue/Thu, 80€) or 3× a week (Mon/Wed/Fri, 100€).
- See only classes that still have free spots, up to 7 days ahead, with the instructor and spots left.
- Book with first name, last name and phone. They get a private confirmation link.
- A studio photo gallery with a full-screen viewer (keyboard and swipe).

**For the studio** (admin panel)
- The week at a glance: every day with how full it is, plus a list of new bookings.
- Daily view: each class with who is coming, cancellations (including late ones) and who cancelled.
- Add bookings for clients who call. Cancel or delete bookings.
- Monthly packages: waiting for payment, ending soon, ended, active, cancelled. Mark as paid, renew for a month.
- Edit the weekly schedule, instructors and prices, without touching code.

![Admin: daily schedule](docs/screenshots/admin-dashboard.png)
![Admin: monthly packages](docs/screenshots/admin-memberships.png)

## How it's built

| | |
|---|---|
| Backend | Laravel 12, PHP 8.5, MySQL 8.4 |
| Frontend | Blade, Tailwind CSS 4, Alpine.js, Vite |
| Hosting | Docker image (Nginx + PHP-FPM) on Railway, custom domain with HTTPS |
| CI/CD | GitHub Actions: code style and tests on every pull request, automatic deploy on merge, then a live-site check |
| Tests | 168 PHPUnit feature and unit tests |

Some decisions worth mentioning:

- **No overbooking.** Classes come from a weekly schedule and are calculated on the fly, not stored.
  Each booking locks that class (`SELECT … FOR UPDATE`) inside a transaction, so two people
  can't take the last spot at the same time. Monthly members hold their spot in every class of the month.
- **Business rules in services, not controllers.** `ScheduleService` (which classes exist and how full
  they are) and `BookingService` (booking, monthly packages, renewals, cancellations), both covered by tests.
- **No client accounts, still private.** Confirmation pages use a random 32-character token instead
  of an id. Phone numbers are normalised to one format (+383…).
- **Spam protection without a captcha.** A hidden honeypot field, an encrypted form timer and rate limits per IP.
- **Security.** Content Security Policy and Permissions-Policy headers, trusted hosts and proxies,
  admin login limited per account and per IP, secure cookies, and destructive database commands
  blocked in production.
- **One address.** `www` and the old hosting address redirect to the real domain, keeping the path.
- **Backups.** The hosting plan has no database backups, so the app has its own: a token-protected
  export that a private repository downloads, encrypts (AES-256) and keeps for 30 days every night,
  plus a tested `backup:restore` command.
- **Albanian everywhere.** Dates, error pages (404, 419, 429, 500, 503) and validation messages.

Deployment, domain and backup details: [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md).

## Run it locally

Needs Docker. Uses [Laravel Sail](https://laravel.com/docs/sail).

```bash
cp .env.example .env
docker run --rm -v "$(pwd):/var/www/html" -w /var/www/html laravelsail/php84-composer:latest composer install
./vendor/bin/sail up -d
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate --seed
./vendor/bin/sail npm install
./vendor/bin/sail npm run dev
```

Open http://localhost. The admin panel is at http://localhost/admin
(local login: `admin@example.com` / `password`, created only in the local environment).

Real admin accounts are created on the server with `php artisan admin:create`, so no real
passwords are ever in the code.

```bash
./vendor/bin/sail artisan test   # run the tests
./vendor/bin/sail pint           # fix code style
```

## License

© 2026 Erza Koxha. All rights reserved. This code is shown as a portfolio piece and may not
be copied, used or distributed without permission. The Core Pilates name, logo and studio
photos belong to Core Pilates Studio.

---

Built by [Erza Koxha](https://github.com/ErzaKo) for Core Pilates Studio, Ferizaj.
