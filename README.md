# Symfony Toolbar – GitHub Actions

Symfony Web Debug Toolbar / Profiler panel that shows whether GitHub Actions workflows are running for your repository.

Works with any Symfony 6.4 / 7 / 8 app (including Shopware 6 based on Symfony). Dev-only by design.

## Features

- Toolbar item next to the Symfony version panel
- Color status: green (success), yellow (running), red (failure/error), default/normal (idle/neutral)
- Live polling while the page stays open (default every 10 seconds)
- Profiler panel with latest / active workflow details
- Short response cache to avoid hammering the GitHub API

## Requirements

- PHP 8.2+
- Symfony `^6.4 || ^7.0 || ^8.0` with WebProfilerBundle (dev)
- GitHub token with `actions:read` (`repo` scope needed for private repositories)

## Installation

```bash
composer require --dev barbieswimcrew/symfony-toolbar-github-actions
```

The package is on [Packagist](https://packagist.org/packages/barbieswimcrew/symfony-toolbar-github-actions). New Git tags are picked up automatically via the GitHub Packagist hook (`push` → `https://packagist.org/api/github`).

Register the bundle in `config/bundles.php`:

```php
Barbieswimcrew\GithubActionsToolbar\GithubActionsToolbarBundle::class => ['dev' => true],
```

Import routes (dev only), e.g. `config/routes/dev/github_actions_toolbar.yaml`:

```yaml
github_actions_toolbar:
    resource: '@GithubActionsToolbarBundle/src/Resources/config/routes.yaml'
```

Or with Symfony’s `when@dev` pattern:

```yaml
when@dev:
    github_actions_toolbar:
        resource: '@GithubActionsToolbarBundle/src/Resources/config/routes.yaml'
```

## Configuration

`config/packages/dev/github_actions_toolbar.yaml` (or `when@dev` in a shared file):

```yaml
github_actions_toolbar:
    enabled: true
    repository: '%env(GITHUB_ACTIONS_REPOSITORY)%'
    token: '%env(GITHUB_TOKEN)%'
    cache_ttl: 10
    per_page: 15
    poll_interval: 10
```

`.env` / `.env.local`:

```dotenv
GITHUB_ACTIONS_REPOSITORY=owner/repo
GITHUB_TOKEN=ghp_your_token_here
```

| Option | Default | Description |
|--------|---------|-------------|
| `enabled` | `true` | Enable/disable the collector |
| `repository` | `null` | GitHub repo as `owner/name` |
| `token` | `null` | GitHub PAT / fine-grained token |
| `cache_ttl` | `30` | Seconds to cache API responses |
| `per_page` | `15` | Recent workflow runs to fetch |
| `poll_interval` | `10` | Live toolbar poll interval (`0` disables polling) |

## Usage

1. Run your app with `APP_ENV=dev` and the Web Debug Toolbar enabled.
2. Open any HTML page.
3. Find the **Actions** item left of the Symfony panel.
4. Hover for details, or open the profiler panel **GitHub Actions**.

Live updates hit `GET /_wdt/github-actions/status` (excluded from the AJAX counter via `/_wdt`).

## Development

```bash
composer install
composer test
```

## Releases

Versions come from Git tags (`vX.Y.Z`), not from a `version` field in `composer.json`.

Packagist is updated on every `git push` through the GitHub webhook described in [How to update packages](https://packagist.org/about#how-to-update-packages). A fallback workflow also pings Packagist when the repository secret `PACKAGIST_TOKEN` is set (API token from [your Packagist profile](https://packagist.org/profile/)).

## License

MIT
