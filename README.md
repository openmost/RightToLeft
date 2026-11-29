# Right To Left

## Description

Matomo is translated into Arabic, Persian, Hebrew, Urdu and Dhivehi, but its interface is still laid out from left to right. Right To Left mirrors the whole Matomo interface for every user whose language is written from right to left, and leaves it untouched for everyone else.

### Features

- **Per user, automatic**: each user gets the direction of the language they picked in their personal settings. On the same instance, an Arabic user works right to left while a French user keeps the usual layout. There are no settings.
- **Every RTL language**: Arabic, Persian, Hebrew, Urdu and Dhivehi, as shipped by Matomo, plus Pashto, Sindhi, Kurdish Sorani, Uyghur, Yiddish and Kashmiri when a translation is added.
- **Before and after login**: the sign-in page follows the browser language, embedded widgets and shared reports follow their `language` URL parameter.
- **Whole interface**: menus, dashboard, reports, data tables, forms, modals, Tag Manager and the screens of third party plugins and themes are mirrored, as the plugin mirrors the stylesheet Matomo compiles from every activated plugin.
- **Kept left to right where it should be**: code, tracking snippets, URLs, e-mail addresses, charts and maps keep their reading direction. Arrows and chevrons point the reading way.
- **No flash, no JavaScript**: the page is served right to left by the server, it never paints left to right first.
- **Ready for native support**: when a Matomo release lays out right-to-left languages itself, the plugin steps aside on its own.
- **Purely visual**: no change to tracking, data or reports.

### Requirements

- Matomo 6 (`>=6.0.0-b1,<7.0.0-b1`), PHP 8.1 or higher.
- On Matomo 5, install Right To Left 5.x instead.

### Installation / Configuration

1. Go to *Administration > Platform > Marketplace* and search for "Right To Left".
2. Click **Install**, then **Activate**.
3. Each user picks their language in *Personal > Settings*. Users with a right-to-left language get the mirrored interface on their next page load.

There is nothing to configure. To go back to the left-to-right layout, deactivate the plugin.

### Need help with Matomo?

Openmost is an official Matomo Implementation Partner. We set up, audit and maintain Matomo for organisations working in Arabic, Persian, Hebrew and every other language. [Talk to us](https://openmost.com/matomo/services?utm_source=matomo_marketplace&utm_medium=referral&utm_campaign=services&utm_content=righttoleft).

## Support

- Homepage: https://openmost.com/matomo/extensions/right-to-left
- Issues: https://github.com/openmost/RightToLeft/issues
