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

## Stopping the local site

When finished, return to Local and click **Stop site**. The site and its database remain available for the next session.

## Troubleshooting

- **Theme does not appear:** Confirm that `style.css` is directly inside `terminal-database-theme`, not inside an extra nested folder.
- **Changes are not visible:** Hard-refresh the browser and confirm that the correct Local site is running and the theme is active.
- **Missing content or settings:** Make sure you are using the intended local site's database and media files. A theme repository does not normally include the WordPress database or uploads.
