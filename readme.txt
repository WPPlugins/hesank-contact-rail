=== Hesank Contact Rail ===
Contributors: hesank
Tags: contact, side rail, floating buttons, whatsapp, live chat
Requires at least: 5.8
Requires PHP: 7.2
Tested up to: 7.1
Stable tag: 0.3.0
Version: 0.3.0
License: GPL-2.0-or-later

A vertical side rail that gathers every contact entrance - live chat, quote,
WhatsApp, email, WeChat - into one column.

== Description ==
It gathers every contact entrance into one column: live chat, quote page,
WhatsApp, email, WeChat QR.

Standalone on purpose. It does not modify, include or read the live chat plugin.
The only contact between the two is the public #chatdesk link and
window.Chatdesk.open(), both of which the chat plugin already supports.

Built and maintained by [Wenzhou Hesank Crafts Co., Ltd.](https://www.hesank.com/)
for its own storefront; released as open source for anyone who needs the same rail.

== Install ==
1. Upload hesank-contact-rail.zip in Plugins > Add New > Upload Plugin, then activate.
2. Open the site. The rail appears on the right, vertically centred.

== Configure ==
Left sidebar > Contact Rail. The plugin row on the Plugins screen also has a
Settings link.

Rail level: side (right / left), vertical position (centre / bottom), distance
from the edge, width, icon style (line / bare / solid / tint), language (auto /
zh / en), what to do on phones (collapse to a round button / show / hide), and
whether the Hide button is shown.

Icon styles:
* line  - white rail, 20px stroke icons, hover tints the icon with its colour
* bare  - no circle behind the icon, 23px monochrome strokes, hover stays black
          (the closest to a Taobao-style rail)
* solid - coloured circles with white icons
* tint  - pale wash of each channel colour behind the icon

Collapsed state: what the round button shows and how it looks. Ten presets ship
with it (up arrow, solid bubble, bubble with lines, bubble with dots, headset,
WhatsApp, WeChat, envelope, phone) shown as a grid of icons, not a dropdown, so
you can see them before choosing. Two ways to use your own artwork: pick an image
from the Media Library (or paste a PNG / JPG / .svg URL), or paste SVG source
into the box. Pasted SVG goes through clean_svg(): the markup is parsed and
rebuilt from an allowlist, so only known drawing elements and attributes
survive - scripts, on* handlers, javascript:/data: URLs and external
references are stripped, drawing tags and viewBox are kept.

Appearance: white with a grey icon, or a filled circle in the brand colour with a
white icon (the usual chat bubble launcher). Shape: circle or rounded square.

Items: add, remove, reorder with the up/down buttons, and for each one: on/off,
type (chat / link / qr), icon, colour, label in Chinese and English, URL, open
in a new tab, and "draw a separator above this item".

Every action is a normal POST that saves and redirects, so a half-saved state is
not possible and the browser back button behaves.

The whole thing is stored in the option hecora_rail_config. The factory defaults
live in includes/class-hecora-rail.php, method defaults(), and the Reset button
falls back to them.

== Backup and migration ==
Export writes the current settings to a .json file. Import reads such a file back
and replaces every setting; the file is validated and sanitised exactly like the
form, so a damaged or foreign JSON is rejected instead of half-applied.

== Pairing with the live chat plugin ==
1. Tick "Hide the built-in chat button" in the chat plugin settings, otherwise
   two floating buttons sit in the same corner.
2. Keep the rail item type = chat. It calls Chatdesk.open() when available and
   falls back to the #chatdesk hash when it is not.

== Caches ==
rail.css and rail.js are added to the LiteSpeed exclusion lists through the
plugin's own filters (litespeed_optimize_js_excludes, litespeed_optm_js_defer_exc,
litespeed_optm_gm_js_exc, litespeed_optimize_css_excludes). For other cache or
minify plugins, exclude the two files by name.

== Files ==
hesank-contact-rail.php             plugin header, constants, bootstrap
includes/class-hecora-rail.php  defaults, icons, renderer, asset loading, cache filters
includes/class-hecora-admin.php settings screen (top-level Contact Rail menu), POST handling
assets/admin.css / admin.js  settings screen styles and behaviour (enqueued)
assets/rail.css              scoped styles (all:initial on the root)
assets/rail.js               toggle, chat bridge, QR layer
preview.html                 static preview of the exact same CSS, not used on the site

== If it is ever merged into the chat plugin ==
The rail is written to be moved, not rewritten:
1. Move includes/class-hecora-rail.php and the two assets into the chat plugin.
2. Replace the plugins_loaded hook with one require in the chat plugin main file.
3. Keep the HECORA_RAIL_LOADED guard so the rail can never print twice.
4. Map hecora_rail_config to the chat plugin's own option, reading the old value
   once for migration.
The front-end output does not change.

== Uninstall ==
The option is intentionally left in place so the configuration survives a
deactivate/reactivate cycle and can be migrated later.

== Changelog ==
= 0.3.0 =
* Renamed to "Hesank Contact Rail" (slug hesank-contact-rail); all internal
  identifiers moved to the HECORA_ / hecora_ prefix.
* Security hardening: pasted SVG is now sanitised by an allowlist DOM parser
  (the previous regex pass could miss obfuscated event handlers); settings
  screen CSS/JS moved into enqueued asset files; input sanitisation on the
  settings screen tightened.
