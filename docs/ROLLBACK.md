# Rolling back Performant Table of Contents

Read this before you update or remove the plugin. Deleting the plugin from the Plugins screen runs `uninstall.php`, which removes its settings (see "What it leaves behind"). Going back to an older version does not need a delete.

## Before you update

Keep the zip of the version you run now. WordPress.org's plugin page, under **Advanced View**, lists the older versions as zips.

## Going back to the previous zip

1. Go to **Plugins** and **Deactivate** Performant Table of Contents. Do not click **Delete**.
2. Upload the older zip with **Plugins → Add New → Upload Plugin**, and when WordPress asks, choose **Replace current with uploaded**.
   Or, with the plugin deactivated, replace the folder `wp-content/plugins/performant-table-of-contents/` by hand (FTP, SFTP or your host's file manager).
3. Activate the plugin.
4. Open a page that has a list and check that the list prints, then open **Settings → Table of Contents**.

If you have already deleted the plugin, its settings are gone unless "Keep data when the plugin is deleted" was ticked. Post content is untouched either way.

**Not yet checked:** the 0.2.0 code in this repository writes its settings into the same option as 0.1.0 and adds new keys to it. The 0.1.0 code is not in this repository, so this note does not show how it reads a settings option written by 0.2.0. After a rollback, check a list on a test page and the settings screen.

## What the plugin leaves behind

| Where | What | Deactivate | Delete (uninstall), without "keep data" | Delete, with "keep data" |
| --- | --- | --- | --- | --- |
| Option `perftoc_settings` | All settings, including "keep data" | Kept | Removed | Kept |
| Option `perftoc_db_version` | The version of the settings' format | Kept | Removed | Kept |
| Post meta `_perftoc_off` | The "no table of contents" choice on a post | Kept | Removed, on every site | Kept |

The plugin creates no database tables, no scheduled events (cron), no transients and no user data. It makes no outside requests.

Uninstall checks "keep data" on each site of a network, so each site keeps or removes its own data (`uninstall.php`). Activation and the upgrade check write these options (`src/Lifecycle.php`).

## What stays in your posts

Uninstall never edits post content. These stay after deactivation and after deletion:

- **Heading ids.** When a post with the block, or of a type ticked in the settings, is saved, the plugin adds an `id` to each heading from H2 to H6 that has none. These are ordinary ids. Links to a section keep working after a rollback.
- **Block comments** `<!-- wp:performant-table-of-contents/toc -->` and the `[perftoc]` shortcode text. Nothing else reads them without the plugin.

## What deactivating stops

- Lists stop printing on the front end. Heading ids and settings stay.
- A Table of Contents block prints nothing while the plugin is off.
- The `[perftoc]` shortcode shows as plain text while the plugin is off.
- Editing a post with the plugin off writes no heading ids.

Reactivating the plugin restores the lists with the same settings.

## Checks before a release

- `uninstall.php` and `src/Lifecycle.php` (`Lifecycle::registry()`) list the same options and meta keys. A test keeps them equal.
- If a release adds a stored option, a table, a cron event or a transient, add it to this table and to `uninstall.php` in the same pull request.
