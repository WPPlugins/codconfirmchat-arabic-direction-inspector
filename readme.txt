=== CodConfirmChat Arabic Direction Inspector ===
Contributors: codconfirmchat
Tags: rtl, arabic, bidi, translation, woocommerce
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Reads your own pages and reports the Arabic and right-to-left problems that make text jump, numbers flip and Latin words land in the wrong place.

== Description ==

An Arabic site can be translated perfectly and still read badly, because the problems that spoil it are not translation problems. They are direction problems: a number that jumps to the other end of the sentence, a price written in the wrong digits, a phone field that types backwards, a container still forced left to right. They are hard to spot on a screen you look at every day, and easy to see on a list.

This plugin reads the pages you pick on your own site and reports them, one by one, with the offending text.

What it checks:

* Whether the page declares a direction at all, or leaves the browser to guess.
* Arabic sentences that mix in numbers or Latin words without a bidi isolate, the usual cause of a total appearing in the wrong place.
* ASCII brackets and quotes inside Arabic text, which mirror or sit on the wrong side.
* Containers forced to left to right inside an Arabic page, where everything Arabic inside them reads backwards.
* Phone and number fields that do not set their own direction, so digits and the plus sign can appear reversed while typing.
* Pages that use both Arabic-Indic digits and Western digits for money.

What it does not do:

* It does not change your site. There is no auto-fix and nothing is written to your content.
* It does not read anyone else's site. Only addresses on this site's own host are fetched, and any other address is skipped.
* It does not call an outside service and it sends nothing to the plugin author.

= Where to find it =

Tools > Arabic Direction Inspector. Pick the pages and press the button. The report groups the findings by page, with a warning or a notice for each, the text that caused it, and what to do about it.

== Installation ==

1. Upload the plugin and activate it.
2. Open Tools > Arabic Direction Inspector.
3. Tick the pages you want to read and press "Run the scan".

== Frequently Asked Questions ==

= Does it fix the problems it finds? =

No. It reports them, with the exact text, so the fix goes in the template or the translation where the text is written. Automatic fixes on rendered HTML tend to break something else.

= Does it need WooCommerce? =

No. WooCommerce pages are offered when WooCommerce is active, because that is where prices and phone fields usually go wrong, but the checks work on any page of any site.

= Does it slow the site down? =

No. It only reads pages when you press the button on its own screen. Nothing runs on a page view, on a schedule, or on the front end.

= Is anything sent anywhere? =

No. The pages are read over HTTP from your own server, the report is kept in the page you are looking at, and nothing leaves the site.

== Screenshots ==

1. The report, with a page's findings listed by level.
2. The page picker, with the site's own pages offered.

== Changelog ==

= 1.0.0 =
* First version: six direction checks, the page picker, and the report.
