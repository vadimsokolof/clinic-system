<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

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

## Clinic API (Mobile)

Auth:
- `POST /api/login` -> returns `token`
- `POST /api/logout`
- `GET /api/me`

Doctors:
- `GET /api/doctors`
- `GET /api/doctors/{id}`

Services:
- `GET /api/services`
- `GET /api/services/{id}`

Patients:
- `GET /api/patients`
- `POST /api/patients`
- `GET /api/patients/{id}`
- `PUT /api/patients/{id}`
- `DELETE /api/patients/{id}`

Appointments:
- `GET /api/appointments`
- `POST /api/appointments`
- `GET /api/appointments/{id}`
- `PUT /api/appointments/{id}`
- `DELETE /api/appointments/{id}`

Visits:
- `GET /api/visits`
- `POST /api/visits`
- `GET /api/visits/{id}`
- `PUT /api/visits/{id}`
- `DELETE /api/visits/{id}`

Use `Authorization: Bearer <token>` and `Accept: application/json`.

### Example Requests

Login:
```bash
curl -X POST http://localhost:8080/api/login \\
  -H "Accept: application/json" \\
  -H "Content-Type: application/json" \\
  -d '{"email":"admin@example.com","password":"<your-password>"}'
```

Get doctors:
```bash
curl http://localhost:8080/api/doctors \\
  -H "Accept: application/json" \\
  -H "Authorization: Bearer <token>"
```

Create patient:
```bash
curl -X POST http://localhost:8080/api/patients \\
  -H "Accept: application/json" \\
  -H "Content-Type: application/json" \\
  -H "Authorization: Bearer <token>" \\
  -d '{"last_name":"Ivanov","first_name":"Ivan","phone":"+79990001122"}'
```

Create appointment:
```bash
curl -X POST http://localhost:8080/api/appointments \\
  -H "Accept: application/json" \\
  -H "Content-Type: application/json" \\
  -H "Authorization: Bearer <token>" \\
  -d '{\"patient_id\":1,\"doctor_id\":1,\"service_id\":1,\"starts_at\":\"2026-02-10 10:00\",\"status\":\"scheduled\"}'
```

Create visit:
```bash
curl -X POST http://localhost:8080/api/visits \\
  -H "Accept: application/json" \\
  -H "Content-Type: application/json" \\
  -H "Authorization: Bearer <token>" \\
  -d '{\"patient_id\":1,\"doctor_id\":1,\"visited_at\":\"2026-02-10 11:00\",\"notes\":\"Follow-up\"}'
```

### Example Responses

Login response:
```json
{
  "token": "plain-token",
  "user": {
    "id": 1,
    "name": "Admin",
    "email": "admin@clinic.local",
    "role": "admin",
    "doctor_id": null
  }
}
```

Patient response:
```json
{
  "data": {
    "id": 1,
    "last_name": "Ivanov",
    "first_name": "Ivan",
    "middle_name": null,
    "phone": "+79990001122",
    "email": null,
    "birth_date": null,
    "source": null,
    "preferred_contact": null,
    "preferred_days": null,
    "preferred_time": null,
    "external_id": null,
    "consent_personal_data": false,
    "notes": null
  }
}
```

## SMS Placeholder

SMS sending is a stub. When a patient has `preferred_contact = sms` and `phone` set, the system will log SMS payloads to the application log. Integrate your SMS provider in:

- `app/Support/SmsSender.php`

## Production Docker Compose

Use:
- `docker-compose.prod.yml`
- `.env` (copy from `.env.prod.example`)

Steps:
1. `cp .env.prod.example .env` and edit values (especially `DB_PASSWORD`, `APP_URL`, mail settings)
2. Generate and set `APP_KEY` in `.env`:
   - `docker compose -f docker-compose.prod.yml run --rm app php artisan key:generate --show`
3. `docker compose -f docker-compose.prod.yml up -d --build`
4. `docker compose -f docker-compose.prod.yml exec app php artisan migrate --force`
5. Create an admin user:
   - `docker compose -f docker-compose.prod.yml exec app php artisan clinic:create-user admin@example.com Admin admin`
