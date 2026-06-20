# Publishing the ScreenshotFreeAPI PHP SDK to Packagist

Step-by-step guide for releasing and maintaining the `screenshotfreeapi/screenshotfreeapi-php` package on [Packagist.org](https://packagist.org).

---

## Prerequisites

1. **Packagist account** — sign up at [packagist.org/register](https://packagist.org/register).
2. **GitHub repository** — the package must be hosted on GitHub (or another VCS Packagist supports).
   - Recommended repo name: `screenshotfreeapi/screenshotfreeapi-php`
3. **`composer.json` is valid** — run `composer validate` before pushing.
4. **Git installed** on your local machine.
5. **Packagist API token** — generate one at [packagist.org/profile](https://packagist.org/profile/) under *API Token*.

---

## Step 1 — Prepare the Repository

Ensure `composer.json` has the correct `name` field:

```json
{
    "name": "screenshotfreeapi/screenshotfreeapi-php",
    ...
}
```

Validate the manifest:

```bash
cd sdks/php
composer validate --strict
```

Push all code to GitHub:

```bash
git add sdks/php
git commit -m "feat: add PHP SDK v1.0.0"
git push origin main
```

---

## Step 2 — Tag a Release

Packagist uses Git tags for version resolution. Follow [Semantic Versioning](https://semver.org/).

```bash
# Tag locally
git tag v1.0.0

# Push the tag to GitHub
git push origin v1.0.0
```

Verify the tag appears on GitHub under **Releases → Tags**.

---

## Step 3 — Submit to Packagist

1. Log in to [packagist.org](https://packagist.org).
2. Click the **Submit** button in the top navigation.
3. Paste the GitHub repository URL, e.g.:
   ```
   https://github.com/chinkauchenna2021/screenshotfreeapi-php
   ```
4. Click **Check** — Packagist will validate the `composer.json`.
5. Click **Submit** — the package is now live at `https://packagist.org/packages/screenshotfreeapi/screenshotfreeapi-php`.

---

## Step 4 — Set Up the Auto-Update Webhook (GitHub → Packagist)

Without this webhook, Packagist will not know about new tags. Set it up once.

### Via GitHub UI

1. Go to your repository on GitHub.
2. Navigate to **Settings → Webhooks → Add webhook**.
3. Fill in the fields:
   - **Payload URL**: `https://packagist.org/api/github`
   - **Content type**: `application/json`
   - **Secret**: *(leave blank — Packagist does not use GitHub webhook secrets)*
   - **Which events?**: Just the **push** event is sufficient.
4. Click **Add webhook**.

### Via GitHub API (scripted)

```bash
curl -X POST \
  -H "Authorization: Bearer $GITHUB_TOKEN" \
  -H "Content-Type: application/json" \
  https://api.github.com/repos/screenshotfreeapi/screenshotfreeapi-php/hooks \
  -d '{
    "name": "web",
    "active": true,
    "events": ["push"],
    "config": {
      "url": "https://packagist.org/api/github",
      "content_type": "json"
    }
  }'
```

---

## Step 5 — Trigger a Manual Update (optional)

If you need Packagist to re-crawl the repository immediately (without waiting for a push):

```bash
curl -X POST \
  "https://packagist.org/api/update-package?username=screenshotfreeapi&apiToken=YOUR_PACKAGIST_API_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"repository":{"url":"https://github.com/chinkauchenna2021/screenshotfreeapi-php"}}'
```

You can also trigger this from the **Packagist package page** by clicking **Force Update**.

---

## Step 6 — Verify the Package is Installable

In a fresh directory:

```bash
mkdir test-sdk && cd test-sdk
composer init --no-interaction
composer require screenshotfreeapi/screenshotfreeapi-php:^1.0
```

Confirm the package installs and autoloads:

```php
<?php
require 'vendor/autoload.php';

$client = new \ScreenshotFreeAPI\ScreenshotFreeAPIClient('sfa_test');
var_dump($client->health());
```

---

## Step 7 — Releasing Future Versions

### Patch release (bug fix: 1.0.0 → 1.0.1)

```bash
git tag v1.0.1
git push origin v1.0.1
```

### Minor release (new feature, backwards-compatible: 1.0.0 → 1.1.0)

```bash
git tag v1.1.0
git push origin v1.1.0
```

### Major release (breaking changes: 1.x → 2.0.0)

Update `composer.json` if required, tag, and update docs to mention the breaking change:

```bash
git tag v2.0.0
git push origin v2.0.0
```

Packagist picks up every new tag automatically (via the GitHub webhook from Step 4).

---

## Step 8 — GitHub Actions: Auto-Tag on Version Bump

This workflow tags a new release automatically whenever `composer.json`'s `version` field is bumped on the `main` branch.

Create `.github/workflows/release.yml` in the repository root:

```yaml
name: Release

on:
  push:
    branches: [main]

jobs:
  tag-release:
    name: Create Git tag from composer.json version
    runs-on: ubuntu-latest

    steps:
      - name: Checkout
        uses: actions/checkout@v4
        with:
          fetch-depth: 0

      - name: Read version from composer.json
        id: version
        run: |
          VERSION=$(jq -r '.version // empty' sdks/php/composer.json)
          echo "VERSION=$VERSION" >> "$GITHUB_OUTPUT"

      - name: Check if tag already exists
        id: tag_check
        run: |
          if git rev-parse "v${{ steps.version.outputs.VERSION }}" >/dev/null 2>&1; then
            echo "EXISTS=true" >> "$GITHUB_OUTPUT"
          else
            echo "EXISTS=false" >> "$GITHUB_OUTPUT"
          fi

      - name: Create and push tag
        if: steps.version.outputs.VERSION != '' && steps.tag_check.outputs.EXISTS == 'false'
        run: |
          git config user.name  "github-actions[bot]"
          git config user.email "github-actions[bot]@users.noreply.github.com"
          git tag "v${{ steps.version.outputs.VERSION }}"
          git push origin "v${{ steps.version.outputs.VERSION }}"
```

To use this workflow, add a `version` field to `composer.json`:

```json
{
    "name": "screenshotfreeapi/screenshotfreeapi-php",
    "version": "1.0.0",
    ...
}
```

Bump the version in `composer.json`, commit, and push — the workflow handles tagging.

---

## Step 9 — Packagist API Token Management

| Action | Where |
|--------|-------|
| Generate token | [packagist.org/profile](https://packagist.org/profile/) → *API Token* |
| Store securely | GitHub repo → **Settings → Secrets → Actions** → `PACKAGIST_API_TOKEN` |
| Rotate token | Delete old token on Packagist profile, generate new one, update GitHub secret |
| Revoke access | Delete the token on the Packagist profile page |

Never commit the Packagist API token to version control.

---

## Troubleshooting

### "Package not found" after Submit

- Ensure the `name` in `composer.json` exactly matches the Packagist package name (`screenshotfreeapi/screenshotfreeapi-php`).
- Run `composer validate` — any errors will prevent indexing.
- Check the **Crawl log** on the Packagist package page for specific errors.

### New tag not appearing on Packagist

- Confirm the GitHub webhook in **Settings → Webhooks** shows recent deliveries with a 200 response.
- Trigger a manual update (Step 5) as a fallback.
- Verify the tag was pushed: `git ls-remote --tags origin`.

### `composer require` resolves an old version

- Composer respects stability constraints. If your `minimum-stability` is `stable`, ensure the tag matches `X.Y.Z` (no pre-release suffix).
- Run `composer clear-cache` and try again.
- Use `composer require screenshotfreeapi/screenshotfreeapi-php:^1.0 --prefer-stable` to be explicit.

### cURL extension missing

```bash
php -m | grep curl
```

If absent, install it:

```bash
# Debian / Ubuntu
sudo apt-get install php8.x-curl

# macOS (Homebrew)
brew install php
```

### Tests fail locally

```bash
cd sdks/php
composer install
./vendor/bin/phpunit tests/ --testdox
```

All 21 test cases should pass. No network calls are made — `HttpClient` is mocked in every test.
