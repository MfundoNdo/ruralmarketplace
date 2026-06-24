# Final Project Documentation

Project: Local Casual Market  
Date: 04 June 2026  
Type: Rural and township C2C clothing marketplace

## 1. Project Overview

Local Casual Market is a simple buyer-to-seller clothing marketplace designed for rural and township users. It supports account registration, login, browsing approved clothing listings, submitting items for admin approval, reporting listings, sending buyer contact requests, and managing moderation through an admin dashboard.

The project includes two usable versions:

- Static preview: `index.html`
- Functional PHP version: `index.php`, `auth.php`, `admin/index.php`, and `schema.sql`

## 2. Main Features

- Buyer and seller registration.
- Login and logout with session handling.
- Role-based access for buyer, seller, and admin users.
- Browse approved clothing listings.
- Search and filter by item text, category, size, condition, location, and price range.
- View listing detail panels.
- Submit new clothing listings for admin approval.
- Upload one listing image, or fall back to category SVG placeholders.
- Send buyer contact requests from item details.
- Report suspicious or inappropriate listings.
- Admin dashboard for listing approval, listing removal, report review, user suspension, user restore, and category management.
- Admin action log for moderation activity.

## 3. Technology Stack

| Area | Technology |
|---|---|
| Frontend | HTML, CSS, JavaScript |
| Backend | PHP |
| Database | MySQL / MariaDB |
| Local environment | XAMPP, WAMP, MAMP, or PHP built-in server with MySQL |
| Assets | Local SVG placeholders and uploaded listing images |

## 4. Folder Structure

```text
rural-clothing-marketplace/
  admin/
    index.php
  assets/
    app.js
    styles.css
    tabs.js
    img/
  docs/
    2.3-designing-diagrams.md
    final-documentation.md
    final-testing-evidence.md
    diagram-images/
  prototype-screenshots/
  storage/
    sessions/
    uploads/
      listings/
  tools/
  auth.html
  auth.php
  config.php
  index.html
  index.php
  logout.php
  README.md
  schema.sql
```

## 5. Setup Instructions

### 5.1 Requirements

- PHP 8 or newer recommended.
- MySQL or MariaDB.
- A local web server such as XAMPP.
- A browser such as Chrome, Edge, or Firefox.

### 5.2 Run The Static Preview

1. Open the project folder.
2. Open `index.html` in a browser.
3. Use the static interface to preview the marketplace layout and interactions.

The static preview does not use the database and is intended for quick visual review.

### 5.3 Run The PHP Version With XAMPP

1. Copy `rural-clothing-marketplace` into the XAMPP `htdocs` folder.
2. Start Apache and MySQL in the XAMPP Control Panel.
3. Open phpMyAdmin.
4. Import `schema.sql`.
5. Open `http://localhost/rural-clothing-marketplace/auth.php`.
6. Login with a seeded account.
7. Open `http://localhost/rural-clothing-marketplace/index.php` for the marketplace.
8. Login as an admin and open `http://localhost/rural-clothing-marketplace/admin/` for moderation.

### 5.4 Database Configuration

The default database configuration is stored in `config.php`:

| Setting | Default value |
|---|---|
| Host | `localhost` |
| Port | `3306` |
| Database | `local_clothing_market` |
| User | `root` |
| Password | empty |

These can be changed with environment variables:

```text
DB_HOST
DB_PORT
DB_NAME
DB_USER
DB_PASS
```

### 5.5 Demo Accounts

All seeded demo accounts use the password `password`.

| Role | Email |
|---|---|
| Admin | `admin@localmarket.test` |
| Seller | `seller@localmarket.test` |
| Buyer | `buyer@localmarket.test` |

## 6. Application Routes

| Route | Purpose |
|---|---|
| `index.html` | Static marketplace preview |
| `auth.html` | Static authentication preview |
| `auth.php` | Login and registration |
| `index.php` | Functional marketplace |
| `admin/` | Admin dashboard |
| `logout.php` | Clears the current session |

## 7. Screenshots

### Marketplace Desktop

![Marketplace desktop](../prototype-screenshots/main-website-desktop.png)

### Marketplace Mobile

