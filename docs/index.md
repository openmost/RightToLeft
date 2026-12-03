## Documentation

### How the direction is chosen

Right To Left reads the language Matomo renders the page in, and nothing else:

- a logged in user gets the language picked in *Personal > Settings*;
- before login, the sign-in page follows the language of the browser;
- an embedded widget or a shared report follows its `language` URL parameter, which wins over the two others.

When that language is written right to left, the page is served with `dir="rtl"` and a mirrored stylesheet. Any other language gets the regular Matomo page, untouched.

### Languages

| Language | Code | Shipped by Matomo |
|---|---|---|
| Arabic | `ar` | Yes |
| Persian | `fa` | Yes |
| Hebrew | `he` | Yes |
| Urdu | `ur` | Yes |
| Dhivehi | `dv` | Yes |
| Pashto, Sindhi, Central Kurdish (Sorani), Uyghur, Yiddish, Kashmiri, Aramaic | `ps`, `sd`, `ckb`, `ug`, `yi`, `ks`, `arc` | Not yet, covered for future translations |

Regional variants (`ar-eg`, `fa-af`) follow their language. A script subtag wins over the language: `ku-arab` is right to left, `ug-latn` is left to right. Kurdish as shipped by Matomo (`ku`) is written in the Latin script, so it stays left to right.

### What is mirrored

Matomo compiles a single stylesheet from every activated plugin and theme. Right To Left builds a mirrored copy of it: physical sides are swapped (`left` and `right`, margins, paddings, borders, corners, floats, text alignment, positions), horizontal translations and shadows are reversed. The copy is stored next to the original in `tmp/assets/` and rebuilt automatically whenever Matomo rebuilds its stylesheet, after a plugin is activated or a cache is cleared.

Some content keeps its reading direction inside a right-to-left page: code blocks, tracking snippets, URL and e-mail fields, charts and maps. Arrows and chevrons are turned to point the reading way, and negative numbers keep their minus sign in front.

The page is rewritten on the server, before it reaches the browser, so it never paints left to right first. The two-factor authentication screen and the sign-in page are mirrored too.

### Third party plugins

Anything styled with CSS is mirrored with the rest of Matomo. Elements placed by JavaScript or by inline styles (`style="left: 20px"`) keep their position: if a plugin screen looks wrong, open an issue with a screenshot and the name of the plugin.

### Native right-to-left support in Matomo

When a Matomo release declares the direction of its pages itself, Right To Left leaves those pages untouched, so the interface is never mirrored twice. You can then deactivate the plugin.

### Troubleshooting

- **The interface stays left to right**: check the language in *Personal > Settings*, then reload the page. A `language` parameter in the URL wins over the setting.
- **Some elements look left to right after an update**: run `./console core:clear-caches`, or empty `tmp/assets/`. The mirrored stylesheet is rebuilt on the next page view.
- **Go back to left to right for everyone**: deactivate the plugin. There is no setting to keep in sync.
