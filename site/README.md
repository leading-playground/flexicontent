# Recipe Lab

[Open the demo](https://flexicontent.leading.name/) · [FLEXIcontent 5.5](https://github.com/FLEXIcontent/flexicontent-cck/releases/tag/v5.5) · [Deployment recipe](deploys/flexicontent.json)

A fresh visit opens **FLEXIcontent → Items** in the administrator. Inspect the four recipes, then open **Fields** to find **Main ingredient**. Select **Site** to browse the recipe catalogue and open **Lemon chickpea salad**. Use the reset arrow beside **Admin** to discard your local changes and start again.

The Joomla 6 recipe installs FLEXIcontent and a small [sample installer](installer/script.php). The installer prepares the Recipe type, form fields, access records, two ingredients and four articles on an empty site. It connects the existing home menu entry to the Recipes category and sets the Cassiopeia site title. The header logo comes from the extension and the animated loader comes from Joomla.

The installer also hides the public login module, moves the menu to the header and installs [Cassiopeia styles](installer/css/user.css) with four [original recipe illustrations](installer/css/recipe-lab). The artwork loads locally.

The browser PHP runtime lacks `GLOB_BRACE` and MySQLi. In the sandbox copy of FLEXIcontent 5.5 the installer changes a LESS lookup from `*.{less}` to `*.less` and routes the direct listing queries through Joomla’s database driver. The downloaded package and Playground engine stay unchanged. Recheck these two adjustments when adopting a new FLEXIcontent version.

To rebuild the sample ZIP, run `bash site/installer/build.sh` with Info-ZIP installed. Update its SHA-256 in `site/deploys/flexicontent.json` before publishing the ZIP and recipe together. The [site profile](playground.json) controls the branding, immediate launch and toolbar reset. Keep the upstream workflow unchanged.

## Local preview

![Administrator on a fresh launch](screenshots/admin.png)

![Public home page after selecting Site](screenshots/site.png)

## Publish this fork

1. Keep the changes on `main` inside `site/`. Leave the root README and upstream workflows unchanged.
2. Set **Settings → Pages → Source** to **GitHub Actions**. Set the custom domain and wait for **Enforce HTTPS**. Keep Actions disabled until the domain is ready.
3. Use the organisation variable `PLAYGROUND_FORK_PAGES=true`. Check that the [published engine](https://playground.joomengine.org/src/site-features.mjs) includes the `immediate` and `toolbarReset` settings from [Playground #36](https://github.com/joomengine/playground/pull/36).
4. Enable **Publish fork playground**. Choose **Run workflow** on `main` for the first deployment. Open the URL under **Settings → Pages** after both jobs pass.

The four-hour publishing check picks up new Playground engines. Visitors keep their local data until they confirm a reset.

## Keep this demo current

[site/updates.json](updates.json) opts this demo into updates. [site/acceptance.json](acceptance.json) sets the browser checks. With `PLAYGROUND_FORK_PAGES=true`, enable **Refresh fork extensions** and **Sync fork with Playground** once those upstream workflows reach your fork.

The validated baseline is in [packages/](packages/). Builds check the SHA-256 of each archived ZIP and reuse matching demo ZIPs in `site/installer/`. Refresh runs check FLEXIcontent’s tagged release archive on GitHub daily for stable updates. A temporary checkout must restore the demo, show **Honey glazed carrots** in Admin and **Lemon chickpea salad** on Site, then return to Admin after Reset. Only passing changes reach `main` and trigger publication. A failed candidate leaves the working version in place.

With `"sync": true`, the fork checks upstream `main` every four hours and preserves `site/`. Set `PLAYGROUND_FORK_SYNC=false` to stop scheduled merges. For workflow changes, sync manually or supply the `PLAYGROUND_SYNC_TOKEN` secret with Contents and Workflows write access.

[How to customise the site folder](https://github.com/joomengine/playground/blob/main/docs/fork-playground.md)
