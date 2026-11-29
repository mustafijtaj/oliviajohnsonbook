# oliviajohnsonbook

Author website for Olivia Johnson and her memoir *Sunlight & Storms*.
Live at https://oliviajohnsonbook.com (Hostinger, deployed from this repo's `main` branch).

Plain HTML, no build step:

- `index.html` – the homepage
- `thank-you.html` – shown after a newsletter signup
- `subscribe.php` – newsletter signup: saves to `data/subscribers.csv` and emails Olivia
- `data/` – signup list, blocked from the web by `data/.htaccess` (the CSV is not in git)
- `.htaccess` – forces https, hides repo files
- `images/` – cover, photos, paintings and logo
- `robots.txt`, `sitemap.xml` – for search engines

Pushing to `main` updates the live site through Hostinger's Git auto-deploy webhook.
`wrangler.jsonc` / `.assetsignore` are only for the Cloudflare preview copy.
