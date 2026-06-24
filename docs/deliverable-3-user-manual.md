# Deliverable 3 User Manual

Project: Local Casual Market  
System type: Rural and township C2C clothing marketplace  
Prepared for: Deliverable 3  
Date: 13 June 2026

## 1. Purpose

This user manual explains how to set up and use Local Casual Market. The system allows community members to browse affordable clothing, register an account, submit clothing listings, contact sellers, report listings, and manage marketplace moderation through an administrator dashboard.

The manual is written for three user groups:

- Buyers who want to find clothing and contact sellers.
- Sellers who want to submit clothing items for approval.
- Administrators who manage listings, reports, users, roles, and categories.

## 2. System Overview

Local Casual Market is a local web application built with HTML, CSS, JavaScript, PHP, and MySQL. It has a static preview version for quick viewing and a functional PHP version for real login, database, listing, reporting, contact request, and admin workflows.

| Version | Main file | Purpose |
|---|---|---|
| Static preview | `index.html` | Shows the interface and front-end interactions without database persistence. |
| PHP version | `index.php` | Runs the functional marketplace with accounts, listings, images, and moderation. |
| Authentication | `auth.php` | Allows users to login or create buyer and seller accounts. |
| Profile | `profile.php` | Allows logged-in users to update contact details and account type. |
| Admin dashboard | `admin/` | Allows administrator users to approve listings, review reports, manage users, assign roles, and manage categories. |

## 3. Technical Stack

The platform uses a simple web stack suitable for a hosted C2C marketplace demonstration.

| Layer | Technology | How it is used |
|---|---|---|
| Structure | HTML5 | Builds the marketplace pages, authentication forms, profile screen, and admin dashboard. |
| Styling | CSS3 | Provides responsive layouts, listing cards, forms, navigation, and admin interface styling. |
| Client-side behaviour | JavaScript | Supports front-end tab and static preview interactions. |
| Server-side logic | PHP | Handles login, registration, sessions, listing creation, profile updates, reports, contact requests, image uploads, and admin actions. |
| Database | MySQL / MariaDB | Stores users, roles, categories, listings, listing images, reports, contact requests, and admin actions. |
| Live web hosting | InfinityFree | Hosts the PHP and MySQL version online for the final presentation. |
| Local development server | XAMPP, WAMP, MAMP, or PHP built-in server | Optional local testing environment before uploading to InfinityFree. |
| Data setup | `schema.sql` | Creates and seeds the `local_clothing_market` database. |
| Media storage | Local filesystem | Stores uploaded listing images in `storage/uploads/listings/`. |

## 4. System Features

The system includes features for both marketplace customers and administrators.

| User group | Core features |
|---|---|
| Buyers / customers | Register, login, browse approved listings, filter listings, view item details, send seller contact requests, and report unsuitable listings. |
| Sellers | Register, login, submit clothing listings, upload one item photo, add seller contact details, and wait for admin approval before the item appears publicly. |
| Administrators | Approve or remove listings, review reports, suspend or restore users, update user roles, manage categories, and view the admin action log. |

## 5. User Roles

| Role | What the user can do |
|---|---|
| Buyer | Browse listings, filter products, view item details, send contact requests, and report suspicious listings. |
| Seller | Register, login, submit clothing listings, upload one item image, and update seller profile details. |
| Administrator | Approve or remove listings, review reports, suspend or restore users, update user roles, manage categories, and view moderation activity. |

## 6. Requirements

To run the functional PHP version, the computer should have:

- A modern browser such as Chrome, Edge, or Firefox.
- An InfinityFree hosting account for live deployment.
- Access to the InfinityFree File Manager or FTP.
- Access to InfinityFree MySQL Databases and phpMyAdmin.
- Optional: XAMPP, WAMP, MAMP, or another local server package for testing before uploading.

The static preview can be opened directly in a browser and does not require PHP or MySQL.

## 7. Opening The System

### 7.1 Open The Static Preview

1. Open the `rural-clothing-marketplace` folder.
2. Double-click `index.html`, or open it from a browser.
3. Use the preview to view the marketplace layout and sample interactions.

The static preview is useful for viewing the design, but it does not save real database changes.

### 7.2 Pre-Presentation Hosting Setup On InfinityFree

This section documents how the site was hosted before the live presentation. If the hosted link has already been sent to the lecturer, these setup steps do not need to be repeated during the presentation. During the live presentation, open the hosted URL and demonstrate the system features listed in Section 19.

