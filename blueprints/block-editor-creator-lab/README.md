# Block Editor Creator Lab

Build a page for a sketch club in the [WordPress block editor](https://wordpress.org/documentation/article/wordpress-block-editor/). The lab opens the *Coastal Sketch Club* draft in Gutenberg with five short missions alongside it. Each check follows the actual blocks, including changes you undo or redo.

![The mission guide alongside the editable Coastal Sketch Club page](screenshot.jpg)

## Start creating

1. **Make it yours.** Change the page title and rewrite the opening paragraph below the illustration. Keep the introduction at the top level of the page.
2. **Build a packing list.** Select **Find list** and add two more items to the [List block](https://wordpress.org/documentation/article/list-block/). Try pressing Enter after each item.
3. **Color a section.** Select the [Group](https://wordpress.org/documentation/article/group-block/) around the list. In the block settings, choose **Styles → Color → Background**. Check that the text is easy to read.
4. **Plan the day.** Choose **Insert schedule** or add a [Columns block](https://wordpress.org/documentation/article/columns-block/) yourself. Give two columns distinct headings and a paragraph each. Replace both sample times.
5. **Invite visitors.** Add a [button](https://wordpress.org/documentation/article/buttons-block/) with a label and a link. Try linking to `#schedule`. The starter columns include this HTML anchor. For your own layout, add `schedule` under **Advanced → HTML anchor**.

Choose any mission to get a hint or revisit a step. On a phone, use the mission menu and **Hide guide** to make room for editing. The checks look for structure and content. Read your copy, try the link and check the colors yourself.

## Preview and keep your work

- **Save draft** keeps the page in this Playground. **Preview** saves pending edits and opens the page in the active WordPress theme. On a wide screen, select **Phone view** to check how the columns stack.
- Use **Save draft** while practicing. The standard WordPress **Publish** button publishes the page on this site. If you publish by mistake, switch it back to draft in the editor before leaving the lab.
- **Download blocks** saves the current block markup as a text file, including unsaved edits. Paste it into the WordPress code editor on another page to reuse the blocks. Set the title separately and replace the image if you move to another site. The file references the [bundled illustration](plugin/coast.svg) and contains no media files or theme styles.
- Save your Playground site if you want to keep it after closing the tab. Reopen the lab from **Plugins → Block Editor Creator Lab → Open lab**. The account must have permission to edit the draft.

## Run locally

From the repository root, run

```sh
npx @wp-playground/cli@latest server --blueprint=./blueprints/block-editor-creator-lab --blueprint-may-read-adjacent-files
```

Open `/wp-admin/admin-post.php?action=block_editor_creator_lab` at the local address the CLI prints. Keep `plugin/` alongside `blueprint.json`.

The Blueprint installs a bundled plugin and creates one marked draft page. Repeating setup reuses that draft without replacing your edits. If it was removed or published, setup creates a new draft and leaves the previous page alone. The lab uses native WordPress blocks and the current theme. Only the optional documentation links require external sites.

The project editor uses WordPress’s server-side image processing within Playground to keep the canvas at full width on high-density mobile screens. Other pages keep the site’s media settings.

## Credits

The code, geometric masthead and original coastal illustration are GPL-2.0-or-later. The [Anton typeface](../stylish-press/stylish-press-theme/assets/anton.woff2) is distributed under the [SIL Open Font License](plugin/OFL.txt).
