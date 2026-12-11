# chasewoodford.com (v5)
Personal website for Chase Woodford built with [11ty](https://www.11ty.dev/), [Nunjucks](https://mozilla.github.io/nunjucks/), and [Bootstrap](https://getbootstrap.com/).

## Quick Start

**`npm start`**

Run 11ty with hot reload at localhost:8080

## Deploy

Pushing to `main` builds the site and deploys it automatically (see `.github/workflows/deploy.yml`). It takes about a minute; watch progress in the repo's **Actions** tab.

- **Deleted files:** the deploy only uploads, so files removed from the repo need deleting from the server by hand.
- **Media in `src/resources`:** git-ignored (except the resume PDF), so upload new files to the server by hand.
- **Skip a deploy:** add `[skip ci]` to the commit message.
- **Deploy by hand:** on GitHub, open the repo's **Actions** tab → **Deploy** (left sidebar) → **Run workflow** (right side). It defaults to a dry run that only lists what would upload; untick "Dry run" for a real deploy.

## Production Notes

- Generate webp files using following FFmpeg command after converting screen recording to MP4

**`ffmpeg -y -i input.mp4 -loop 0 -vf scale=600:-1 output.webp`**

## Weight Tracker (`src/playground/weight-tracker`)

A standalone PHP page backed by MySQL. Eleventy only copies the folder into `dist/` as-is, so **`npm start` won't run it** — use PHP's built-in server instead.

### Run locally

```
php -S localhost:8000 -t src/playground/weight-tracker
```

Then open http://localhost:8000. The "← Playground" link points to `/playground`, so it only works on the live site.

### Styles

`weight-tracker.scss` is **not** compiled by the site build. After editing it, compile the minified CSS by hand:

```
npx sass --no-source-map --style=compressed src/playground/weight-tracker/weight-tracker.scss src/playground/weight-tracker/weight-tracker.css
```

Edit the `.scss`, never the `.css` — it's minified output and gets overwritten on the next compile.

The stylesheet mirrors the main site's Bootstrap 5 look without loading Bootstrap itself.