1. Create or login to an InfinityFree account.
2. Create a new hosting account and choose a free subdomain, or connect an existing domain.
3. Open the hosting account control panel.
4. Open MySQL Databases and create a new database.
5. Write down the database host, database name, database username, and database password shown by InfinityFree.
6. Open phpMyAdmin from the InfinityFree control panel.
7. Select the new database and import `schema.sql`.
8. In the project folder, copy `db-config.example.php` and rename the copy to `db-config.php`.
9. Edit `db-config.php` and replace the example values with the InfinityFree database details.
10. Upload the project files to the InfinityFree `htdocs` folder using File Manager or FTP.
11. Open the hosted site URL in a browser.
12. Open `auth.php` on the hosted site and login with a demo account.
13. Open `index.php` for the marketplace and `admin/` for the admin dashboard.

Important upload notes:

- Upload the PHP files, `assets` folder, `admin` folder, `storage` folder, `schema.sql`, and `db-config.php`.
- Do not upload real database passwords in screenshots or public documentation.
- If `db-config.php` is missing, the project falls back to local database defaults.
- If the database connection fails, the site may show demo fallback data instead of the hosted MySQL data.

InfinityFree database configuration uses the values from `db-config.php`:

| Setting | Example value |
|---|---|
| Host | `sqlXXX.infinityfree.com` |
| Database | `if0_00000000_local_clothing_market` |
| User | `if0_00000000` |
| Password | Your InfinityFree MySQL password |
| Port | `3306` |

After uploading, the live URLs will normally follow this pattern. Replace `your-subdomain` with the real InfinityFree subdomain used for the submission.

| Page | Hosted URL pattern |
|---|---|
| Login / Register | `https://your-subdomain.infinityfreeapp.com/auth.php` |
| Marketplace | `https://your-subdomain.infinityfreeapp.com/index.php` |
| Admin dashboard | `https://your-subdomain.infinityfreeapp.com/admin/` |

### 7.3 Optional Local Testing With XAMPP

1. Copy the `rural-clothing-marketplace` folder into the XAMPP `htdocs` folder.
2. Open the XAMPP Control Panel.
3. Start Apache.
4. Start MySQL.
5. Open phpMyAdmin in the browser.
6. Import `schema.sql`.
7. Open `http://localhost/rural-clothing-marketplace/auth.php`.
8. Login with a demo account, or register a new buyer or seller account.
9. Open `http://localhost/rural-clothing-marketplace/index.php` to use the marketplace.

Default local database settings:

| Setting | Value |
|---|---|
| Database | `local_clothing_market` |
| Host | `localhost` |
| Port | `3306` |
| User | `root` |
| Password | empty |

## 8. Demo Accounts

The seeded demo accounts all use the password `password`.

| Role | Email | Password |
|---|---|---|
| Admin | `admin@localmarket.test` | `password` |
| Seller | `seller@localmarket.test` | `password` |
| Buyer | `buyer@localmarket.test` | `password` |

Use the admin account when testing approval, reporting, user management, role management, and category management.

## 9. Main Navigation

The top navigation changes depending on whether the user is logged in and what role the user has.

| Navigation item | Purpose |
|---|---|
| Browse | Opens the approved marketplace listings. |
| Sell | Opens the listing submission form. |
| Profile | Opens the logged-in user's profile page. |
| Admin | Opens the admin dashboard. This appears for administrator accounts only. |
| Login | Opens the login and registration page. |
| Logout | Ends the current user session. |

On smaller mobile screens, the same pages remain available, but the layout stacks vertically for easier reading.

## 10. Registering An Account

![Login and registration screen](../prototype-screenshots/main-website-desktop.png)

1. Open `auth.php`.
2. Select Register.
3. Enter full name, phone number, email address, account type, password, and password confirmation.
4. Choose Buyer if the user mainly wants to browse and contact sellers.
5. Choose Seller if the user wants to submit clothing items.
6. Select Create account.

Important rules:

- The email address must be valid.
- The password must be at least 6 characters.
- The password and confirmation must match.
- A normal user can register only as a buyer or seller. Admin accounts are seeded through the database.

After successful registration, the system logs the user in and redirects them to the marketplace.

## 11. Logging In And Out

### Login

1. Open `auth.php`.
2. Select Login.
3. Enter the account email address.
4. Enter the password.
5. Select Login.

If the login details are correct, the user is taken to the marketplace.

### Logout

1. Select Logout from the top navigation.
2. The system clears the current session.
3. The user can login again from `auth.php`.

If a suspended account tries to login, the system shows a message telling the user to contact an administrator.

## 12. Buyer Guide

### 12.1 Browse Clothing Listings

![Marketplace browsing screen](../prototype-screenshots/main-website-desktop.png)

1. Open `index.php`.
2. Go to Browse.
3. Review the available approved listings.
4. Each listing card shows the item image, name, category, size, price, condition, location, and seller contact detail.

Only approved listings appear in the marketplace browsing area.

### 12.2 Filter Listings

Use the filter form at the top of the browsing section.

