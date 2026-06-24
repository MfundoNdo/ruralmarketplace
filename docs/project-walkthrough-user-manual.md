# Project Walkthrough User Manual

Project: Local Casual Market  
System type: Rural and township C2C clothing marketplace  
Prepared for: Project walkthrough and assessment presentation  
Date: 24 June 2026  
Audience: Student presenter, marker, buyers, sellers, and administrators  
Application: Static preview and functional PHP marketplace

## 1. Purpose

This manual helps you walk through the Local Casual Market project in a clear order. It is written as a practical guide for demonstrating the project, explaining the files, showing the main user journeys, and answering common setup or troubleshooting questions.

Use it when you need to present the project, test the project before submission, or revise how each part of the system works.

## 2. Project Summary

Local Casual Market is a simple consumer-to-consumer clothing marketplace for rural and township communities. It allows community members to browse affordable casual clothing, register an account, submit clothing listings, contact sellers, report unsuitable listings, and let administrators moderate marketplace activity.

The project includes two usable versions:

| Version | Main file | Use during walkthrough |
|---|---|---|
| Static preview | `index.html` | Show the design quickly without login, PHP, or a database. |
| Functional PHP version | `index.php` | Demonstrate real login, listing submission, reports, contact requests, profile updates, and admin moderation. |
| Authentication | `auth.php` | Demonstrate login and registration. |
| Profile | `profile.php` | Demonstrate account detail and account type updates. |
| Admin dashboard | `admin/` | Demonstrate product, report, user, role, and category management. |

## 3. Main Users And Roles

| Role | Main purpose | What to demonstrate |
|---|---|---|
| Buyer | Finds clothing and contacts sellers. | Browse listings, filter items, view item details, send a contact request, and report a listing. |
| Seller | Posts clothing items for approval. | Login, open the Sell tab, complete listing details, upload an optional photo, and submit for approval. |
| Administrator | Keeps the marketplace safe and organised. | Approve or remove listings, review reports, suspend or restore users, update roles, manage categories, and check the action log. |

## 4. Technology Stack

| Layer | Technology | Project use |
|---|---|---|
| Frontend structure | HTML5 | Builds the marketplace, authentication, profile, and admin pages. |
| Styling | CSS3 | Controls the responsive layout, cards, forms, dashboard, and mobile display. |
| Client-side behaviour | JavaScript | Handles tab navigation, password visibility, and listing photo preview/resizing. |
| Backend logic | PHP | Handles sessions, login, registration, profile updates, listing submission, reports, contact requests, and admin actions. |
| Database | MySQL or MariaDB | Stores users, roles, categories, listings, images, reports, contact requests, and admin actions. |
| Local server | XAMPP or PHP built-in server | Runs the PHP version locally. |
| Hosting target | InfinityFree | Hosts the PHP and MySQL project online for submission or demonstration. |

## 5. Demo Accounts

Use these accounts when demonstrating the system. All seeded demo accounts use the password `password`.

| Role | Email | Password |
|---|---|---|
| Administrator | `admin@localmarket.test` | `password` |
| Seller | `seller@localmarket.test` | `password` |
| Buyer | `buyer@localmarket.test` | `password` |

For new registration, use a stronger password. The current registration form requires at least 12 characters, including uppercase and lowercase letters, a number, and a symbol.

## 6. Project Folder Guide

Open the `rural-clothing-marketplace` folder when explaining the project files.

