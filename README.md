# Campus Lost-and-Found Portal
### with Verified Ownership Claims and Rule-Based Smart Matching

> **TICT3153 — Software Engineering | Individual Project for ICT Expo 5.0**  
> **Student:** K.H.M.P.L. Bandara (`2022/ICTS/162`)

---

## Overview

A centralized, responsive web-based **Campus Lost-and-Found Management Portal** built with **PHP, MySQL, HTML5, CSS3, JavaScript, and Bootstrap 5** following a clean **three-layer architecture**:

1. **Presentation Layer** — Bootstrap 5 UI pages, shared layout partials (`includes/`), custom theme (`assets/css/style.css`), client-side helpers (`assets/js/app.js`).
2. **Application / Business Logic Layer** — Service classes under `src/` (`AuthService`, `ItemService`, `SmartMatcher`, `ClaimService`, `NotificationService`, `AdminService`, `Security`).
3. **Data Layer** — PDO Singleton (`config/database.php`) with prepared statements, 9 normalized InnoDB MySQL tables (`database/schema.sql`), and protected file uploads (`uploads/`).

---

## Key Features (100% Aligned with Project Proposal)

- **User Registration & Role-Based Login** — Students, Academic Staff, Non-Academic Staff, and Campus Administrators (`password_hash` bcrypt + session fixation protection + CSRF tokens).
- **Lost & Found Item Reporting** — Category, colour, brand, campus location & zone, exact spot, keywords, date, image upload preview, contact privacy toggle, and **hidden private verification notes**.
- **Search, Multi-Filter & Pagination** — Keyword search plus filters for type, category, location, colour, status, date range, and sorting.
- **Explainable Rule-Based Smart Matching (0–100 pts)** — Automatic comparison between opposite Lost ↔ Found reports:
  - Category Match: **30 pts**
  - Keyword & Brand Similarity: **30 pts** (stop-word removal, Jaccard overlap, brand bonus)
  - Colour Match: **15 pts** (exact or colour family)
  - Campus Location Match: **15 pts** (exact building or same campus zone)
  - Date Proximity Bonus: **10 pts**
- **Verified Ownership Claim Workflow** — Claimants submit confidential proof details + optional receipt/photo stored in a protected directory (`uploads/proofs/` served only via `proof_file.php` after ownership/admin check).
- **Administrator Verification Console** — Side-by-side comparison of Finder's private notes vs Claimant's proof, Approve/Reject/Under Review decisions, auto-rejection of competing claims, KPI analytics, user management, category/location management, and full **Audit Logs**.
- **Item Status Lifecycle Tracking** — `Reported` → `Under Review` → `Matched` → `Claimed/Returned` → `Closed` with complete timeline history (`item_status_history`).
- **In-System Notifications** — Navbar unread counter & notification center for smart matches, new claims, claim decisions, and status changes.
- **REST API Endpoints + Postman Collection** — `/api/items.php`, `/api/matches.php`, `/api/claims.php`, `/api/notifications.php` plus `docs/postman_collection.json`.

---

## Quick Setup Guide (XAMPP)

1. Copy this project folder into XAMPP's `htdocs` directory, for example:
   ```text
   C:\xampp\htdocs\campus-lost-found\
   ```
2. Open **XAMPP Control Panel** and start **Apache** and **MySQL**.
3. Open your browser and visit:
   ```text
   http://localhost/campus-lost-found/setup.php
   ```
4. Click **Install Database & Seed Demo Data**.
   - Creates the `campus_lost_found` database and all 9 tables automatically.
   - Seeds categories, campus locations & zones, 5 demo accounts with live PHP `password_hash()` bcrypt hashes, 12 sample campus items with illustrations, auto-computed smart matches, 1 pending claim ready for admin review, notifications, and audit logs.
5. *(Alternative phpMyAdmin option)* Import [`database/campus_lost_found.sql`](database/campus_lost_found.sql) directly in phpMyAdmin to create the schema and reference categories/locations.

> **Security note:** Remove or restrict `setup.php` before deploying to any public production server.

---

## Demo Accounts (Pre-seeded by `setup.php`)

| Role | Email | Password |
|---|---|---|
| **Administrator** | `admin@campus.edu` | `Admin@123` |
| **Student** | `bandara@campus.edu` | `Student@123` |
| **Student** | `nethmi@campus.edu` | `Student@123` |
| **Academic Staff** | `kasun.staff@campus.edu` | `Staff@123` |
| **Non-Academic Staff** | `saman.na@campus.edu` | `Staff@123` |

*(The Sign In page includes convenient Quick Fill buttons for smooth live demos!)*

---

## Suggested ICT Expo 5.0 Live Demo Flow

1. **Home Page (`index.php`)** — Show live stats, clean campus branding, and recent Lost/Found reports.
2. **Sign in as Student (`bandara@campus.edu`)** — Open **Smart Matches** to show the explainable weighted score breakdown (Black Leather Wallet, Casio Calculator).
3. **Report a New Item** — Demonstrate live image preview and automatic smart matching notification on submission.
4. **Sign in as Admin (`admin@campus.edu`)** — Open **Admin Dashboard** analytics & status lifecycle bars.
5. **Ownership Verification (`admin/claim_review.php`)** — Show side-by-side comparison of Finder's private notes vs Claimant's private proof, then approve to auto-update status, reject competing claims, notify users, and record the **Audit Log**.
6. **Postman API Demo** — Import `docs/postman_collection.json` to test `GET /api/items.php` and `GET /api/matches.php`.

---

## Project Documentation

- [`docs/architecture_and_diagrams.md`](docs/architecture_and_diagrams.md) — 3-Layer Architecture, Use Case, ER, Sequence & State diagrams (Mermaid — paste into Draw.io, Notion, GitHub, or mermaid.live for report figures).
- [`docs/test_plan.md`](docs/test_plan.md) — Functional, Input Validation, Security & Usability test cases.
- [`docs/postman_collection.json`](docs/postman_collection.json) — Ready-to-import Postman API test collection.

---

## Security Highlights

- **SQL Injection prevention:** 100% PDO prepared statements with emulated prepares disabled.
- **XSS prevention:** Context-safe `htmlspecialchars()` (`e()`) across all views and input sanitization.
- **CSRF protection:** Per-session CSPRNG tokens verified with `hash_equals()` on all POST forms.
- **Password security:** `password_hash(..., PASSWORD_DEFAULT)` / `password_verify()` + `session_regenerate_id(true)`.
- **Safe file uploads:** MIME verification (`finfo`), `getimagesize()`, random filenames, 5 MB limit, PHP execution disabled in `uploads/items/`, and private claim proofs blocked via `.htaccess` + served only via `proof_file.php`.
- **RBAC & Confidentiality:** Strict separation between public item data, reporter private notes, and admin-only review controls.
