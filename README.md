# Terminal Database WordPress Theme

This repository contains the custom **Terminal Database** WordPress theme. It provides the site's terminal-style layouts, page templates, stylesheets, JavaScript, and SVG/PHP logo components.

The theme is designed to run inside a local WordPress site managed with [Local](https://localwp.com/).

## Requirements

- Local installed on your computer
- A local WordPress site created or imported in Local
- This theme directory placed inside that site's WordPress installation

## Run the theme locally with Local

1. Open **Local** and start the relevant WordPress site.
2. In Local, open the site's folder using **Go to site folder**. The theme belongs at:

   ```text
   app/public/wp-content/themes/terminal-database-theme
   ```

3. Copy or clone this repository into the `wp-content/themes` directory. The final path should contain this file:

   ```text
   app/public/wp-content/themes/terminal-database-theme/style.css
   ```

4. Click **Open site** in Local to view the local WordPress site.
5. Open the WordPress admin area at **Open site → Admin**, or visit:

   ```text
   <local-site-url>/wp-admin
   ```

6. Go to **Appearance → Themes**, find **Terminal Database**, and click **Activate**.
7. Visit the site and refresh the browser after making theme changes. WordPress will load PHP, CSS, JavaScript, and template changes from this directory.

## Development notes

- The main theme metadata is in `style.css`.
- Theme behaviour and asset loading are handled in `functions.php`.
- Page-specific templates include files such as `page-arena.php`, `page-studio.php`, and `page-writing.php`.
- JavaScript files are stored in the `js/` directory.
- Keep this repository inside `wp-content/themes`; do not replace WordPress core files.

## Digital Garden integration

The Digital Garden is a standalone theme feature. `functions.php` loads
`research-os-garden/research-os-garden.php`; the page, archive, and detail
templates all reuse `studio-header.php` as the only header.

WordPress owns the hosted runtime and combines two cached sources:

- Are.na supplies paper summaries, topic channels, membership, and ordering.
- An approved public-graph import supplies database-only entities and typed
  relationships.

The visitor-facing page never contacts Are.na or a local Research_OS process.
Manual and scheduled server-side refreshes store Are.na data as
`literature_note` and `research_topic` posts plus a normalized snapshot in the
WordPress database. The last successful cache remains public when a later
refresh fails.

Open **Appearance → Research Garden** to configure the Are.na root and Papers
channels, select a refresh interval, run a manual refresh, inspect cache status,
or upload an approved public graph JSON file. Private/closed channels can use a
read-only token defined outside Git in `wp-config.php`:

```php
define('TD_GARDEN_ARENA_TOKEN', 'read-only-token');
```

The equivalent server environment variable is also supported. The token is
used only in server-side requests and is never emitted to browser JavaScript.

For automated approved-graph delivery, send an authenticated `PUT` request to:

```text
/wp-json/terminal-database/v1/research-garden/graph
```

See [docs/RESEARCH_GARDEN.md](docs/RESEARCH_GARDEN.md) for the source model,
public graph envelope, hashing contract, refresh behavior, and deployment
boundary.

For local preview, assign the **Research Garden** page template to the garden
page and place `[research_os_garden]` in its content (or leave content empty;
the template renders the shortcode). Check the network, both indexes, a detail
record, reciprocal topic/literature links, keyboard dialog behavior, and the
graph fallback in the local site.

## Stopping the local site

When finished, return to Local and click **Stop site**. The site and its database remain available for the next session.

## Troubleshooting

- **Theme does not appear:** Confirm that `style.css` is directly inside `terminal-database-theme`, not inside an extra nested folder.
- **Changes are not visible:** Hard-refresh the browser and confirm that the correct Local site is running and the theme is active.
- **Missing content or settings:** Make sure you are using the intended local site's database and media files. A theme repository does not normally include the WordPress database or uploads.