| Folder or file | Purpose |
|---|---|
| `index.html` | Static marketplace preview. |
| `auth.html` | Static authentication preview. |
| `index.php` | Functional marketplace page with Browse and Sell tabs. |
| `auth.php` | Login and registration page. |
| `profile.php` | Logged-in user profile page. |
| `logout.php` | Ends the logged-in session. |
| `admin/index.php` | Administrator dashboard. |
| `assets/styles.css` | Main visual styling. |
| `assets/tabs.js` | Frontend tab behaviour. |
| `assets/auth.js` | Password visibility behaviour on login/register. |
| `assets/listing-photo.js` | Listing photo preview and client-side resizing. |
| `assets/img/` | Seed and placeholder clothing images. |
| `config.php` | Database connection, demo fallback data, sessions, image helpers, and shared functions. |
| `db-config.example.php` | Template for hosted database credentials. |
| `schema.sql` | Creates and seeds the MySQL database. |
| `start-local.ps1` | Starts the local PHP server on `http://127.0.0.1:4350/`. |
| `docs/` | Final documentation, diagrams, testing evidence, and manuals. |
| `prototype-screenshots/` | Desktop, tablet, and smartphone prototype screenshots. |
| `storage/uploads/listings/` | Stores uploaded listing photos. |

## 7. How To Run The Project

### 7.1 Static Preview

Use this when you only need to show the layout.

1. Open the `rural-clothing-marketplace` folder.
2. Double-click `index.html`.
3. Browse the static interface.
4. Explain that this version is for quick visual preview only and does not save database changes.

### 7.2 Functional Local Version

Use this when demonstrating real workflows.

1. Make sure XAMPP is installed.
2. Start MySQL if you want the database version.
3. Import `schema.sql` into phpMyAdmin.
4. Open PowerShell inside the project folder.
5. Run `.\start-local.ps1`.
6. Open `http://127.0.0.1:4350/auth.php`.
7. Login with one of the demo accounts.

The local script uses `C:\xampp\php\php.exe`, creates a writable upload temp folder in `storage\tmp`, and serves the project at `http://127.0.0.1:4350/`.

### 7.3 Hosted InfinityFree Version

Use this when presenting the hosted submission.

1. Create an InfinityFree hosting account.
2. Create a MySQL database in the InfinityFree control panel.
3. Open phpMyAdmin and import `schema.sql`.
4. Copy `db-config.example.php` to `db-config.php`.
5. Add the InfinityFree database host, database name, username, password, and port to `db-config.php`.
6. Upload the project files to the InfinityFree `htdocs` folder.
7. Open the hosted `auth.php`, `index.php`, and `admin/` pages in the browser.

Keep `db-config.php` private because it contains database credentials.

## 8. Recommended Walkthrough Order

Use this order when presenting the project from start to finish.

1. Introduce the problem and purpose.
2. Open the project folder and briefly explain the file structure.
3. Open the static preview to show the visual design.
4. Open the functional PHP version.
5. Login as the buyer and demonstrate browsing, filtering, viewing details, contact request, and reporting.
6. Logout and login as the seller.
7. Submit a new listing with an optional image.
8. Logout and login as the administrator.
9. Approve or remove the pending listing.
10. Review the reported listing.
11. Show user, role, category, and action log management.
12. Open the database or `schema.sql` and explain the main tables.
13. End with limitations and future improvements.

## 9. Opening Statement

You can use this short opening when starting the walkthrough:

Local Casual Market is a rural and township clothing marketplace. The goal is to make it easier for local users to buy and sell affordable casual clothing without needing a complex e-commerce system. Buyers can browse and contact sellers, sellers can submit listings for approval, and administrators can moderate products, users, reports, roles, and categories.

## 10. Buyer Walkthrough

Login as `buyer@localmarket.test` with password `password`.

### 10.1 Browse Listings

![Marketplace browsing screen](../prototype-screenshots/main-website-desktop.png)

1. Open `index.php`.
2. Select Browse.
3. Point out that only approved listings are shown.
4. Explain that each card includes the item image, name, category, size, condition, location, price, and seller contact.

### 10.2 Filter Listings

1. Use the search field to search by item, size, or area.
2. Choose a category, size, condition, or location.
3. Optionally enter a minimum or maximum price.
4. Select Apply filters.
5. Select Clear to reset the results.

Explain that filtering helps buyers quickly find clothing that is nearby, affordable, and the correct size.

### 10.3 View Item Details

1. Select View on a listing card.
2. Show the item image, description, price, size, condition, location, seller contact, and collection method.
3. Select Back to browse when finished.

### 10.4 Send Contact Request