![Marketplace mobile](../prototype-screenshots/main-website-smartphone.png)

### Functional Desktop Check

![Functional desktop](../prototype-screenshots/main-website-desktop.png)

### Functional Mobile Check

![Functional mobile](../prototype-screenshots/main-website-smartphone.png)

### Prototype Screenshots

| Screen | Path |
|---|---|
| Main website desktop | `prototype-screenshots/main-website-desktop.png` |
| Main website tablet | `prototype-screenshots/main-website-tablet.png` |
| Main website smartphone | `prototype-screenshots/main-website-smartphone.png` |
| Admin website desktop | `prototype-screenshots/admin-website-desktop.png` |
| Admin website tablet | `prototype-screenshots/admin-website-tablet.png` |
| Admin website smartphone | `prototype-screenshots/admin-website-smartphone.png` |

## 8. Database Structure

The database is created by `schema.sql`. Importing the file creates or refreshes the `local_clothing_market` database and seeds demo records.

| Table | Purpose |
|---|---|
| `roles` | Stores buyer, seller, and admin role definitions. |
| `users` | Stores account details, password hashes, role, status, phone, email, and location. |
| `categories` | Stores clothing categories and whether each category is active. |
| `listings` | Stores seller listing details, pricing, condition, location, contact, category, and moderation status. |
| `listing_images` | Stores image paths, alt text, primary image flags, and display order for listing images. |
| `reports` | Stores buyer reports for listings and report review status. |
| `contact_requests` | Stores buyer messages and contact details for seller follow-up. |
| `admin_actions` | Stores moderation and category management actions performed by admins. |

### Key Relationships

- One role can be assigned to many users.
- One user can create many listings.
- One admin user can approve many listings.
- One category can group many listings.
- One listing can have many images.
- One listing can receive many reports.
- One listing can receive many contact requests.
- One admin can record many admin actions.
- Admin actions can reference listings, reports, or target users.

### Important Status Values

| Entity | Status values |
|---|---|
| User | `active`, `suspended`, `deleted` |
| Listing | `pending`, `approved`, `removed`, `sold`, `expired` |
| Report | `open`, `reviewed`, `dismissed`, `action_taken` |
| Contact request | `new`, `responded`, `closed` |

## 9. Enhanced ERD

```mermaid
erDiagram
    ROLES ||--o{ USERS : assigns
    USERS ||--o{ LISTINGS : creates
    USERS ||--o{ LISTINGS : approves
    CATEGORIES ||--o{ LISTINGS : groups
    LISTINGS ||--o{ LISTING_IMAGES : has
    LISTINGS ||--o{ REPORTS : receives
    USERS ||--o{ REPORTS : submits
    USERS ||--o{ REPORTS : reviews
    LISTINGS ||--o{ CONTACT_REQUESTS : receives
    USERS ||--o{ CONTACT_REQUESTS : sends
    USERS ||--o{ ADMIN_ACTIONS : performs
    USERS ||--o{ ADMIN_ACTIONS : targeted_by
    LISTINGS ||--o{ ADMIN_ACTIONS : affected_by
    REPORTS ||--o{ ADMIN_ACTIONS : resolved_by

    ROLES {
        int id PK
        varchar name UK
        varchar description
        timestamp created_at
    }

    USERS {
        int id PK
        int role_id FK
        varchar full_name
        varchar phone
        varchar email UK
        varchar password_hash
        enum role
        enum status
        varchar location
        timestamp created_at
        timestamp updated_at
    }

    CATEGORIES {
        int id PK
        varchar name UK
        varchar description
        boolean is_active
        timestamp created_at
    }

    LISTINGS {
        int id PK
        int user_id FK
        int category_id FK
        varchar seed_key UK
        varchar name
        varchar category
        text description
        varchar size
        decimal price
        enum item_condition
        varchar location
        varchar contact
        enum collection_method
        enum status
        int approved_by_user_id FK
        timestamp approved_at
        varchar removed_reason
        timestamp created_at
        timestamp updated_at
    }

    LISTING_IMAGES {
        int id PK
        int listing_id FK
        varchar image_path
        varchar alt_text
        boolean is_primary
        int sort_order
        timestamp uploaded_at
    }

    REPORTS {
        int id PK
        int listing_id FK
        int reported_by_user_id FK
        varchar reason
        text details
        enum status
        int reviewed_by_user_id FK
        timestamp reviewed_at
        varchar admin_notes
        timestamp created_at
    }

    CONTACT_REQUESTS {
        int id PK
        int listing_id FK
        int buyer_user_id FK
        varchar buyer_name
        varchar buyer_phone
        varchar buyer_email
        varchar message
        enum status
        timestamp created_at
    }

    ADMIN_ACTIONS {
        int id PK
        int admin_user_id FK
        int listing_id FK
        int target_user_id FK
        int report_id FK
        enum action_type
        varchar notes
        timestamp created_at
    }
```

