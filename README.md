# Coq Plus

A business management application for poultry distribution and small-to-medium distribution businesses, with a focus on Moroccan operational workflows.

## Overview

Coq Plus is intended to centralize order processing, delivery and financial workflows that otherwise require multiple spreadsheets or paper records. The project is maintained by NAOMEDIA in Morocco.

## Business workflows

- Customer orders and delivery notes (bons de livraison).
- Invoices, payments and partial payments across payment methods.
- Customer account balances and payment ledger.
- Product returns and delivery-route reconciliation.

## Technology

Laravel 13, PHP, Inertia 3, React 19, TypeScript, Tailwind CSS 4, Vite 8 and Pest. The example environment uses SQLite and French as the default locale.

## Local installation

Use PHP 8.4 or newer compatible with the locked dependencies, Composer 2, Node.js 22.12+ (or a compatible newer LTS), npm, and the PHP extensions required by Composer and SQLite.

```bash
git clone https://github.com/nawfale111/coq-plus.git
cd coq-plus
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
npm install
npm run build
composer run dev
```

Open http://localhost:8000 if the development server uses its default port. Follow the application's account setup flow; do not use real customer data in local demonstrations. The commands above are based on the repository manifests and have not been independently executed against a clean checkout.

## Quality checks

```bash
composer run test
npm run lint:check
npm run format:check
npm run types:check
```

## Screenshots and demo

A sanitized demonstration and screenshots are planned. No production customer information should be published.

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md) and the [roadmap](ROADMAP.md). Report reproducible bugs and suggest improvements through [GitHub Issues](https://github.com/nawfale111/coq-plus/issues).

## Project status and impact

Coq Plus addresses practical distribution workflows in Morocco. Public adoption metrics and independently verified deployment counts are not currently published. See [project impact](docs/IMPACT.md) for the project's intended benefits and evidence policy.

## Maintainer

NAOMEDIA — https://naomedia.ma — contact@naomedia.ma

## License

See [LICENSE](LICENSE) for the project's license.
