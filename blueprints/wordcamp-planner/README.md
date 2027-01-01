# WordCamp Planner

Turn a tentative WordCamp date into a checklist for your organizing team. The planner includes 24 tasks across five groups, from the first application to the post-event handoff.

![Sample plan for Málaga showing the next task and progress by group](screenshot.jpg)

## Start a plan

1. Open the Blueprint in WordPress Playground. Try [WordCamp Europe 2027](https://europe.wordcamp.org/2027/) in Málaga or [WordCamp Asia 2027](https://asia.wordcamp.org/2027/) in Penang. The examples apply a local planning timeline to those dates. The tasks and deadlines are illustrative.
2. Select **Plan my event** and enter your name for the event, city and dates. Preparation counts back from the first day. Follow-up starts after the last day.
3. Select the next task or expand **Call dates** to jump to the calls for co-organizers, speakers, sponsors and volunteers. **Guidance** shows the relevant reading from the [WordCamp Organizer Handbook](https://make.wordpress.org/community/handbook/wordcamp-organizer/), the reference for [WordCamp organizer training](https://learn.wordpress.org/course/wordcamp-organizer-training/).
4. Select **Edit** to assign someone, add a private note or set a fixed deadline. Changing your event dates moves suggested deadlines and preserves fixed ones. Use **Add a task** for local needs.
5. Use **Sponsor prep** to record what your event needs, what you can offer and who will follow up. Confirm approvals and dates with your Event Supporter. The planner does not send messages or submit applications.

## Save and share

- **Save file** downloads a JSON backup for the selected event. It contains private notes and sponsor preparation in plain text. Keep it private. **Open file** asks before replacing the corresponding plan.
- **Export** downloads the full checklist with owners or an ICS calendar of open tasks. Both omit private notes and sponsor preparation. The calendar is a snapshot. Importing it repeatedly may create duplicates.
- The planner uses session storage in the current tab when available. Save before closing the tab or reusing the custom event. Share the original Blueprint to give someone else a fresh copy.

## Run locally

Keep the [plugin folder](plugin/) alongside [blueprint.json](blueprint.json). From the repository root, run

```sh
npx @wp-playground/cli@latest server --blueprint=./blueprints/wordcamp-planner --blueprint-may-read-adjacent-files
```

Open `/wp-content/plugins/wordcamp-planner/index.html` at the address printed by the CLI. You can also use **Open tool** on the Plugins screen or add `[wp_event_wordcamp_planner]` to a Shortcode block.

The plugin code and original artwork are GPL-2.0-or-later. The [Anton font](../stylish-press/stylish-press-theme/assets/anton.woff2) is distributed under the [SIL Open Font License](plugin/OFL.txt).
