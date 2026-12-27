# Blueprint contributions

When adding or reviewing a Blueprint, follow [Where to submit your Blueprint](./CONTRIBUTING.md#where-to-submit-your-blueprint). Choose the gallery by the visitor's main goal.

- Use `blueprints/<folder-name>/blueprint.json` for a reusable site, app, WordPress setup, or technique. A theme review environment belongs here even if it installs plugins.
- Use `plugins-user-contributed/<plugin-slug>.json` for a demo of a particular plugin. A sample page built to show that plugin's block is still a plugin demo.

## Review guidelines

For new submissions under `blueprints/*/blueprint.json`, compare the PR description, `meta`, `landingPage` and setup steps. Don't suggest a move based only on a plugin name, a `plugins` entry or an `installPlugin` step. If the purpose is unclear, ask what visitors should be able to do.

If a new plugin demo is under `blueprints/`, suggest moving it to the Community Plugin Library. Leave one comment on the Blueprint. Adapt this example to the plugin's slug and the feature visitors can try.

> Thanks for the demo! Since it opens Example Forms so visitors can try its form builder, could you move it to the [Community Plugin Library](https://wordpress.github.io/blueprints/plugins.html) in this PR? Rename the Blueprint and screenshot to `plugins-user-contributed/example-forms.json` and `plugins-user-contributed/example-forms.jpg`. Move any other files it uses to `plugins-user-contributed/example-forms/`, and delete the old folder. Run `npm ci` and `npm run build-plugins`, then include the updated `plugins-data/user-contributed.json`. See the [submission steps](https://github.com/WordPress/blueprints/blob/trunk/CONTRIBUTING.md#community-plugin-library).

For `plugins-user-contributed/*.json`, check that `<plugin-slug>.jpg` exists, that `plugins-data/user-contributed.json` has an entry for the Blueprint, and that `https://wordpress.org/plugins/<plugin-slug>/` opens the right plugin. Report these problems separately from gallery placement.