## 10. Context Diagram

```mermaid
flowchart LR
    buyer["Buyer"]
    seller["Seller"]
    admin["Administrator"]
    database[("MySQL Database")]
    system["Local Casual Market System"]

    buyer -->|"Register or login"| system
    buyer -->|"Browse, filter, view listings"| system
    buyer -->|"Report listing or send contact request"| system
    system -->|"Approved listing details and seller contact"| buyer

    seller -->|"Register or login"| system
    seller -->|"Submit clothing listing details"| system
    system -->|"Approval status and marketplace visibility"| seller

    admin -->|"Login with admin role"| system
    admin -->|"Approve listings, remove listings, review reports, manage users and categories"| system
    system -->|"Dashboard counts, pending listings, reports, users, action log"| admin

    system <-->|"Users, listings, categories, images, reports, contacts, admin actions"| database
```

## 11. Data Flow Diagram

```mermaid
flowchart TB
    buyer["Buyer"]
    seller["Seller"]
    admin["Administrator"]

    p1["1. Manage Accounts"]
    p2["2. Browse Marketplace"]
    p3["3. Submit Listing"]
    p4["4. Moderate Listings"]
    p5["5. Handle Reports"]
    p6["6. Handle Contact Requests"]

    users[("D1 Users")]
    categories[("D2 Categories")]
    listings[("D3 Listings and Images")]
    reports[("D4 Reports")]
    contacts[("D5 Contact Requests")]
    actions[("D6 Admin Actions")]

    buyer -->|"Register or login"| p1
    seller -->|"Register or login"| p1
    p1 <-->|"Account details and credentials"| users

    buyer -->|"Search, category, location, price filters"| p2
    p2 <-->|"Approved listings"| listings
    p2 <-->|"Category list"| categories
    p2 -->|"Filtered listing results and item details"| buyer

    seller -->|"Item details and optional image"| p3
    p3 -->|"Pending listing and image path"| listings
    p3 -->|"Submission confirmation"| seller

    admin -->|"Approve or remove listing"| p4
    p4 <-->|"Pending listings and status updates"| listings
    p4 -->|"Approval or removal action"| actions

    buyer -->|"Report listing reason"| p5
    p5 -->|"Open report"| reports
    admin -->|"Review report or remove reported listing"| p5
    p5 <-->|"Report status"| reports
    p5 -->|"Report review action"| actions

    buyer -->|"Name, phone, email, message"| p6
    p6 -->|"New contact request"| contacts
```

## 12. Use Case Diagram

```mermaid
flowchart LR
    buyer["Buyer"]
    seller["Seller"]
    admin["Administrator"]

    subgraph system["Local Casual Market System"]
        register(("Register account"))
        login(("Login"))
        browse(("Browse listings"))
        filter(("Search and filter listings"))
        viewItem(("View item details"))
        contactRequest(("Send contact request"))
        reportListing(("Report listing"))
        submitListing(("Submit clothing listing"))
        dashboard(("View admin dashboard"))
        approve(("Approve listing"))
        remove(("Remove listing"))
        reviewReport(("Review reported listing"))
        manageUsers(("Suspend or restore users"))
        manageCategories(("Manage categories"))
    end

    buyer --- register
    buyer --- login
    buyer --- browse
    buyer --- filter
    buyer --- viewItem
    buyer --- contactRequest
    buyer --- reportListing

    seller --- register
    seller --- login
    seller --- submitListing
    seller --- browse

    admin --- login
    admin --- dashboard
    admin --- approve
    admin --- remove
    admin --- reviewReport
    admin --- manageUsers
    admin --- manageCategories

    filter -.->|extends| browse
    viewItem -.->|includes| browse
    contactRequest -.->|extends| viewItem
    reportListing -.->|extends| viewItem
    approve -.->|includes| dashboard
    remove -.->|includes| dashboard
    reviewReport -.->|includes| dashboard
```

