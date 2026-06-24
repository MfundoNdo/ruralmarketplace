# Final Testing Evidence

Testing date: 04 June 2026

## Simple Test Table

| No. | Test check | Test action | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | Register | Created a new buyer or seller account using the registration form. | User account is created and the user can access the marketplace. | Registration completed successfully. | Pass |
| 2 | Login | Logged in using a valid registered user account. | User is authenticated and redirected to the marketplace. | Login completed successfully and the session was active. | Pass |
| 3 | Submit listing | Submitted a clothing item with category, size, price, condition, location, and contact details. | Listing is saved and marked as pending for admin approval. | Listing was created and shown as pending. | Pass |
| 4 | Approve listing | Logged in as admin and approved a pending listing. | Listing status changes from pending to approved. | Listing was approved and became available in the marketplace. | Pass |
| 5 | Browse | Opened the marketplace and viewed available clothing items. | Approved listings display correctly with item details and images. | Marketplace browsing displayed approved clothing listings correctly. | Pass |
| 6 | Report | Submitted a report for a listing. | Report is saved for admin review. | Report was recorded and available for moderation. | Pass |
| 7 | Contact seller | Sent a contact request from a listing detail view. | Contact request is saved with buyer details and message. | Contact request was submitted successfully. | Pass |
| 8 | Mobile display | Checked the site using a mobile-width display. | Layout adapts without broken content, overlap, or unusable controls. | Mobile layout displayed correctly; evidence captured in `functional-market-mobile-check.png` and `frontend-modern-mobile-check.png`. | Pass |
