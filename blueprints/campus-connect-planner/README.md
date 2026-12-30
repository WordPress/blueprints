# Campus Connect Planner

Plan a WordPress Campus Connect event with a campus partner. The checklist covers 21 tasks from the first conversation with faculty to student feedback and expense reports. Penang and Málaga are fictional examples.

![Málaga checklist with the next task and progress by group](screenshot.jpg)

## Start a plan

1. Launch this Blueprint in WordPress Playground. When running locally, keep the [plugin folder](plugin/) alongside [blueprint.json](blueprint.json).
2. Select **Plan my event** and enter the name, city and dates. The first session sets preparation dates. Follow-up starts after the last session.
3. Select the next task in the progress panel or expand **Guidance** for a checklist item. The **Organizer Resources** section links to the course and knowledge check. Each built-in task links to one of eight lessons in [WordPress Campus Connect Organizer Orientation](https://learn.wordpress.org/course/wordpress-campus-connect-organizer-orientation/).
4. Choose **Edit** to assign someone, set a fixed date or add private notes. Changing the event dates moves suggested deadlines and keeps fixed dates. Add your own tasks for campus-specific requirements.
5. Use **Sponsor prep** to record what the campus can provide, what support is still needed and who will follow up.

The [planning lesson](https://learn.wordpress.org/lesson/getting-started-planning-your-event/) asks organizers to apply at least six weeks before the event. The planner suggests applying eight weeks ahead to leave a two-week buffer. If you move the task past the six-week deadline, a warning appears next to the date. The checklist does not submit an application, confirm approval or send messages.

## Save and share

- **Save file** downloads a JSON backup for the selected event. Use **Open file** to restore it. This file includes private notes and sponsor preparation in plain text. Keep it private.
- **Export** lets you download a text checklist with owners or an ICS file of open tasks. Both omit private notes and sponsor preparation. The calendar is a snapshot. You can download sponsor preparation separately from **Sponsor prep**.
- Share the original Blueprint to give another organizer a fresh planner. The planner uses session storage in the current tab when available. Save a backup before closing it or reusing the custom event.

## Run locally

From the repository root, run

```sh
npx @wp-playground/cli@latest server --blueprint=./blueprints/campus-connect-planner --blueprint-may-read-adjacent-files
```

Open `/wp-content/plugins/campus-connect-planner/index.html` at the address printed by the CLI. You can also use **Open tool** on the Plugins screen or add `[wp_event_campus_connect_planner]` to a Shortcode block.

The plugin code and original artwork are GPL-2.0-or-later. The bundled [Anton font](../stylish-press/stylish-press-theme/assets/anton.woff2) is distributed under the [SIL Open Font License](plugin/OFL.txt).