## 13. Main User Workflows

### Buyer Workflow

1. Register or login as a buyer.
2. Browse approved listings.
3. Search or filter listings.
4. Open an item detail view.
5. Send a contact request or report the listing.

### Seller Workflow

1. Register or login as a seller.
2. Open the sell form.
3. Enter item details and optional image.
4. Submit listing.
5. Wait for admin approval before the listing appears in the marketplace.

### Admin Workflow

1. Login with the admin account.
2. Open the admin dashboard.
3. Review pending listings.
4. Approve valid listings or remove unsuitable listings.
5. Review reported listings.
6. Manage categories.
7. Suspend or restore buyer and seller accounts.
8. Review recent admin actions.

## 14. Image Upload Rules

| Rule | Value |
|---|---|
| Images per new listing | 1 |
| Supported formats | JPG, PNG, WebP, GIF |
| Maximum size | 2 MB |
| Upload folder | `storage/uploads/listings/` |
| Fallback | Local SVG category placeholder from `assets/img/` |

Uploaded image paths are stored in `listing_images.image_path`.

## 15. Testing Evidence

Testing was completed on 04 June 2026. The testing evidence is recorded in `docs/final-testing-evidence.md`.

| Test check | Status |
|---|---|
| Register account | Pass |
| Login | Pass |
| Submit listing | Pass |
| Approve listing | Pass |
| Browse marketplace | Pass |
| Report listing | Pass |
| Contact seller | Pass |
| Mobile display | Pass |

Screenshot evidence is available in:

- `prototype-screenshots/main-website-desktop.png`
- `prototype-screenshots/main-website-tablet.png`
- `prototype-screenshots/main-website-smartphone.png`
- `prototype-screenshots/admin-website-desktop.png`
- `prototype-screenshots/admin-website-tablet.png`
- `prototype-screenshots/admin-website-smartphone.png`

## 16. Known Limitations

- The system is built for local academic/demo use and is not production hardened.
- Payment handling is not implemented.
- Delivery, courier, or collection scheduling is not automated.
- Chat messaging is not implemented; contact requests are stored for follow-up.
- Listings support one uploaded image only.
- Uploaded images are stored on the local filesystem, not cloud storage.
- Email verification and password reset are not implemented.
- Admin user creation is seeded through `schema.sql`; normal registration only allows buyer or seller roles.
- The demo fallback mode stores changes in the PHP session when MySQL is unavailable, so changes are temporary.
- The app uses simple server-side validation and should be extended before public deployment.
- There is no automated test suite included.
- User deletion is represented in the schema status values, but the dashboard currently supports suspension and restoration rather than full deletion.

## 17. Recommended Future Improvements

- Add password reset and email verification.
- Add seller listing management for editing, marking sold, and deleting own listings.
- Add multi-image listing galleries.
- Add buyer-to-seller messaging.
- Add admin search and pagination for large datasets.
- Add automated PHP tests for authentication, listing creation, filtering, and moderation.
- Add CSRF tokens to forms.
- Add image cleanup when listings are removed.
- Add production deployment instructions with secure environment variables.

## 18. Troubleshooting

| Problem | Fix |
|---|---|
| Login works only with demo data | Confirm MySQL is running and `schema.sql` was imported. |
| Database connection fails | Check `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, and `DB_PASS`. |
| Admin route gives access message | Login as `admin@localmarket.test` with password `password`. |
| Uploaded images do not appear | Confirm `storage/uploads/listings/` exists and is writable. |
| New listing does not show in browse | Approve the listing from the admin dashboard first. |
| Static preview does not save data | Use `index.php` with MySQL for persisted data. |