1. Open a listing detail view.
2. Complete the contact request form.
3. Select Send request.
4. Explain that the request is stored for seller follow-up.

### 10.5 Report Listing

1. Select Report on a listing card or Report listing in the item details.
2. Explain that reported listings are sent to the admin dashboard for review.

## 11. Seller Walkthrough

Login as `seller@localmarket.test` with password `password`.

### 11.1 Submit Listing

1. Open `index.php`.
2. Select Sell.
3. Enter an item name.
4. Choose a category.
5. Enter size, price, location, condition, contact number, collection method, and description.
6. Optionally upload one item photo.
7. Select Submit for approval.

The listing is saved as pending. It does not appear in the public marketplace until an administrator approves it.

### 11.2 Listing Image Rules

| Rule | Current value |
|---|---|
| Images per new listing | One image |
| Supported types | JPG, PNG, WebP, GIF |
| Maximum final upload size | 5 MB |
| Storage folder | `storage/uploads/listings/` |
| Fallback | Category placeholder or seed image from `assets/img/` |

If the seller skips the upload, the app still creates the listing and uses a suitable category image.

## 12. Profile Walkthrough

Use any logged-in account.

1. Select Profile.
2. Show the account summary: email, phone, account type, and status.
3. Update name, phone, email, or location if needed.
4. For buyer and seller users, show that the account type can be changed between Buyer and Seller.
5. Explain that admin accounts keep the Admin role.

This page is useful because a normal user can switch between buying and selling without creating a second account.

## 13. Admin Walkthrough

Login as `admin@localmarket.test` with password `password`.

### 13.1 Dashboard Overview

![Admin dashboard screen](../prototype-screenshots/admin-website-desktop.png)

1. Open `admin/`.
2. Show the dashboard statistics: products, pending listings, reports, active users, suspended users, and active categories.
3. Explain that the dashboard gives the administrator a quick moderation overview.

### 13.2 Manage Products

1. Open Manage products.
2. Show pending listings.
3. Select Approve to publish a suitable listing.
4. Select Remove to reject an unsuitable listing.
5. Show reported listings.
6. Select Mark reviewed when no further action is needed.
7. Select Remove listing when a report should lead to removal.

### 13.3 Manage Users

1. Open Manage users.
2. Show the user name, role, email, phone, listing count, and status.
3. Suspend a non-admin user.
4. Restore the suspended user.
5. Explain that admin users are protected from suspension in this area.

### 13.4 Manage Roles

1. Open Manage roles.
2. Choose a user.
3. Change the role to Buyer, Seller, or Admin.
4. Select Update.
5. Explain that the logged-in admin cannot remove their own admin access.

### 13.5 Manage Categories

1. Open Categories.
2. Add a new clothing category with a short description.
3. Hide an active category.
4. Activate a hidden category.
5. Explain that hidden categories are removed from new listing forms and filters, while old listings keep their category history.

### 13.6 Admin Action Log

Show the admin action log after completing a few actions. Explain that it records approvals, removals, report reviews, suspensions, restorations, role changes, and category updates.

## 14. Database Walkthrough

Open `schema.sql` or phpMyAdmin and explain the main tables.

| Table | What it stores |
|---|---|
| `roles` | Buyer, seller, and admin role definitions. |
| `users` | Account details, password hashes, roles, statuses, phone numbers, emails, and locations. |
| `categories` | Clothing categories and active or hidden status. |
| `listings` | Clothing item details, seller details, category, price, condition, location, and approval status. |
| `listing_images` | Uploaded listing image paths and alt text. |
| `reports` | Buyer reports for suspicious or unsuitable listings. |
| `contact_requests` | Buyer messages and contact details for seller follow-up. |
| `admin_actions` | Moderation and management actions completed by admins. |

Important relationships to explain:

- One user can create many listings.
- One category can contain many listings.
- One listing can have an uploaded image.
- One listing can receive many reports.
- One listing can receive many contact requests.
- One administrator can perform many admin actions.

## 15. Screenshot Evidence

Use these files when showing evidence of responsive and functional testing.