1. Enter a search term such as an item name, size, or area.
2. Optionally choose a category, size, condition, or location.
3. Optionally enter a minimum price or maximum price.
4. Select Apply filters.
5. Select Clear to remove filters and return to all approved listings.

If no items match the filter, the system shows a no matching items message.

### 12.3 View Item Details

1. Find a listing in the Browse section.
2. Select View.
3. Review the detailed item description, price, size, condition, location, collection information, and seller contact details.
4. Select Back to browse to return to the listing grid.

### 12.4 Send A Contact Request

Buyer accounts can send a contact request from the item detail view.

1. Login as a buyer.
2. Open a listing detail view.
3. Complete the contact request form with name, phone, email, and message.
4. Select Send request.

The system saves the request so the seller can follow up outside the system.

### 12.5 Report A Listing

Use reporting when an item looks suspicious, inappropriate, unavailable, or misleading.

1. Open the listing card or listing detail view.
2. Select Report or Report listing.
3. The system saves the report for administrator review.

Reported items appear in the admin dashboard under reported listings.

## 13. Seller Guide

### 13.1 Submit A Clothing Listing

1. Login as a seller.
2. Open `index.php`.
3. Go to Sell.
4. Enter the item name.
5. Choose a category.
6. Enter the size.
7. Enter the price in rand.
8. Enter the collection or selling location.
9. Choose the condition.
10. Enter the seller contact number.
11. Add a short description.
12. Optionally upload one item photo.
13. Select Submit for approval.

The listing is saved as pending. It will not appear in the public marketplace until an administrator approves it.

### 13.2 Listing Image Rules

| Rule | Value |
|---|---|
| Images per new listing | One image |
| Supported formats | JPG, PNG, WebP, GIF |
| Maximum size | 2 MB |
| Storage folder | `storage/uploads/listings/` |
| Fallback image | Category placeholder from `assets/img/` |

If the seller does not upload an image, the system uses a category placeholder image.

### 13.3 Good Listing Tips

- Use a clear item name such as `White school shirt bundle`.
- Set a realistic price.
- Mention condition honestly.
- Include the collection area in the location field.
- Add useful description details such as colour, fit, school grade, defects, or collection notes.
- Use a contact number that buyers can reach.

### 13.4 Mobile Use

The interface adapts for smaller phone screens so users can still login, browse, and use forms without a desktop computer.

![Mobile login screen](../prototype-screenshots/main-website-smartphone.png)

![Mobile marketplace screen](../prototype-screenshots/main-website-smartphone.png)

## 14. Profile Guide

The Profile page lets logged-in users update their account details.

1. Login.
2. Select Profile from the top navigation.
3. Review the current email, phone number, account type, and status.
4. Update full name, phone number, email, and location if needed.
5. Buyer and seller users may switch account type between Buyer and Seller.
6. Select Save profile.

Admin accounts keep the admin role and cannot change themselves into a buyer or seller from the profile page.

## 15. Admin Guide

### 15.1 Open The Admin Dashboard

![Admin dashboard screen](../prototype-screenshots/admin-website-desktop.png)

1. Login with `admin@localmarket.test`.
2. Use the password `password`.
3. Select Admin from the top navigation, or open the hosted `admin/` URL, for example `https://your-subdomain.infinityfreeapp.com/admin/`.

Only administrator accounts can access the admin dashboard. Non-admin users see an access message.

### 15.2 Dashboard Overview

The admin dashboard shows a summary of:

- Total products.
- Pending products.
- Open reports.
- Active users.
- Suspended users.
- Active categories.

It also shows recent products, items needing attention, and recent admin actions.

### 15.3 Manage Products

Open the Manage products tab to review pending and reported listings.

Pending listings:

1. Review the item name, image, category, size, price, location, and seller contact.
2. Select Approve if the listing is suitable.
3. Select Remove if the listing should not go live.

Reported listings:

1. Review the report reason and listing details.
2. Select Mark reviewed if no marketplace action is required.
3. Select Remove listing if the product should be removed after the report.

All products:

- Use this section to review recent products and their current status, such as approved, pending, or removed.

### 15.4 Manage Users

Open the Manage users tab to moderate user accounts.

1. Review each user's name, role, email, phone number, joining date, listing count, and status.
2. Select Suspend to block a problematic user from normal use.
3. Select Restore to reactivate a suspended user.

The current admin account and other admin users are protected from suspension in this area.

### 15.5 Manage Roles

Open the Manage roles tab to update account roles.

1. Find the user in the role assignment list.
2. Choose Buyer, Seller, or Admin from the role dropdown.
3. Select Update.

The logged-in admin cannot change their own admin role while logged in.

### 15.6 Manage Categories

Open the Categories tab to add, hide, or activate clothing categories.

Add a category:

