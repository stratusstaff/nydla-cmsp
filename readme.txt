=== NYDLA CMSP ===
Contributors: bezledastudios
Author URI: https://bezledastudios.com/
Plugin URI: https://bezledastudios.com/
Tags: nydla, sponsors, events, podcasts, shortcode, carousel
Requires at least: 6.4
Tested up to: 6.7
Requires PHP: 8.0
Stable tag: 1.1.2
License: GPLv2 or later

Admin-managed sponsors logos, event banners, and podcast tiles for NYDLA via [NYDLA-CMSP].

== Description ==

NYDLA CMSP (content-management shortcode plugin) by Bez Leda Studios.

* Sponsors — logo grid (paginated) or logo carousel, with display defaults and named profiles
* Events — banner cards
* Podcasts — tiles with category filters

Shortcode examples:

* `[NYDLA-CMSP type="sponsors" layout="grid"]`
* `[NYDLA-CMSP type="sponsors" layout="carousel" speed="fast" size="small" limit="10"]`
* `[NYDLA-CMSP type="sponsors" profile="homepage-logos"]`
* `[NYDLA-CMSP type="events"]`
* `[NYDLA-CMSP type="podcasts"]`

== Changelog ==

= 1.1.2 =
* Sponsor display profiles moved to admin.php page (options-backed), same pattern as Sponsors display.

= 1.1.1 =
* Cleaner Sponsors display admin UI (carded grid/carousel defaults).

= 1.1.0 =
* Sponsors: choose grid or carousel from the same sponsor data.
* Sponsors display settings (grid per-page/columns; carousel size/speed/limit/visible/autoplay).
* Sponsor display profiles (named collections) selectable via profile= shortcode attr.

= 1.0.6 =
* Sponsors gallery pagination below logos only; 8 per page.

= 1.0.0 =
* Initial release: CPTs, admin dashboard, shortcodes, front templates.
