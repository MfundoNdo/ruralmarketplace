# Local Clothing Market

A simple C2C clothing marketplace for rural and township users.

## Live Website

Open the hosted project here: [Local Casual Market](https://localcasualmarket.infinityfreeapp.com/)

## Final Documentation

The final project documentation is available at `docs/final-documentation.md`. It includes setup instructions, screenshots, database structure, diagrams, testing evidence, and known limitations.

## Open The Static Preview

Open `index.html` in a browser. It includes browsing clothing, SVG listing placeholders, item details, reporting links, and posting a listing preview.

## Host The PHP Version On InfinityFree

1. Create an InfinityFree hosting account and choose a free subdomain.
2. Create a MySQL database in the InfinityFree control panel.
3. Open InfinityFree phpMyAdmin and import `schema.sql`.
4. Copy `db-config.example.php` to `db-config.php`.
5. Update `db-config.php` with the InfinityFree database host, database name, username, password, and port.
6. Upload the project files into the InfinityFree `htdocs` folder.
7. Open the hosted `auth.php`, `index.php`, and `admin/` routes in a browser.

Keep `db-config.php` private because it contains hosting database credentials.

## Run The PHP Version Locally

1. Copy this folder into your XAMPP `htdocs` folder.
2. Open phpMyAdmin and import `schema.sql`.
3. Make sure MySQL is running.
4. For the standalone local server, run `.\start-local.ps1` from PowerShell. It configures a writable project upload-temp folder and serves the app at `http://127.0.0.1:4350/`.
5. Alternatively, use Apache and open `http://localhost/rural-clothing-marketplace/index.php`.
6. Open login/register at `auth.php`, login with the seeded admin account, then open the `admin/` route.

The PHP version uses these default database settings:

- Database: `local_clothing_market`
- User: `root`
- Password: empty
- Host: `localhost`

You can change them with environment variables: `DB_HOST`, `DB_NAME`, `DB_USER`, and `DB_PASS`.

When a user registers through `auth.php`, the account is saved in the MySQL `users` table. Passwords are stored with PHP's `password_hash()` function, not as plain text.

If MySQL is not running, the PHP app now keeps newly registered fallback accounts in `storage/demo-users.json`. That makes local testing persistent across logouts and browser sessions, but the proper database setup for the project is still MySQL plus `schema.sql`.

The admin route uses the logged-in user's role. Only accounts with the `admin` role can open the dashboard or perform moderation actions.

The admin dashboard includes category management. Admin users can add categories and activate or hide existing categories. Hidden categories are removed from the marketplace filter and seller listing form, but existing listings keep their saved category values for history and moderation.

Seeded demo accounts use the password `password`:

- `admin@localmarket.test`
- `seller@localmarket.test`
- `buyer@localmarket.test`

## Listing Images

The PHP version supports one optional image upload when a seller creates a listing. Uploaded images are stored in `storage/uploads/listings/`, linked through the `listing_images` table, and shown on marketplace cards, item detail views, and admin review rows.

Current image handling:

- One image per new listing.
- Supported upload types: JPG, PNG, WebP, and GIF.
- Phone photos are previewed and resized in the browser when possible.
- Maximum final upload size: 5 MB.
- If a seller does not upload an image, the listing uses the existing category SVG placeholders from `assets/img/`.
- Admin thumbnails use `listing-image.php`, which safely serves the saved photo and falls back to the category image if the original file is missing.
- Admin users can click a thumbnail to open the full clothing photo in a new tab.

## Database Structure

`schema.sql` creates the `local_clothing_market` MySQL database required by the project document. It includes tables for:

- `roles` and `users` for buyer, seller, and admin accounts.
- `categories` for clothing groups such as school uniforms, shoes, jackets, baby clothes, workwear, and casual wear.
- `listings` for clothing items, including size, price, condition, location, seller contact, approval status, and category links.
- `listing_images` for item photos.
- `reports` for suspicious or inappropriate listings.
- `contact_requests` for buyers who want to contact a seller through a simple request form.
- `admin_actions` for admin approval, removal, report review, and user moderation decisions.

Importing `schema.sql` resets these project tables and adds sample data, so use it when setting up or refreshing the project database.
