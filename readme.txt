=== Magna Waitlist ===
Contributors: magnawebworks
Tags: waitlist, restaurant, queue, waiting list, walk-in
Requires at least: 6.3
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A walk-in waitlist for restaurants, salons, clinics and service shops: guests join from their phone and check their place in line.

== Description ==

Magna Waitlist replaces the paper list at the host stand. Guests add their name and party size on your site and get a short code. They can check their place in line and their quoted wait from their own phone. Staff run the queue from a simple desk page: mark a party ready, seat them, cancel, or mark a no-show.

Everything below is included and works as soon as you activate the plugin.

* **Public join form** with a shortcode, `[magna_waitlist]`, that you can put on any page. Guests enter a name, party size and an optional phone number, and get a code like WL-7KQ2MD.
* **Check your place.** Guests type their code to see their place in line, their status and the quoted wait.
* **Staff desk** at its own page, `[magna_waitlist_desk]`, for logged-in staff. Add walk-ins, search by name, phone or code, and move each party through waiting, ready, seated, cancelled or no-show.
* **Wait quotes.** Staff can set or change the quoted wait for any party on the desk. You can also turn on automatic quotes, which use the average time parties waited before being seated in the last 7 days.
* **More than one list.** Keep one list, or add lists such as Dining room and Patio. When more than one list is on, guests pick a list when they join, and each list keeps its own place in line.
* **Ready messages.** When staff mark a party ready, a ready message is written to a log so staff can copy it. Nothing is sent as SMS or email.
* **Activity log.** See every join, quote and status change, with who did it and when.
* **CSV export** of the waitlist from the Today screen.
* **Style.** Follow your theme colors, or choose your own accent, button, text and background colors, corner roundness and font, with a live preview.
* **Staff roles.** A "Waitlist desk" role for staff and a "Waitlist manager" role for settings.
* **Privacy tools.** Works with the WordPress personal data export and erase tools.
* **Cache safe.** The waitlist pages and the desk are marked private so page caches never show one guest's place to another.

This plugin never sends SMS or email.

= Privacy and data =

Magna Waitlist does not send any data to other sites and loads no files from other sites. Names, party sizes, optional phone numbers and optional email addresses that guests or staff enter are stored in your own WordPress database. Deleting the plugin removes its tables, settings and roles.

= Magna Waitlist Pro =

Magna Waitlist Pro is a paid add-on from Magna WebWorks. [Learn about Magna Waitlist Pro](https://magnawebworks.com/plugins/waitlist/). This free plugin is complete on its own and does not need Pro.

== Installation ==

1. Install and activate Magna Waitlist.
2. Activation creates a **Waitlist** page and a **Waitlist desk** page. You can also put `[magna_waitlist]` or `[magna_waitlist_desk]` on any page.
3. Open **Waitlist > Settings** to set your business name.
4. Share the Waitlist page link or a QR code with guests, and open the desk on the staff device.

== Frequently Asked Questions ==

= Does it text my guests? =

No. When a party is marked ready, a ready message is written to the log under Waitlist > Activity. Nothing is sent as SMS or email.

= Does it phone home? =

No. The plugin makes no outside requests and loads no outside files.

= Who can open the staff desk? =

Administrators, users with the Waitlist manager role, and users with the Waitlist desk role. Logged-out visitors see a sign-in link.

= Can I use more than one list? =

Yes. Go to Waitlist > Lists to add, rename, or turn lists on and off.

= What happens to my data if I delete the plugin? =

Deleting the plugin from the Plugins screen removes the waitlist tables, settings, pages meta and the two waitlist roles. Switching the plugin off keeps everything.

== Screenshots ==

1. The public join form and place check.
2. The staff desk with the queue.
3. Lists.
4. Style with live preview.

== Changelog ==

= 1.0.2 =
* Added an Upgrade to Pro link on the Plugins screen and a short Pro line on the Settings screen.
* Added a Magna Waitlist Pro section to this readme.

= 1.0.1 =
* Staff desk routes now name their permission checks directly.
* Rate-limit records are kept in one bounded option, expired records are cleaned up, and records left by 1.0.0 are removed on update.
* Colors read from the theme palette are checked and escaped before they are added to the stylesheet.

= 1.0.0 =
* First WordPress.org release.
* Every feature is included: more than one list, automatic wait quotes, staff wait quotes, the ready-message log, the activity log, CSV export and full styling.
* New Lists screen to add, rename and turn lists on or off.
* New Activity screen with recent activity and the ready-message log.
* Staff can set a wait quote on the desk.
* Settings for the largest party size and automatic wait quotes.
* The business name starts as your site title.

== Upgrade Notice ==

= 1.0.1 =
Security and cleanup update for the WordPress.org review.

= 1.0.0 =
First WordPress.org release.
