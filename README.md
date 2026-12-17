# laravel-db-backup

[![tests](https://github.com/vishalbhaidpatel20-arch/laravel-db-backup/actions/workflows/tests.yml/badge.svg)](https://github.com/vishalbhaidpatel20-arch/laravel-db-backup/actions/workflows/tests.yml)
![PHP 8.3+](https://img.shields.io/badge/PHP-8.3%2B-777bb4)
![Laravel 13](https://img.shields.io/badge/Laravel-13-ff2d20)
[![License: MIT](https://img.shields.io/badge/license-MIT-green)](LICENSE)

Gzipped MySQL/MariaDB backups for Laravel, with a run history and a dashboard.

- One Artisan command: `php artisan db:backup`
- A dashboard to back up now, retry, download and delete
- Old backups are pruned automatically
- The database password never appears on the command line

![The backup dashboard](docs/dashboard.png)

## Requirements

- PHP 8.3 or newer, with the `zlib` extension
- Laravel 13
- MySQL or MariaDB
- `mysqldump` on the server (set `DB_BACKUP_MYSQLDUMP` to its full path if it is not on `PATH`)

## Installation and usage

```bash
composer config repositories.db-backup git https://github.com/vishalbhaidpatel20-arch/laravel-db-backup.git
composer require vishalbhaidpatel20-arch/db-backup
php artisan migrate
php artisan db:backup                                      # --path=DIR to write elsewhere
php artisan queue:work db-backup --queue=backups --timeout=960   # for "Back up now" on the dashboard
```

Settings: `php artisan vendor:publish --tag=db-backup-config`, then edit `config/db-backup.php`.

Schedule it in the app:

```php
Schedule::command('db:backup')->dailyAt(config('db-backup.schedule.daily_at'));
```

## Dashboard

`/db-backup`: counts by status, history, back up now, retry, download, delete. There is no restore.

It is open only in the `local` environment until the app says who may see it:

```php
Gate::define('viewDbBackup', fn ($user) => $user->isAdmin());
```

Add `auth` to `dashboard.middleware` so guests are sent to the login page. A backup holds all your data:
keep `path` outside `public/` and use HTTPS.

## Restore

```bash
gunzip -c FILE.sql.gz | mysql -u USER -p DBNAME
```

## Testing

```bash
composer install
composer test
composer lint
```

## Changelog

See [CHANGELOG.md](CHANGELOG.md).

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md).

## Security

See [SECURITY.md](SECURITY.md).

## License

[MIT](LICENSE). Anyone may use, change and share this package, including in commercial projects.
