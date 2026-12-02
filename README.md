# Banner for ESPA

Show the mandatory **ESPA / EU co-financing banners** on a WordPress site — accessible (WCAG 2.2 AA), multilingual (WPML, Polylang) and linked to files from the Media Library.

[![License: GPL v2+](https://img.shields.io/badge/License-GPLv2%2B-blue.svg)](LICENSE)
![WordPress 6.2+](https://img.shields.io/badge/WordPress-6.2%2B-21759b.svg)
![PHP 7.4+](https://img.shields.io/badge/PHP-7.4%2B-777bb4.svg)

Businesses funded by ESPA (ΕΣΠΑ, the Greek Partnership Agreement for EU funds) must display the programme's publicity banner on their website, usually linked to a PDF that describes the funded project. This plugin adds it as a small floating box, without code and without other plugins.

> 🇬🇷 **Banner για το ΕΣΠΑ**: πρόσθετο WordPress που εμφανίζει τα υποχρεωτικά banner ΕΣΠΑ στην ιστοσελίδα σας: πολλά banner μαζί, σύνδεσμος σε αρχείο από τη Βιβλιοθήκη πολυμέσων ή σε URL, προσβασιμότητα WCAG 2.2 AA και υποστήριξη WPML / Polylang. Περιλαμβάνει ελληνική μετάφραση.

## Features

- **Multiple banners**, stacked vertically in the order you choose.
- **Link per banner**: a file from the Media Library (e.g. the project PDF) or any URL.
- **8 positions**: corners, middle left/right, top/bottom center.
- **Cookie banner friendly**: default z-index 9990 keeps it below consent banners such as Complianz (configurable).
- **WCAG 2.2 AA**: required alternative text, keyboard-operable close button (also <kbd>Esc</kbd>), visible focus, 24×24 px minimum target, file type/size and "opens in a new tab" announced to screen readers, forced-colors support, reflow at 320 px, and scroll padding so the banner never hides the focused element.
- **Mobile**: separate maximum width for phones; the whole stack always fits in the viewport.
- **Multilingual**: translation ready (Greek included); WPML and Polylang — per-language banners and translatable alt text / URLs.
- **Cache friendly & cookie free**: the "closed" state lives in `sessionStorage` / `localStorage`.
- **Shortcode** `[espa_banner]` to show the banners inside content.
- **Lightweight**: vanilla JS, assets load only where the banner is shown, no external requests.

## Installation

**From WordPress.org** (once published): *Plugins → Add New* → search for "Banner for ESPA".

**From GitHub**: download `banner-for-espa-x.y.z.zip` from the [latest release](https://github.com/cosmokrator/espa-banner/releases/latest) and upload it in *Plugins → Add New → Upload Plugin*.

Then go to **Settings → Banner for ESPA**.

### Upgrading from 0.1

Version 0.1 was called "ESPA Banner" and needed Redux Framework. Install Banner for ESPA next to it and activate it: the old image, link and position are imported automatically. Then deactivate and delete the old plugin, and Redux if nothing else uses it.

## For developers

### Filter

```php
// Hide the floating banner on the checkout page.
add_filter( 'espa_banner_show_floating', function ( $show, $settings ) {
	return $show && ! is_page( 'checkout' );
}, 10, 2 );
```

### Coding standards

```bash
composer install
composer lint        # PHP_CodeSniffer with WordPress Coding Standards
```

### Building a release zip

```bash
php bin/build-zip.php   # creates dist/banner-for-espa-<version>.zip
```

The zip contains only the files WordPress needs (see `.distignore`).

### Publishing a release

1. Update the version in `banner-for-espa.php` (header and `ESPA_BANNER_VERSION`) and `Stable tag` in `readme.txt`, and add a changelog entry.
2. Commit, then tag and push in one go: `git tag v1.0.2 && git push origin main v1.0.2`.
3. The **Release** workflow builds the zip, attaches it to a new GitHub release and deploys the same files to WordPress.org (trunk, `tags/<version>` and the listing assets).

The workflow stops if the tag, the plugin header, `ESPA_BANNER_VERSION` and `Stable tag` don't all match.

### Deploying to WordPress.org

Deployment uses [10up/action-wordpress-plugin-deploy](https://github.com/10up/action-wordpress-plugin-deploy) and [10up/action-wordpress-plugin-asset-update](https://github.com/10up/action-wordpress-plugin-asset-update). Both only run once these two repository secrets exist (GitHub → **Settings → Secrets and variables → Actions → New repository secret**):

| Secret | Value |
|---|---|
| `SVN_USERNAME` | The WordPress.org username that owns the plugin (`perfectpixel`). |
| `SVN_PASSWORD` | The **SVN password** from WordPress.org → *Edit Profile → Account & Security → SVN Credentials*. It is not the login password. |

Add them only after the plugin is approved, because the SVN repository doesn't exist before that.

- **New version:** push a `v*` tag (see above).
- **Readme or listing images only:** push the change to `main`. The **WordPress.org readme and assets** workflow updates `readme.txt` and `.wordpress-org/` on WordPress.org without a new release. It can also be run by hand from the Actions tab.

`.wordpress-org/` holds the icon, banners and screenshots; files ending in `-el` are shown on the Greek WordPress.org.

### Translations

Source strings are in English. `languages/banner-for-espa.pot` is the template and `languages/banner-for-espa-el.po/.mo` the Greek translation. The Greek text of the WordPress.org readme is in `docs/readme-el.txt`, ready for translate.wordpress.org. Once the plugin is on WordPress.org, translations can also be contributed at translate.wordpress.org.

## Support the project

Banner for ESPA is free and open source. If it saves you time, you can [buy me a coffee ☕](https://ko-fi.com/i2i6ud3o).

## License

[GPL-2.0-or-later](LICENSE) © Sotirios Boutris
