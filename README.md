<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## Contact bridge

This application receives contact form submissions from approved websites and forwards them through SMTP to one server-side inbox. The sender's email is set as `Reply-To`, and the website origin is included in the email.

### Configure SMTP and approved websites

Copy `.env.example` to `.env`, generate an application key, then set the SMTP values supplied by your mail provider:

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.example.com
MAIL_PORT=587
MAIL_USERNAME=your-smtp-username
MAIL_PASSWORD=your-smtp-password
MAIL_SCHEME=tls
MAIL_FROM_ADDRESS=bridge@example.com
MAIL_FROM_NAME="Contact Bridge"

CONTACT_RATE_LIMIT=10
```

### Test email delivery

Send a synchronous SMTP test message any time with:

```bash
php artisan mail:test you@example.com
```

The command reads the mailer, SMTP host, port, username, password, encryption, and sender from the `MAIL_*` values in `.env`. It reports success only when the configured mail transport accepts the message. Use `--subject=` to customize the test subject.

Website origins and their recipients are managed in the admin dashboard under `/admin/sources`. The endpoint rejects requests with no `Origin` header, an inactive origin, or a recipient that does not match the origin's database record. This keeps routing out of environment variables and prevents a public form from redirecting mail to an arbitrary address.

### Submit a form

Send JSON to `POST https://your-bridge.example/api/contact` from an approved website. The field names match the supplied form:

```js
await fetch('https://your-bridge.example/api/contact', {
  method: 'POST',
  headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
  body: JSON.stringify({
    firstName: 'Adeleke',
    lastName: 'Igwe',
    email: 'Adeleke.Igwe@company.com',
    product: 'BothSign',
    recipient: 'sales@example.com',
    message: 'Tell us about your needs...'
  })
});
```

The bridge never accepts the origin from the request body, and recipient values are restricted to the server-side website registry. Configure the queue worker if `QUEUE_CONNECTION` is changed to an asynchronous driver.

### Admin

Run migrations and seed the three admin accounts with `php artisan migrate --seed`, then visit `/admin/login`. The seeded accounts are `admin@example.com` / `Admin@12345`, `operations@example.com` / `Operations@12345`, and `support@example.com` / `Support@12345`; change these credentials before production use.

Anyone can create a workspace from **Create an account** on the sign-in page. Each signup creates an isolated organization workspace, and its first account is the workspace administrator. Website sources, submissions, dashboard metrics, and team accounts are scoped to that workspace. Workspace admins can invite additional admins from **Users**; those one-time signup links expire after 24 hours. The sign-in page includes **Forgot password?**; reset links use the configured `MAIL_*` transport and expire according to the `users` password broker settings. Seeded accounts remain platform administrators with support access across workspaces.

### Production delivery and throttling

Contact emails are queued so SMTP latency does not slow down form submissions. Keep a worker running in production with `php artisan queue:work --tries=3 --timeout=45` (use Supervisor, Horizon, or your platform worker service). Public form requests are limited per IP and origin by `CONTACT_RATE_LIMIT` (default 10/minute), with an origin-wide ceiling of `CONTACT_ORIGIN_RATE_LIMIT` (default 60/minute). Use Redis for cache and queues when scaling beyond a single application instance. Run Laravel's scheduler every minute in production (`php artisan schedule:run` from cron) or use `php artisan schedule:work` locally; it removes generated submission PDFs after one hour.

### Per-website email templates

Open **Sources** in the admin workspace and select **Email template** for a website to customize its email subject, header label, heading, message, footer, and optional header background image. The same page lets you enable PDF generation and company email attachments for structured submissions. When enabled, submitters receive a signed PDF download URL that expires after 30 minutes; generated PDFs are removed after one hour. The configured brand logo appears in PDFs when it is a PNG or JPG. Run `php artisan storage:link` once in deployed environments so uploaded header images can be reached by email recipients.

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework. You can also check out [Laravel Learn](https://laravel.com/learn), where you will be guided through building a modern Laravel application.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
