# Talk Rehearsal

Prepare a proposal and rehearse a WordCamp or meetup talk in WordPress Playground. Start with the WordCamp Asia example, switch to **WordCamp Europe 2027** for a ten-minute lightning talk in Málaga, or choose **My own event** to start from scratch.

![Talk Rehearsal showing the countdown and highlighted current section beside the timing editor](screenshot.jpg)

## Rehearse a talk

1. In **Pitch**, turn something you learned into a topic. Describe your audience, what they will learn, the example you will show and your experience with it. **Download proposal** saves a text file for you to review.
2. In **Timing**, set the minutes for speaking and questions. Write one section per line or adapt the starter outline.

   For an optional warm-up, note your timings first. **Practice your opening** sets the talk to one minute and Q&A to zero. Press **Start** and rehearse your opening. After one minute, select **Reset timer** and confirm. In **Timing**, reselect your original session format or re-enter both **Talk minutes** and **Q&A minutes**.

3. Press **Start** for the full rehearsal and choose **Focus** to hide the editor. Select **Finish section** as you speak. The next section stays highlighted. **Undo mark** corrects a misplaced mark. The clock moves from the talk to questions, if scheduled, and then counts overtime.
4. Press **Escape** to leave Focus without interrupting the timer. Download your timing notes before using **Reset timer** to clear the marks and edit the outline.
5. In **Practice**, check your slides, answer a sample question aloud and record one change to try on your next run.

The exercises draw on the [Learn WordPress speaker training plan in Portuguese](https://learn.wordpress.org/lesson-plan/treinamento-de-palestrantes/).

## Save and share

Each event has a separate workspace in the current browser tab. Switching events pauses the timer. Use **Save file** before closing the tab. Keep this plain-text JSON backup private because it includes unused ideas and feedback. **Open file** can also restore earlier timer-only backups.

The proposal, timing notes and presentation plan omit unused ideas and feedback. **Export plan** saves the title, audience, learning outcome, Q&A time and 1 to 60 sections in JSON. It divides speaking time evenly into suggested section lengths. Use **Download timing notes** to see your measured times.

## Run locally

Keep the `plugin/` directory next to [blueprint.json](blueprint.json). From the repository root, run

```sh
npx @wp-playground/cli@latest server --blueprint=./blueprints/talk-rehearsal --blueprint-may-read-adjacent-files
```

Open `/wp-content/plugins/talk-rehearsal/index.html` on the local server, choose **Open tool** on the WordPress Plugins screen or embed the tool with `[wp_event_talk_rehearsal]`.

The plugin is licensed under GPL-2.0-or-later. The bundled [Anton font](../stylish-press/stylish-press-theme/assets/anton.woff2) is distributed under the [SIL Open Font License](plugin/OFL.txt).
