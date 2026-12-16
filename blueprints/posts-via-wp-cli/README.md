# Practice bulk editing with WP-CLI sample posts

You edit *The Garden Bulletin*. Two workshop announcements are ready to go
live. The growing guides still need review.

## Explore the post layouts

Preview **Workshop: Save tomato seeds** to see a Media & Text block pair
the photo with the time and place. A List block tells visitors what to bring.
Then preview **When to water basil** for a Cover block and two columns of
instructions that stack on a phone.

Open either post in the block editor and use **List View** to explore the
blocks. The Blueprint installs Twenty Twenty-Five for its botanical photos
and keeps the current theme active. You can replace the photos in the editor
without changing the layout. Keep Twenty Twenty-Five installed while using
its images.

## Publish the workshops

1. In the **Pending** list, choose **Workshops** from **All Categories** and click **Filter**. On a phone, skip this step.
2. Select the two posts whose titles start with “Workshop”.
3. Choose **Bulk edit** from **Bulk actions** and click **Apply**. On a phone, look below the list.
4. Set **Status** to **Published** and click **Update**.
5. Click **Pending** to clear the category filter. Only the two growing guides should remain. Check **Published** for the workshop announcements.

## Adapt the sample data

The Blueprint uses `wp term create` to add two categories, then
[`wp post create`](https://developer.wordpress.org/cli/commands/post/create/)
to add 12 posts. Each status starts with two workshops and two growing guides.
WordPress also keeps its default sample post.

Each post command is an array so titles and block markup can contain spaces
without shell quoting. Copy a post step and edit its arguments to add another
example. Use `--post_status=draft`, `pending` or `publish`, and set
`--post_category` to the category slug. To adapt a layout, edit the blocks
in WordPress and copy the markup from the code editor into `--post_content`.
Escape the markup as a JSON string.

The final `writeFile` step adds the tip on the Pending screen. Omit it if
you only need sample content. Run the Blueprint in a fresh Playground each time.
