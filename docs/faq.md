## FAQ

__Which languages are displayed right to left?__

Every language written from right to left: Arabic, Persian, Hebrew, Urdu and Dhivehi, the right-to-left languages Matomo ships today, plus Pashto, Sindhi, Kurdish Sorani, Uyghur, Yiddish, Kashmiri and Aramaic for future translations. Kurdish as shipped by Matomo is written in the Latin script, so it stays left to right.

__How do I switch my interface to right to left?__

Pick a right-to-left language in *Personal > Settings > Language*. The direction follows the language, there is no separate option.

__Does it change the interface for every user?__

No. Each user gets the direction of their own language. Users with a left-to-right language see no change at all.

__Are third party plugins mirrored too?__

Yes. Matomo compiles one stylesheet from every activated plugin and theme, and Right To Left mirrors that stylesheet. A plugin that positions elements from JavaScript, or with inline styles, may need its own adjustments: please open an issue with a screenshot.

__Why are charts still drawn from left to right?__

Time axes and maps keep their usual orientation, as in most right-to-left analytics tools, so evolution graphs read the same way in every language.

__Some elements still look left to right after an update.__

Run `./console core:clear-caches` on the server, or empty `tmp/assets/`. The mirrored stylesheet is rebuilt on the next page view.

__Does it change my data?__

No. The plugin only changes how the interface is displayed.

__What happens when Matomo supports right-to-left languages natively?__

Right To Left steps aside on its own: as soon as Matomo declares the direction of its pages itself, the plugin leaves them untouched, so the interface is never mirrored twice. You can then deactivate the plugin.
