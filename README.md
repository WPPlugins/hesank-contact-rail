# Hesank Contact Rail

A vertical side rail for WordPress that gathers every contact entrance into one
column: live chat, quote page, WhatsApp, email and WeChat QR.

Standalone by design: it never modifies your live chat plugin. It opens chat
only through the public `#chatdesk` link and `window.Chatdesk.open()` API that
chat plugins already expose.

## Features

- Rail side (right / left), vertical position, edge distance and width
- Four icon styles: line, bare, solid, tint
- Collapsed state with 10 built-in launcher icons, or your own image / SVG
- Items: add, remove, reorder — each with type (chat / link / qr), icon,
  colour, Chinese and English labels, URL and separator control
- Settings export / import as JSON, validated and sanitised on import
- LiteSpeed cache exclusions for its CSS/JS registered automatically

## Install

1. Upload the plugin zip in **Plugins > Add New > Upload Plugin** and activate.
2. Configure under the **Contact Rail** menu.

Requires WordPress 5.8+ and PHP 7.2+.

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).

## Author

[Hesank](https://www.hesank.com/) — Wenzhou Hesank Crafts Co., Ltd., custom
metal crafts manufacturer since 1996.
