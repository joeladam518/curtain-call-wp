=== Curtain Call ===
Contributors: joeladam518
Tags: theatre, theater, productions, cast, crew
Requires at least: 6.9
Tested up to: 7.1
Requires PHP: 8.3
Stable tag: 0.8.2
License: MIT
License URI: https://opensource.org/licenses/MIT

Showcase your theatre company's productions, cast, and crew — and link them together so visitors see who worked on every show.

== Description ==

**Curtain Call** helps theatre companies, performing arts groups, and live-event venues publish their **Productions** and **Cast & Crew** directories in WordPress and link them together with roles, credits, and billing order.

= Key Features =

* **Productions Directory:** Automatically organizes shows into **Now Showing**, **Upcoming Shows**, and **Production History** based on start and end dates, complete with posters, smart date ranges, show times, venues, Seasons taxonomy, and **Get Tickets** buttons.
* **Cast & Crew Directory:** Alphabetical A–Z directory with jump navigation, headshots, bios, titles, hometowns, fun facts, social links, and a complete list of linked production credits for every person.
* **Many-to-Many Credits:** Attach cast and crew members to productions with character names or crew positions, credit type (`cast` or `crew`), and custom billing order. One person can hold multiple credits on the same show.
* **Block Editor & Classic Editor Support:** Edit details and credits natively in Gutenberg (collapsible Curtain Call Workspace at the bottom of the editor with toolbar toggle) or in the Classic Editor via metaboxes.
* **Theme-Agnostic & Brandable:** Adapts automatically to both classic themes and modern WordPress block themes (light or dark). Customize page headings, URL slugs (e.g., `/gigs` or `/talent`), brand colors, and Custom CSS from the **Curtain Call** admin menu — or override templates in your theme.

= Source Code & Third-Party Libraries =

* **Source Code:** The uncompiled TypeScript, React, and PostCSS source files live in the `resources/` directory of the [Curtain Call GitHub repository](https://github.com/joeladam518/CurtainCallWP) and are compiled into `assets/` using `@wordpress/scripts` (`npm run build`).
* **Bundled Libraries:**
  * [Font Awesome Free](https://fontawesome.com/) — Icons: CC BY 4.0, Fonts: SIL OFL 1.1, Code: MIT. Loaded locally with zero external CDN calls.
  * [Illuminate Collections](https://github.com/illuminate/collections) & [Carbon](https://carbon.nesbot.com/) — MIT License.

== Installation ==

1. Upload the plugin files to the `/wp-content/plugins/CurtainCallWP` directory, or install the plugin through the WordPress Plugins screen directly.
2. Activate the plugin through the **Plugins** screen in WordPress.
3. Visit the **Curtain Call** menu in the WordPress admin sidebar to configure your default ticket URL, custom page headings, URL slugs, brand colors, and optional Custom CSS.
4. Create your first entries under **Productions** and **Cast and Crew**, then link cast and crew credits right inside the editor.

== Frequently Asked Questions ==

= Does Curtain Call work with block themes like Twenty Twenty-Five? =

Yes. Bundled frontend templates detect whether the active theme is a classic theme or a block theme and automatically render your theme's native header and footer, inherit typography and colors, and align with your theme's container width.

= Can I change the `/productions` and `/cast-and-crew` URLs and headings? =

Yes. Under **Curtain Call → Headings & URLs**, you can customize both the page heading and the URL slug for each directory (for example, **Gigs** at `/gigs` and **Talent** at `/talent`). Permalinks flush automatically when you save.

= Can I customize the look without editing theme files? =

Yes. Use the color pickers and syntax-highlighted **Custom CSS** editor under the **Curtain Call** admin menu to adjust brand colors or override `--ccwp-*` CSS custom properties.

= Can I override the frontend templates in my theme? =

Yes. Copy any of the bundled templates (`single-ccwp_production.php`, `archive-ccwp_production.php`, `single-ccwp_cast_and_crew.php`, `archive-ccwp_cast_and_crew.php`) into your classic theme or create matching templates in your block theme's Site Editor.

= What happens to my data if I deactivate or uninstall the plugin? =

Deactivating the plugin preserves all productions, cast & crew entries, credits, and settings. Uninstalling (deleting) the plugin removes its custom pivot table, posts, post meta, taxonomy terms, and options cleanly.

== Screenshots ==

1. Productions archive organized into Now Showing, Upcoming Shows, and Production History.
2. Single Production page with poster, show dates, Get Tickets button, and Cast & Crew credits.
3. Cast & Crew alphabetical directory with A–Z jump navigation.
4. Single Cast & Crew profile with headshot, bio, social links, and linked productions.
5. Curtain Call admin settings page with Headings & URLs, brand color pickers, and Custom CSS editor.

== Changelog ==

= 0.8.2 =
* Fixed `[gallery]` shortcodes rendering raw `<style>` CSS text on single Production pages and prevented `wp_kses_post()` from stripping valid block/embed output in post content.
* Fixed `theContentWithoutGallery()` to properly strip `[gallery ...]` shortcodes with attributes and `core/gallery` blocks so production galleries don't render twice.
* Cached `getGallery()` per model instance so checking and rendering a production gallery only invokes `get_post_gallery()` once.

= 0.8.1 =
* Fixed Gutenberg Curtain Call Workspace scrolling so the panel acts as the sole containing scroll region without letting the editor canvas scroll past it or rendering a mid-page scrollbar.
* Styled untouched relationship row Save buttons as secondary until edited.

= 0.8.0 =
* Renamed plugin to **Curtain Call** (`curtain-call` text domain) while preserving the `CurtainCallWP` directory slug for seamless in-place updates.
* Overhauled the admin editor UX for both Gutenberg (unified bottom collapsible **Curtain Call Workspace** with Details + Cast & Crew / Productions tabs and toolbar toggle) and Classic Editor (Details above the editor, upgraded Relationships metabox, zero `wp-editor` leakage, and `wp-components` stylesheet support).
* Fixed duplicate pivot rows on Classic Editor save, atomic `Cast ↔ Crew` switching in the REST API, `DatePickerControl` closing/clearing/validation bugs, auto-title stale closures, and table flashing during relationship edits.
* Modernized frontend styling to be theme-agnostic across light, dark, classic, and block themes.
* Moved plugin settings to a dedicated top-level **Curtain Call** admin menu with Plugins-list shortcut link.
* Added customizable page headings and URL slugs for Productions and Cast & Crew with automatic permalink flushing.
* Added semantic brand color pickers (with default color swatches) and a CodeMirror Custom CSS editor.
* Added versioned database migrations (`Migrator`), PHP 8.3+ support, `@wordpress/scripts` production builds with RTL styles, and Jest + PHPUnit automated test suites.
* Improved security, sanitization, escaping, and WordPress.org Plugin Check compliance.

== Upgrade Notice ==

= 0.8.0 =
Curtain Call 0.8.0 requires PHP 8.3+ and WordPress 6.9+. Plugin settings moved to the top-level Curtain Call menu, the editor UX has been overhauled for both Gutenberg and Classic Editor, and frontend colors now inherit your active theme by default. Review your color settings after upgrading if your site relied on the previous fixed light-theme colors.
