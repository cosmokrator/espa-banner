=== Banner for ESPA ===
Contributors: perfectpixel
Donate link: https://ko-fi.com/i2i6ud3o
Tags: espa, banner, eu funding, accessibility, multilingual
Requires at least: 6.2
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Show the mandatory ESPA / EU co-financing banners on your site: accessible (WCAG 2.2 AA), multilingual, linked to a PDF or any web address.

== Description ==

Businesses funded by ESPA, the Greek Partnership Agreement for EU funds, must show the programme's publicity banner on their website, usually linked to a PDF that describes the funded project.

Banner for ESPA adds that banner as a small floating box in the corner of your choice, with no coding and no other plugins needed. It comes with a full Greek translation.

= Features =

* **Several banners at once**, shown one under the other, in the order you choose.
* **Each banner links to a file from your Media Library** (for example the project PDF) **or to any web address**.
* **8 positions**: every corner, the middle of the left or right side, or the top or bottom center.
* **Plays well with cookie banners**: by default the ESPA banner sits below cookie consent banners such as Complianz. The layer order (z-index) can be changed.
* **Accessible (WCAG 2.2 AA)**: alternative text for every banner, a real close button that works with the keyboard and the Escape key, visible focus, file type, size and "opens in a new tab" announced to screen readers, high-contrast and zoom friendly, and the banner never covers the element that has keyboard focus.
* **Mobile friendly**: a separate maximum width for phones, and the stack of banners always fits on the screen.
* **Multilingual**: fully translatable (Greek included), with WPML and Polylang support. Show a banner in all languages or in one language only, and translate the alternative text and URLs.
* **Works with page caching**: closing the banner is remembered in the browser, without cookies.
* **Shortcode** `[espa_banner]` to show the same banners inside any page, for example on a page about the funded project.
* Lightweight: no jQuery on the front end, and the files load only on pages that show the banner.

= Accessibility =

The plugin's own output and settings page are built to meet WCAG 2.2 level AA. Two things depend on you:

* write alternative text that repeats the text shown in each banner image, and
* upload accessible (tagged) PDF files.

= Development =

The source code, issue tracker and release zips are on [GitHub](https://github.com/cosmokrator/espa-banner).

This plugin is not affiliated with or endorsed by the ESPA programme or its managing authorities.

== Installation ==

1. Install the plugin from **Plugins > Add New**, or upload the zip from **Plugins > Add New > Upload Plugin**.
2. Activate it.
3. Go to **Settings > Banner for ESPA**.
4. Click **Add banner**, select the banner image, write its alternative text and choose the file or web address it links to.
5. Choose the position and save.

== Frequently Asked Questions ==

= Where do I find the official ESPA banners? =

Your programme's managing authority provides them, together with the publicity rules. They are usually available on the programme's website and on espa.gr.

= Can I show different banners in each language? =

Yes. With WPML or Polylang active, every banner has a **Language** setting. Create one banner per language and choose the language of each one. Alternative text and custom URLs can also be translated in WPML String Translation or in Polylang's **Languages > Translations**.

= Visitors closed the banner. When do they see it again? =

By default, when they open the browser again. You can change this to a number of days. If you change the banners, everyone sees the new ones.

= Can visitors be prevented from closing the banner? =

Yes, turn off **Let visitors close the floating banner**. For accessibility we recommend keeping it on, because a banner that cannot be closed may cover content.

= Does the plugin use cookies or track visitors? =

No. It stores only the "banner closed" choice in the visitor's browser (sessionStorage or localStorage), and it sends nothing to any server.

= I used the older "ESPA Banner" plugin (version 0.1). Do I lose my settings? =

No. Install and activate Banner for ESPA, and the image, link and position of version 0.1 are imported automatically. Then deactivate and delete the old "ESPA Banner" plugin, and Redux Framework if nothing else uses it. Please add alternative text to the imported banner.

= Can developers change when the banner appears? =

Yes, with the `espa_banner_show_floating` filter:

`add_filter( 'espa_banner_show_floating', function ( $show ) { return $show && ! is_page( 'checkout' ); } );`

== Screenshots ==

1. Settings > Banner for ESPA: add banners, write their alternative text and link each one to a Media Library file or a web address.
2. Display settings: position, distance from the edge, maximum width on desktop and phones, layer order, and closing options.
3. The floating banner on a website, with its close button.
4. The banner on a phone.

== Changelog ==

= 1.0.1 =
* Renamed to "Banner for ESPA" (slug banner-for-espa) for the WordPress.org plugin directory.
* Readme in English; the Greek translation of the plugin is included.

= 1.0.0 =
* Complete rewrite of "ESPA Banner" 0.1. No longer needs Redux Framework or TGM Plugin Activation.
* New: several banners, shown one under the other.
* New: link each banner to a Media Library file or to a web address.
* New: WCAG 2.2 AA accessible output and settings page.
* New: translation ready, Greek included, WPML and Polylang support.
* New: settings for maximum width (desktop and phones), distance from the edge, layer order (z-index), pages and how long the banner stays closed.
* Changed: the banner now sits below cookie consent banners (z-index 9990 instead of 100000000000).
* New: `[espa_banner]` shortcode.
* Fixed: "Top center" and "Bottom center" positions were not centered.
* Fixed: closing the banner now works with page caching and uses no cookies.
* Version 0.1 settings are imported automatically.

= 0.1 =
* First version, as "ESPA Banner".

== Upgrade Notice ==

= 1.0.1 =
New name: Banner for ESPA. Your settings are kept.
