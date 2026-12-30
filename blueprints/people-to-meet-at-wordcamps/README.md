# People to Meet at WordCamps

Build a personal checklist for [WordCamp Europe in Málaga](https://europe.wordcamp.org/2027/), [WordCamp Asia in Penang](https://asia.wordcamp.org/2027/) or your own event. The suggested roles are conversation ideas. They don’t indicate who will be at the event.

![An empty checklist next to four conversation starters for Málaga](screenshot.jpg)

1. Choose **Add** next to a conversation starter or enter a name or community role.
2. Select **Edit** to replace a role with a name, change the question, add private notes or plan a next step.
3. Check off the people you meet. Use **Follow up** to see unfinished next steps and check them off separately.
4. Choose **Save file** before you close the tab. Use **Open file** to restore a checklist in another session.

## Where your notes go

The plugin keeps separate lists for the two examples and one custom event. Editing that event keeps its list. Save a copy before reusing it for another event. Each list holds up to 300 people.

The page keeps your entries in this tab’s session storage when available. If storage is blocked, reloading loses your changes. The plugin does not send entries to WordPress. Notes are hidden on the list, but anyone with access to the tab, its storage or the **unencrypted JSON file** can read them. Avoid sensitive details on shared devices or sites.

Opening a file replaces the corresponding list after confirmation. A custom event file also replaces the custom event details. **Reset** clears only the selected list.

## Run locally

From the repository root, run

```sh
npx @wp-playground/cli@latest server --blueprint=./blueprints/people-to-meet-at-wordcamps --blueprint-may-read-adjacent-files
```

Open `/wp-content/plugins/people-to-meet-at-wordcamps/index.html` at the local address the CLI prints. Keep the bundled `plugin` directory next to `blueprint.json` when copying this example.

With the plugin active, use **Open tool** on the Plugins screen or add `[wp_event_people_to_meet_at_wordcamps]` to a Shortcode block. The plugin leaves the theme and home page unchanged.

## Credits

The code and geometric artwork are GPL-2.0-or-later. The [Anton font](../stylish-press/stylish-press-theme/assets/anton.woff2) is distributed under the [SIL Open Font License](plugin/OFL.txt).
