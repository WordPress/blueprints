# First Contribution Lab

Choose a WordPress team and a task that fits your time. The lab opens with a worked example and a practice post. Use it on your own, in a classroom or at a Contributor Day table.

![First Contribution Lab with a documentation example and three missions](screenshot.jpg)

## Pick a mission

| Team | Estimated time | What you will draft |
| --- | --- | --- |
| Documentation | 20 min | Clearer instructions for moving a paragraph in List View |
| Polyglots | 15 min | A translation of a label, with its context and a reason for the wording |
| Test | 35 min | A report on duplicating a paragraph and undoing the change |

1. Select the time you have and choose a mission. **Explore** shows a worked example and a different task to try.
2. Select **Open practice post** to work in the WordPress block editor. The *Workshop notes* draft has two paragraphs. Try the controls in [List View](https://wordpress.org/documentation/article/list-view/), then select **Back to lab**. You can leave the post unpublished.
3. In **Draft**, write your own response to each prompt. Switch missions to work on more than one draft.
4. In **Review**, check your work with a partner. Download or copy the text to share it yourself. Editing your response clears the review check.

These are practice exercises. The lab does not submit work to a team or award contribution credit. For a real project, start with [Select your contribution project](https://learn.wordpress.org/lesson/select-your-contribution-project-3/) and consult the team’s instructions for [reporting a documentation issue](https://make.wordpress.org/docs/handbook/workflows/reporting-an-issue/), [suggesting a translation](https://make.wordpress.org/polyglots/handbook/translating/how-to-translate/) or [testing a Gutenberg ticket](https://make.wordpress.org/test/handbook/get-setup-for-testing/test-gutenberg-with-playground/).

## Keep your work

The lab keeps responses in this tab’s session storage when available. Choose **Save progress** before closing the tab or leaving the Playground. Keep this JSON file private. It contains all your drafts, review checks and custom cards. **Open file** asks before replacing your progress with a saved lab.

The WordPress practice post is separate. Its edits stay in the Playground site and are excluded from the JSON file. The Blueprint reuses its marked practice draft on subsequent runs while it remains a draft.

Playground signs you in automatically. If your session expires, **Open practice post** takes you to the site’s login screen. After you sign in, WordPress checks whether your account can edit that specific draft. You can still work on your lab answers without editor access.

## Prepare a workshop

In **Mentor tools**, add a mission with a team, time estimate, first step and goal. Optionally add an HTTPS resource and a contact you have permission to share. Filter by team to prepare material for one table.

- **Save custom cards** exports only the selected custom missions. The three guided exercises are already in every lab.
- **Download text** and **Print cards** include all missions in the current filter. None of the mentor exports include student answers.
- Students can use **Open file** to append these cards or import a Contributor Task Cards v1 deck. The lab accepts up to 100 custom cards and files up to 5 MB. Check links from shared files before following them.

## Run locally

From the repository root, run

```sh
npx @wp-playground/cli@latest server --blueprint=./blueprints/first-contribution-lab --blueprint-may-read-adjacent-files
```

Open `/wp-content/plugins/first-contribution-lab/index.html` at the local address printed by the CLI, or choose **Open lab** on the WordPress Plugins screen. Keep the bundled `plugin` directory beside `blueprint.json`.

The code and original illustrations are GPL-2.0-or-later. The bundled [Anton font](../stylish-press/stylish-press-theme/assets/anton.woff2) is distributed under the [SIL Open Font License](plugin/OFL.txt).
