# Contributing to Coq Plus

We welcome bug reports, documentation improvements, translations, tests and focused code contributions.

## Getting started

1. Read the README and roadmap.
2. Search existing issues before opening a new one.
3. For substantial changes, discuss the proposal in an issue first.
4. Fork the repository and create a branch from `main`.
5. Install dependencies using the README instructions.

## Development standards

Follow existing Laravel, Inertia, React and TypeScript conventions. Keep changes focused, use descriptive names and reuse existing components. Add or update Pest tests for business logic, especially payments, returns, customer balances and route reconciliation. Avoid unrelated dependency upgrades and formatting changes.

Run `composer run test`, `npm run lint:check`, `npm run format:check` and `npm run types:check` before submitting a pull request.

## Pull requests

Explain the problem, solution, test results and any migration or compatibility implications. Include sanitized screenshots for UI changes. Disclose known limitations. Never include customer records, credentials, production dumps or private configuration. Use synthetic fixtures.

## Bug reports

Include the affected version or commit, environment, reproduction steps, expected and actual results, and sanitized logs. Never post confidential data.

## Security

Report suspected vulnerabilities privately to contact@naomedia.ma rather than opening a public issue. Do not test against production systems without authorization.

## Licensing and conduct

Submit only work you have the right to contribute under the repository license. Keep discussion respectful, constructive and focused on the project.