| Screenshot | File |
|---|---|
| Main website desktop check | `prototype-screenshots/main-website-desktop.png` |
| Main website tablet check | `prototype-screenshots/main-website-tablet.png` |
| Main website mobile check | `prototype-screenshots/main-website-smartphone.png` |
| Admin dashboard desktop check | `prototype-screenshots/admin-website-desktop.png` |
| Main website desktop prototype | `prototype-screenshots/main-website-desktop.png` |
| Main website tablet prototype | `prototype-screenshots/main-website-tablet.png` |
| Main website smartphone prototype | `prototype-screenshots/main-website-smartphone.png` |
| Admin desktop prototype | `prototype-screenshots/admin-website-desktop.png` |
| Admin tablet prototype | `prototype-screenshots/admin-website-tablet.png` |
| Admin smartphone prototype | `prototype-screenshots/admin-website-smartphone.png` |

## 16. Troubleshooting

| Problem | Likely cause | Fix |
|---|---|---|
| Static preview does not save changes | `index.html` has no database connection | Use `index.php` with PHP and MySQL. |
| Login fails | Wrong account details | Use the demo accounts and password `password`. |
| Registration fails | Password is too weak | Use at least 12 characters with uppercase, lowercase, number, and symbol. |
| Admin page blocks access | User is not an administrator | Login with `admin@localmarket.test`. |
| New listing does not appear in Browse | Listing is pending | Approve it from the admin dashboard. |
| Uploaded image does not show | Unsupported file, large file, or missing upload folder | Use JPG, PNG, WebP, or GIF up to 5 MB and check `storage/uploads/listings/`. |
| Database connection fails | MySQL is not running or credentials are wrong | Start MySQL and check `db-config.php` or environment variables. |
| Tables are missing | `schema.sql` was not imported | Import `schema.sql` again in phpMyAdmin. |
| Hosted site cannot connect to database | InfinityFree credentials are incorrect | Recheck host, database name, username, password, and port in `db-config.php`. |
| User is suspended | Admin changed the user status | Restore the user from Manage users. |

## 17. Presentation Checklist

Use this checklist before presenting.

1. Open the project folder.
2. Confirm `schema.sql`, `index.php`, `auth.php`, `profile.php`, and `admin/index.php` are present.
3. Start the local server or open the hosted InfinityFree link.
4. Login as buyer and test browse, filter, view, contact request, and report.
5. Login as seller and submit a listing.
6. Login as admin and approve or remove the pending listing.
7. Review a reported listing.
8. Suspend and restore a non-admin user.
9. Add, hide, and activate a category.
10. Show `schema.sql` and explain the database tables.
11. Show the screenshots and documentation in the `docs/` folder.
12. Mention limitations and future improvements.

## 18. Suggested Closing Statement

To close the walkthrough, say:

The project demonstrates the complete flow for a small local clothing marketplace. It includes user authentication, buyer browsing, seller listing submission, image upload, admin moderation, database storage, responsive layouts, and hosted deployment preparation. The main future improvements would be password reset, email verification, seller listing editing, in-app messaging, CSRF protection, and automated tests.

## 19. Known Limitations

- The project is intended for academic demonstration.
- It does not process online payments.
- It does not include delivery tracking.
- It does not include in-app chat.
- It supports one uploaded image per listing.
- It does not include password reset or email verification.
- Admin accounts are seeded or assigned by an administrator.
- Production security should be improved before real public use.
- Automated tests should be added for authentication, listing creation, filtering, image upload, and moderation.

## 20. Rubric Coverage Map

| Area | Where to show it |
|---|---|
| Technical stack | Sections 4, 6, and the project files. |
| User roles | Sections 3, 10, 11, 12, and 13. |
| Functional features | Buyer, seller, profile, and admin walkthroughs. |
| Database design | Section 14 and `schema.sql`. |
| Screenshots and testing evidence | Section 15 and the screenshot files. |
| Deployment preparation | Section 7.3 and `db-config.example.php`. |
| Limitations and improvements | Sections 18 and 19. |
