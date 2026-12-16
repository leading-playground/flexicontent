# Recipe Lab

[Open the demo](https://flexicontent.leading.name/) · [FLEXIcontent 5.5](https://github.com/FLEXIcontent/flexicontent-cck/releases/tag/v5.5) · [Deployment recipe](deploys/flexicontent.json)

A fresh visit opens **FLEXIcontent → Items** in the administrator. Inspect the four recipes, then open **Fields** to find **Main ingredient**. Select **Site** to browse the recipe catalogue and open **Lemon chickpea salad**. Use the reset arrow beside **Admin** to discard your local changes and start again.

The Joomla 6 recipe installs FLEXIcontent and a small [sample installer](installer/script.php). The installer prepares the Recipe type, form fields, access records, two ingredients and four articles on an empty site. It connects the existing home menu entry to the Recipes category and sets the Cassiopeia site title. The header logo comes from the extension and the animated loader comes from Joomla.

The installer also hides the public login module, moves the menu to the header and installs [Cassiopeia styles](installer/css/user.css) with four [original recipe illustrations](installer/css/recipe-lab). The artwork loads locally.

The browser PHP runtime lacks `GLOB_BRACE` and MySQLi. In the sandbox copy of FLEXIcontent 5.5 the installer changes a LESS lookup from `*.{less}` to `*.less` and routes the direct listing queries through Joomla’s database driver. The downloaded package and Playground engine stay unchanged. Recheck these two adjustments before updating FLEXIcontent.

To rebuild the sample ZIP, run `bash site/installer/build.sh` with Info-ZIP installed. Update its SHA-256 in `site/deploys/flexicontent.json` before publishing the ZIP and recipe together. The [site profile](playground.json) controls the branding, immediate launch and toolbar reset. Keep the upstream workflow unchanged.

## Local preview

![Administrator on a fresh launch](screenshots/admin.png)

![Public home page after selecting Site](screenshots/site.png)

## Publish this fork

1. Keep the changes on `main` inside `site/`. Leave the root README and upstream workflows unchanged.
2. Set **Settings → Pages → Source** to **GitHub Actions**. Set the custom domain and wait for **Enforce HTTPS**. Keep Actions disabled until the domain is ready.
3. Use the organisation variable `PLAYGROUND_FORK_PAGES=true`. Check that the [published engine](https://playground.joomengine.org/src/site-features.mjs) includes the `immediate` and `toolbarReset` settings from [Playground #36](https://github.com/joomengine/playground/pull/36).
4. Enable **Publish fork playground**. Choose **Run workflow** on `main` for the first deployment. Open the URL under **Settings → Pages** after both jobs pass.

The four-hour check picks up a newly published Playground engine. The demo's installer versions stay pinned. To update an extension, verify the latest stable Joomla 6 package, replace the URL and SHA-256 together, and test the administrator and public pages with the compatibility plugin off. Existing local data stays in the browser until you confirm a reset.

[How to customise the site folder](https://github.com/joomengine/playground/blob/main/docs/fork-playground.md)
