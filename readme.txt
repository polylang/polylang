=== Polylang ===
Contributors: Chouby, manooweb, raaaahman, marianne38, sebastienserre, greglone, hugod
Donate link: https://polylang.pro
Tags: multilingual, translate, translation, language, localization
Requires at least: 6.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 3.9.3
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Go multilingual in a simple and efficient way. Keep writing posts and taxonomy terms as usual while defining their languages all at once.

== Description ==

With Polylang fully integrated to WordPress and using only its built-in core features (taxonomies), keep steady performances on your site and create a multilingual site featuring from just one extra language to 10 or more depending on your needs. There is no limit in the number of languages added and WordPress’ language packs are automatically downloaded when ready.

= Features =

Depending on the type of site you have built or are planning to build, a combination of plugins from the list below might be of interest.
All plugins include a wizard allowing to setup them in just a few clicks.

### Polylang

Polylang and [Polylang Pro](https://polylang.pro) share the same core providing features such as:

* Translating posts, pages, media, categories, post tags, custom post types and taxonomies, RSS feeds; RTL scripts are supported.
* The language is either set by the language code in URL, or you can use a different sub-domain or domain per language.
* Automatic copy of categories, post tags and other metas when creating a new post or page translation.
* Translating classic menus and classic widgets. Also accessible with [Site Editor Classic Features](https://wordpress.org/plugins/fse-classic/) in block themes.
* Customizable language switchers available as blocks, classic widget or classic navigation menu item.
* Compatibility with Yoast SEO.

### Polylang Pro

Helps optimizing the time spent translating your site with some very useful extra features such as:

* Better integration in the new Block Editor.
* Language options available in the widget block editor.
* Template parts translatable in the site editor (FSE).
* Duplicate and/or synchronize content across post translations.
* Improved compatibility with other plugins such as [ACF Pro](https://polylang.pro/doc/working-with-acf-pro/).
* Share the same URL slug for posts or terms across languages.
* [Translate URL slugs](https://polylang.pro/doc/translating-urls-slugs/) for categories, author bases, custom post types and more...
* Machine translation with DeepL.
* Export and import of content in XLIFF format for outsourced professional translation.
* **Access to a Premium Support for personalized assistance.**

### Polylang for WooCommerce

[Add-on](https://polylang.pro/downloads/polylang-for-woocommerce/) for the compatibility with WooCommerce which provides features such as:

* Translating WooCommerce pages (shop, check-out, cart, my account), product categories and global attribute terms directly in the WooCommerce interface.
* Translating WooCommerce e-mails and sending them to customers in their language.
* Products metadata synchronization.
* Compatibility with the native WooCommerce CSV import & export tool.
* Compatibility with popular plugins such as WooCommerce Subscriptions, Product Bundles, WooCommerce Bookings, Shipment Tracking and more.
* Ability to use the WooCommerce REST API (available with Polylang Pro).
* **Access to a Premium Support for personalized assistance.**

= Switching from WPML? =

* [WPML to Polylang](https://wordpress.org/plugins/wpml-to-polylang/) allows migrating from WPML to Polylang in a few clicks.

= Credits =

Thanks a lot to all translators who [help translating Polylang](https://translate.wordpress.org/projects/wp-plugins/polylang).
Thanks a lot to [Alex Lopez](http://www.alexlopez.rocks/) for the design of the logo.
Wherever third party code has been used, credit has been given in the code’s comments.

== Installation ==

1. Make sure you are using WordPress 6.8 or later and that your server is running PHP 7.4 or later (same requirement as WordPress itself).
1. If you tried other multilingual plugins, deactivate them before activating Polylang, otherwise, you may get unexpected results!
1. Install and activate the plugin as usual from the 'Plugins' menu in WordPress.
1. The [setup wizard](https://polylang.pro/documentation/support/getting-started/setup-wizard/) is automatically launched to help you get started more easily with Polylang by configuring the main features.

== Frequently Asked Questions ==

= Where to find help ? =

* First time users should read [Polylang - Getting started](https://polylang.pro/documentation/support/getting-started/), which explains the basics and includes a lot of screenshots.
* Read the [documentation](https://polylang.pro/documentation/support/). It includes a [FAQ](https://polylang.pro/documentation/support/faq/) and the [documentation for developers](https://polylang.pro/documentation/support/developers/).
* Search the [community support forum](https://wordpress.org/search/). You will probably find your answers here.
* Read the sticky posts in the [community support forum](http://wordpress.org/support/plugin/polylang).
* If you still have a problem, open a new thread in the [community support forum](http://wordpress.org/support/plugin/polylang).
* [Polylang Pro and Polylang for WooCommerce](https://polylang.pro) users have access to our premium support through helpdesk.

= Is Polylang compatible with WooCommerce? =

* You need [Polylang for WooCommerce](https://polylang.pro/pricing/polylang-for-woocommerce/), premium addon described above, which will make both plugins work together.

= Where do I report security bugs found in this plugin? =

* Please report security bugs found in the source code of the Polylang plugin through the [Patchstack Vulnerability Disclosure Program](https://patchstack.com/database/vdp/d83984d2-d748-43e3-88e2-6dd3bd2c881d). The Patchstack team will assist you with verification, CVE assignment, and notify the developers of this plugin.

== Screenshots ==

1. The Polylang languages admin panel
2. The Strings translations admin panel
3. Multilingual media library
4. The Edit Post screen with the Languages metabox

== Changelog ==

= 3.9.3 (2026-12-08) =

* Security: Fix shortcode injection in language switcher. Reported by Santh via Patchstack.
* Security: Fix a stored XSS in the search block exploitable by a contributor. Reported by Santh via Patchstack.
* Security: Fix a broken access control allowing a contributor to create broken languages. Reported by dzaku via Patchstack.
* Add compatibility with WordPress 7.2 #3207, #3208
* Pro: Fix login redirect for deactivated languages when using multiple domains #3201
* Pro: Fix plugin sidebar in block editor for WP 6.8 and WP 6.9 #3211
* Pro: Fix machine translated strings registered through WPML API not saved #3229
* Fix flags incorrectly displayed for some themes in Safari #2048
* Fix fatal error when saving translations of deleted or modified source strings #2060

= 3.9.2 (2026-11-09) =

* Security: Fix exposure of some private posts metadata to non-authorized users. Reported by Oly Hossen via Patchstack.
* Allow using language code in the `select` layout of the language switcher, via the API #2044
* Fix a possible fatal error in the wizard #2045
* Fix a fatal error when a language is corrupted in DB #2046
* Fix 404 on pages created right after setting up languages with the Wizard #2039
* Fix no nav menu displayed before a language location is applied #2040

= 3.9.1 (2026-10-21) =

* Fix flags of Central African Republic, Honduras and Ukraine.

= 3.9 (2026-10-19) =

* Require WP 6.8 as minimum version
* Pro: Allow to manage all Business Pack plugins with a single field for the license key
* Pro: Allow to manage fallbacks and active languages with the REST API #2947
* Pro: Allow to manage locale fallbacks and active status of languages with WP CLI #3007
* Pro: Display DeepL billed characters after machine translation #3041
* Pro: Fix inconsistency in translation setting displayed when an ACF field was created before the activation of Polylang Pro #2968
* Pro: Fix bulk copy separating synchronized posts #2949
* Pro: Fix XLIFF files with SVG images not imported #3118
* Pro: Fix synchronized posts deleted when using "Rewrite & Republish" in Yoast Duplicate Post. Props @krokodok #1536
* Add a dropdown language switcher with optional flags, available as a classic widget or block
* Allow to customize the shape and size of the flags in all language switchers
* Replace PNG 16x11 images by SVG 18x12 images for default flags #1864
* Change the code of some flags to use ISO 3166 for countries or regions, ISO 639 for languages #1865
* Remove the filter `pll_flag_title`, inoperative since v3.0 #1828
* Harmonize flags across the administration area and improve their accessibility #1857 #2992
* Translate taxonomy filter in post list table when switching the language filter #1891
* Allow to filter untranslated posts in the posts list table #1892
* Add views for languages in the posts list table #1899
* Fix the synchronization of meta values when updating a meta with multiple values #1826
* Fix orphan translation group after the language of a term is changed #2015

See [changelog.txt](https://plugins.svn.wordpress.org/polylang/trunk/changelog.txt) for older changelog
