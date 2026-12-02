# Personal website

Source of [www.danielmichalski.com](https://www.danielmichalski.com/): a static page built with Bootstrap 4, jQuery
and a few animation libraries, with a small PHP endpoint for the contact form. There is no build step.

[![Publish Website](https://github.com/DanielMichalski/personal-portfolio-website/actions/workflows/publish-to-ovh.yml/badge.svg)](https://github.com/DanielMichalski/personal-portfolio-website/actions/workflows/publish-to-ovh.yml)

## Structure

| Path | Content |
|------|---------|
| `www/index.html` | The whole page |
| `www/scss/`, `css-src/` | Theme sources and the readable compiled stylesheets |
| `www/css/*.min.css` | Minified copies of `css-src/`, built with `python3 tools/minify_css.py` (CI checks they are current) |
| `www/css/fixes.css` | Cookie consent and form additions |
| `www/js/` | Libraries and their setup; `consent/` and `contact/` are the site's own scripts |
| `www/fonts/poppins/` | Poppins (SIL Open Font License), served from this site so that no data goes to Google Fonts |
| `www/php/` | Contact form (reCAPTCHA v3 and `mail()`) |
| `www/.htaccess` | Redirects, security headers, caching |
| `tests/` | Contact form tests |

Bump `?v=` in `index.html` after changing a script or a stylesheet that has it.

## Running locally

Requires [Docker](https://www.docker.com/products/docker-desktop).

```bash
cp www/php/config.example.php www/php/config.php
```

Put a reCAPTCHA v3 secret into `config.php`. The key pair must allow the `localhost` domain, and its site key
goes into `data-recaptcha-key` in `index.html`.

```bash
docker compose up -d --build
```

The website runs on [localhost](http://localhost/), sent mail shows up in [Mailpit](http://localhost:8025/).

## Tests

```bash
php tests/contact_test.php
```

## Deployment

A push to `master` runs the tests and uploads `www/` to OVH over SFTP. Pull requests only run the tests.

`.github/scripts/deploy.sh` uploads every file and deletes only those listed in `.github/deploy-remove.txt`,
so add a file there when you remove it from `www/`. The server key is pinned in `.github/ovh_known_hosts`. If OVH
moves the hosting to another cluster or changes the key, update that file and the host name in the script.

`deploy.sh --check` logs in and lists the remote directory without changing anything.

GitHub Actions secrets:

| Secret | Value |
|--------|-------|
| `FTP_SERVER`, `FTP_USERNAME`, `FTP_PASSWORD` | SFTP access of the main OVH hosting user |
| `RECAPTCHA_SECRET` | reCAPTCHA v3 secret key |
| `MAIL_RECIPIENT` | Address that receives form messages |

The deployment writes `www/php/config.php` from the last two. Never commit that file.

The public site key lives in `index.html`. Replace it together with `RECAPTCHA_SECRET`.
