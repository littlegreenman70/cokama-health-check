# Cokama Health Check

Free, read-only WordPress health check plugin for [wordpress.org](https://wordpress.org/plugins/cokama-health-check/). Built on [`cokama-tools-core`](https://github.com/littlegreenman70/cokama-tools-core).

## Requirements

- WordPress 6.5+
- PHP 7.4+
- Composer (development)

## Local development

```bash
composer install
ln -sfn "$(pwd)" /opt/homebrew/var/www/www.iworks.new/wp-content/plugins/cokama-health-check
wp plugin activate cokama-health-check --path=/opt/homebrew/var/www/www.iworks.new
```

Core is resolved from the local path `../cokama-tools-core` in development and from the public GitHub VCS repo `littlegreenman70/cokama-tools-core` in CI.

```bash
composer lint
composer analyse
composer test:unit
bin/install-wp-tests.sh cokama_tests_hc root '' 127.0.0.1 latest
composer test:integration
composer build
```

## WP-CLI

```bash
wp cokama-health run
wp cokama-health run --format=json
```

## License

GPL-2.0-or-later
