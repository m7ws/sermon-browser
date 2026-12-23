# Sermon Browser (M7 copy)

A temporary, maintained copy of the discontinued [Sermon Browser](https://wordpress.org/plugins/sermon-browser/) WordPress plugin by Mark Barnes. It works with PHP 7.4 to 8.5 and includes security fixes. Licensed under the GPLv3 or later, like the original.

## Installing

Download `sermon-browser.zip` from the [latest release](https://github.com/m7ws/sermon-browser/releases/latest), then upload it in WordPress under **Plugins > Add New > Upload Plugin**. If the original plugin is already installed, choose **Replace current with uploaded**. Sermons, settings and templates are kept.

After that, new releases appear on the WordPress Plugins and Updates pages.

> Don't use the plugin's own **Sermons > Uninstall** page to swap versions. It deletes all sermon data.

## Releasing an update

1. Change the version in two places in `sermon.php`: the `Version:` header and `SB_CURRENT_VERSION`.
2. Add a changelog entry to `readme.txt`, then commit and push.
3. Tag it: `git tag v0.46.1 && git push origin v0.46.1`

GitHub Actions builds the zip and publishes the release. Sites notice within about 12 hours, or straight away with **Dashboard > Updates > Check again**.
