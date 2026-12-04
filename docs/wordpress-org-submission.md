# WordPress.org Plugin Directory Submission Checklist

Curtain Call passes the official **WordPress Plugin Check (PCP)** tool with **0 errors**. Complete the short checklist below right before uploading your first submission to [wordpress.org/plugins/developers/add/](https://wordpress.org/plugins/developers/add/).

---

## 1. Pick your final WordPress.org slug & match Text Domain

WordPress.org assigns a lowercase, hyphenated plugin slug derived from `Plugin Name` and does **not** allow `wp` in new plugin slugs (`trademarked_term`).

- **Display name:** Already updated to `Curtain Call` in `CurtainCall.php` and `readme.txt`.
- **When submitting to WordPress.org** (e.g., slug `curtain-call` or `curtain-call-theatre`):
  1. Update `Text Domain:` in `CurtainCall.php` and all `'curtain-call-wp'` literals to match the approved WordPress.org slug.
  2. Update `ZIP_DIR_NAME` in `scripts/build.sh` to match the approved slug.
  3. Update `Contributors:` in `readme.txt` to your exact WordPress.org profile username (currently `joelhaker`).

> **Why kept as `CurtainCallWP` / `curtain-call-wp` for now:** Preserves seamless updates on existing sites until you're ready to submit to the directory.

---

## 2. Bump version & verify the release ZIP

1. Keep the release version identical across three files:
   - `CurtainCall.php` (`Version:` header **and** `CCWP_PLUGIN_VERSION`)
   - `readme.txt` (`Stable tag:` + `== Changelog ==`)
   - `package.json` (`"version"`)
2. Run quality checks and build the ZIP:
   ```bash
   composer lint && composer guard && npm run checkcode
   bash scripts/build.sh 0.8.0
   ```
3. Run official **WordPress Plugin Check (PCP)** on the built ZIP inside Docker (adjusting the folder name to your target slug):
   ```bash
   docker compose exec -T wpsite.test bash -lc '
     mkdir -p /tmp/pcp-zip && rm -rf /tmp/pcp-zip/* /var/www/html/wp-content/plugins/curtain-call
     unzip -q /var/www/html/wp-content/plugins/CurtainCallWP/curtaincallwp-0.8.0.zip -d /tmp/pcp-zip
     mv /tmp/pcp-zip/CurtainCallWP /var/www/html/wp-content/plugins/curtain-call
     wp --allow-root plugin check curtain-call --exclude-directories=vendor --format=table
     rm -rf /var/www/html/wp-content/plugins/curtain-call /tmp/pcp-zip
   '
   ```
4. Restore local dev tools after building:
   ```bash
   composer install
   ```

---

## 3. Prepare WordPress.org SVN directory assets

Once WordPress.org approves the plugin and grants SVN access, place visual assets in the SVN `/assets/` folder (outside `/trunk/`):

| Asset | Filename(s) | Required Size |
|---|---|---|
| **Plugin icon** | `icon-256x256.png`, `icon-128x128.png` (or `icon.svg`) | 256×256 px & 128×128 px |
| **Plugin banner** | `banner-1544x500.png`, `banner-772x250.png` | 1544×500 px & 772×250 px |
| **Screenshots** | `screenshot-1.png` through `screenshot-5.png` | Matches the 5 captions in `readme.txt` |

### Screenshot checklist (matches `readme.txt`)

1. `screenshot-1.png` — Productions archive (Now Showing, Upcoming Shows, Production History).
2. `screenshot-2.png` — Single Production page (poster, show dates, Get Tickets, Cast & Crew).
3. `screenshot-3.png` — Cast & Crew alphabetical directory with A–Z navigation.
4. `screenshot-4.png` — Single Cast & Crew profile with bio, social links, and credits.
5. `screenshot-5.png` — Top-level **Curtain Call WP** settings page (Headings & URLs, Colors, Custom CSS).

---

## 4. License & third-party compliance (verified)

- **Plugin license:** MIT (`LICENSE` + `License: MIT` in `CurtainCall.php` and `readme.txt`) — GPLv2+ compatible and accepted by WordPress.org.
- **No external CDN calls:** All JS, CSS, and Font Awesome Free `.woff2` fonts are bundled locally.
- **Third-party disclosures:** Font Awesome Free (CC BY 4.0 / SIL OFL 1.1 / MIT), Illuminate Collections (MIT), and Carbon (MIT) are documented in `readme.txt`, and `composer.json` ships alongside `vendor/`.
- **Source code:** Uncompiled TypeScript/React/PostCSS source under `resources/` is linked publicly on GitHub in `readme.txt`.
