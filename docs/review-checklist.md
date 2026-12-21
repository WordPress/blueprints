# Blueprint Review Checklist

This guide helps reviewers evaluate new Blueprint pull requests consistently and efficiently. It expands on the submission rules in [CONTRIBUTING.md](../CONTRIBUTING.md).

## How to Get Started

- Watch/subscribe to new pull requests and issues in `WordPress/blueprints` so you get notified about incoming submissions.

## What to Review

- Open pull requests with no labels yet.
- Open pull requests labeled **needs review** (or awaiting re-review after the author responded to feedback).

## Review Checklist

### 1. Repository Structure & Contribution Guidelines

- [ ] **Right location:**
    - Gallery Blueprints live in their own folder: `blueprints/<folder-name>/blueprint.json` (plus any bundled assets, optional `demo.json`, `screenshot.jpg`, `screenshot-mobile.jpg`, or `app-meta.json`).
    - Community Plugin Library entries live in `plugins-user-contributed/<plugin-slug>.json` (and `<plugin-slug>.jpg`), with the library index updated via `npm run build-plugins`.
- [ ] **Required metadata:** `meta.title` and `meta.author` are present, non-empty strings. The title is unique, and the Blueprint differs from existing Blueprints outside `meta`.
- [ ] **Clear description & categories:** `meta.description` clearly explains what visitors can try. If `meta.categories` is provided, the first entry matches one of the gallery's primary categories listed in [CONTRIBUTING.md](../CONTRIBUTING.md#choose-a-gallery-category).
- [ ] **Valid resource URLs:** Files bundled with the Blueprint are kept in the same folder and loaded via canonical `https://raw.githubusercontent.com/<owner>/<repo>/<branch>/<path>` URLs (never `/blob/` HTML pages). Upstream plugin release assets use `https://github.com/OWNER/REPO/releases/download/TAG/ASSET` or `https://github.com/OWNER/REPO/releases/latest/download/ASSET`.
- [ ] **Licensing & formatting:** Submission complies with GPLv2 or later (no proprietary assets without permission). JSON is indented with tabs (Prettier runs after merge).

### 2. Automated Checks

- [ ] **`check_blueprints`** (`has-valid-blueprint-json.yml`) passes with no schema, convention, or resource URL errors.
- [ ] **Playground preview comment** (`preview-comment.yml`) is posted and provides a working preview link.
- [ ] If the PR adds or modifies an `Apps` Blueprint with an `app-meta.json`, verify `icon` follows the guidelines in [CONTRIBUTING.md](../CONTRIBUTING.md#app-icons).

### 3. Live Preview & Manual Testing

- [ ] Open the Blueprint using the Playground preview link posted on the PR.
- [ ] The Blueprint finishes loading without step failures and runs reasonably fast.
- [ ] The `landingPage` opens cleanly and demonstrates what `meta.description` promises.
- [ ] Check the browser DevTools console (and network tab if applicable) for errors or failed resource requests.
- [ ] If a custom `screenshot.jpg` / `screenshot-mobile.jpg` is included, verify it reflects the Blueprint in use (landscape ~16:9 for desktop, under ~500 KB). Otherwise, confirm the screenshot CI job will produce a sensible preview (or suggest adding a `demo.json` if a blank install looks sparse).

## After Reviewing

### If everything looks good

- Approve and merge the pull request.
- Automated workflows handle post-merge updates (`postprocess.yml`, `github-pages.yml`, `sync-apps.yml`, and `screenshots.yml`) to refresh raw URLs, gallery indexes, app icons, and screenshots.

### If changes are needed

- Leave clear, actionable feedback explaining exactly what failed and how to fix it.
- Re-review when the contributor updates the PR or replies.
- If there is no response after **14 days**, consider closing the pull request with a polite note welcoming them to reopen it once ready.

## Quick Feedback Templates

### Raw GitHub URL needed

> Thanks for submitting this Blueprint! It looks like one of the resource URLs points to a GitHub `/blob/` page (which returns HTML) or an external location. Could you keep the file in the same folder as `blueprint.json` and reference it via `https://raw.githubusercontent.com/<owner>/<repo>/<branch>/<path>`? After merge, automation updates the URL to upstream `trunk`.

### Missing or non-unique metadata

> Thanks for the submission! Could you double-check `meta.title`, `meta.author`, and `meta.description` in `blueprint.json`? Gallery submissions require a unique `meta.title` and a GitHub username in `meta.author`, plus a short `meta.description` explaining what visitors can try.

### Preview error / failed step

> I tested this Blueprint using the Playground preview link and ran into an error during setup: `<paste error>`. Could you take a look and confirm the steps load cleanly in Playground with no console errors?