1. Enter a category name.
2. Enter a short description.
3. Select Save category.

Hide or activate a category:

1. Find the category in the category list.
2. Select Hide to stop it from being used for new listings.
3. Select Activate to make it available again.

Hidden categories are removed from marketplace filters and seller listing forms, but old listings keep their saved category values for history and moderation.

### 15.7 Admin Action Log

The dashboard records moderation activity such as listing approvals, listing removals, report reviews, user suspensions, user restorations, and category changes. Use this log to confirm recent admin work.

## 16. Screenshot Evidence

The screenshots in this manual support the operational guide by showing the main web application interfaces used during the walkthrough.

| Screenshot | File used | Related manual section |
|---|---|---|
| Login and registration screen | `prototype-screenshots/main-website-desktop.png` | Registering, login, and logout |
| Marketplace browsing screen | `prototype-screenshots/main-website-desktop.png` | Buyer browsing, filtering, viewing, reporting |
| Mobile login screen | `prototype-screenshots/main-website-smartphone.png` | Mobile access and authentication |
| Mobile marketplace screen | `prototype-screenshots/main-website-smartphone.png` | Mobile browsing |
| Admin dashboard screen | `prototype-screenshots/admin-website-desktop.png` | Admin moderation walkthrough |

## 17. Basic Safety Guidance

Local Casual Market does not include online payment, delivery tracking, or in-app chat. Buyers and sellers should:

- Confirm item availability before travelling.
- Meet in a safe public place.
- Check the item before paying.
- Avoid sharing unnecessary personal information.
- Report suspicious listings.
- Keep passwords private.

## 18. Troubleshooting

| Problem | Likely cause | Fix |
|---|---|---|
| The static preview does not save data | `index.html` is only a preview | Use `index.php` with PHP and MySQL for saved data. |
| Login fails | Wrong email or password | Check the email address and password. Demo accounts use `password`. |
| Suspended account cannot login | Admin suspended the account | Ask an administrator to restore the account. |
| Hosted site does not load | Files were uploaded to the wrong folder | Upload the project files into the InfinityFree `htdocs` folder. |
| Database connection fails on InfinityFree | `db-config.php` has incorrect database details | Check the InfinityFree MySQL host, database name, username, password, and port. |
| Database connection fails locally | MySQL is off or local settings are wrong | Start MySQL and check `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, and `DB_PASS`. |
| Tables are missing in phpMyAdmin | `schema.sql` was not imported | Import `schema.sql` again. |
| New listing does not appear in Browse | Listing is still pending | Login as admin and approve the listing. |
| Uploaded image does not show | Unsupported file, large file, or missing upload folder | Use JPG, PNG, WebP, or GIF under 2 MB and confirm `storage/uploads/listings/` exists. |
| Admin link does not appear | User is not an admin | Login with `admin@localmarket.test`. |
| Filters show no results | Search criteria are too narrow | Clear filters or use a broader search. |

## 19. Deliverable 3 Completion Checklist

Use this checklist during the live presentation after the site has already been hosted and the link has been shared with the lecturer:

1. Open the hosted InfinityFree link in the browser.
2. Login with the buyer demo account.
3. Browse and filter approved clothing listings.
4. Open an item detail view.
5. Send a contact request.
6. Report a listing.
7. Logout.
8. Login with the seller demo account.
9. Submit a new clothing listing with an optional image.
10. Logout.
11. Login with the admin demo account.
12. Approve or remove the pending listing.
13. Review the reported listing.
14. Suspend and restore a non-admin user.
15. Add, hide, or activate a category.
16. Confirm the admin action log has recorded the actions.

## 20. Rubric Coverage Summary

| Deliverable 3 requirement | Where it is covered in this manual |
|---|---|
| Technical Stack | Section 3 lists HTML, CSS, JavaScript, PHP, MySQL/MariaDB, local server tools, schema setup, and media storage. |
| System Features | Section 4 breaks down buyer/customer, seller, and administrator functionality. |
| Operational Guide | Sections 7 to 15 explain pre-presentation InfinityFree hosting, optional local setup, account access, buyer workflows, seller workflows, profile use, and admin workflows step by step. |
| Screenshots | Sections 10, 12, 13, 15, and 16 include screenshot evidence for the main user and admin interfaces. |
| Presentation preparation | Section 19 provides a checklist for demonstrating the InfinityFree hosted platform. |

## 21. Known Limitations

- The system is intended for local academic demonstration use.
- It does not process payments.
- It does not include delivery or collection scheduling.
- It does not include in-app chat.
- It supports one image per listing.
- It does not include password reset or email verification.
- Admin accounts are seeded through the database rather than public registration.
- The application should be strengthened with CSRF protection, automated tests, and production security configuration before real public deployment.
