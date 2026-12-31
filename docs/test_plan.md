# Software Test Plan & Test Cases

**Project:** Campus Lost-and-Found Portal with Verified Ownership Claims and Rule-Based Smart Matching  
**Course:** TICT3153 — Software Engineering (ICT Expo 5.0)

Test categories follow **Section 4** of the approved proposal:
1. Functional Testing
2. Input Validation Testing
3. Security Testing
4. Usability Testing

---

## 1. Functional Test Cases

| ID | Module | Scenario / Test Step | Expected Result | Status |
|---|---|---|---|---|
| FT-01 | Authentication | Register new Student account with unique email and Reg No (`2022/ICTS/199`). | Account created with bcrypt hash; auto-logged in; welcome notification generated. | Ready to execute |
| FT-02 | Authentication | Sign in with valid Admin credentials (`admin@campus.edu`). | Session regenerated; redirected to `/admin/index.php` dashboard. | Ready to execute |
| FT-03 | Reporting | Submit a Lost item report with image, category, colour, location, keywords, and private notes. | Item saved with status `Reported`; image stored safely in `uploads/items/`; status history logged. | Ready to execute |
| FT-04 | Reporting | Submit a Found item report matching an existing Lost report. | `SmartMatcher::runForItem()` executes automatically; match saved; both users notified. | Ready to execute |
| FT-05 | Search & Filter | Search `items.php` by keyword `"wallet"`, type `Found`, colour `Black`. | Only matching black found wallet reports displayed with accurate count. | Ready to execute |
| FT-06 | Search & Filter | Filter items by campus location and status `Matched`. | Results strictly match selected location and `Matched` status. | Ready to execute |
| FT-07 | Smart Matching | Inspect `item_detail.php` for seeded Lost Black Leather Wallet. | Shows matching Found Fossil Wallet with high confidence score (≥ 80%) and 5-criterion breakdown. | Ready to execute |
| FT-08 | Smart Matching | Admin clicks **Rebuild All Matches** in `admin/matches.php`. | Recalculates all active Lost ↔ Found pairs cleanly without duplicating records. | Ready to execute |
| FT-09 | Ownership Claim | Student submits verified claim on a Found item with private proof & receipt photo. | Claim saved as `Pending`; item transitions to `Under Review`; Admin notified. | Ready to execute |
| FT-10 | Claim Verification | Admin approves Claim in `admin/claim_review.php` with pickup note. | Claim = `Approved`; Item = `Claimed/Returned`; competing pending claims auto-rejected; both users notified; Audit Log updated. | Ready to execute |
| FT-11 | Claim Verification | Admin rejects Claim with reason `"Serial number does not match"`. | Claim = `Rejected`; Item reverts to `Matched` or `Reported`; claimant notified with reason. | Ready to execute |
| FT-12 | Notifications | User clicks **Mark All Read** in `notifications.php`. | Navbar unread red badge clears immediately; `is_read` updated to `1`. | Ready to execute |
| FT-13 | Admin Mgmt | Admin suspends a user account from `admin/users.php`. | Suspended user cannot sign in and receives suspension message. | Ready to execute |
| FT-14 | Admin Mgmt | Admin adds a new Campus Location & Zone in `admin/settings.php`. | New location appears immediately in Report & Filter dropdowns. | Ready to execute |
| FT-15 | REST API | Send `GET /api/items.php?type=Found&q=wallet` in Postman. | Returns HTTP `200` JSON with `ok: true`, pagination metadata, and no `private_notes`. | Ready to execute |

---

## 2. Input Validation Test Cases

| ID | Field / Form | Invalid Input | Expected Result |
|---|---|---|---|
| IV-01 | Register | Student leaves Registration Number empty | Rejected with clear error: "Students must provide their University Registration Number." |
| IV-02 | Register | Password shorter than 8 characters or mismatch | Rejected with inline validation message. |
| IV-03 | Report Item | Future date entered for Date Lost/Found | Rejected: "The lost/found date cannot be in the future." |
| IV-04 | Report Item | Description shorter than 12 characters | Rejected with minimum length message. |
| IV-05 | Image Upload | Upload `.php` or `.exe` renamed or non-image file | Rejected by `finfo` MIME check and `getimagesize()` check. |
| IV-06 | Image Upload | Upload image larger than 5 MB | Rejected: "Image must be smaller than 5 MB." |
| IV-07 | Submit Claim | Verification details shorter than 20 characters | Rejected with prompt to provide clear ownership evidence. |
| IV-08 | Admin Reject | Reject claim with empty reason | Rejected: "Please provide a brief reason when rejecting an ownership claim." |

---

## 3. Security Test Cases

| ID | Vulnerability | Test Method | Expected Defense |
|---|---|---|---|
| ST-01 | SQL Injection | Enter `' OR '1'='1` in search box and login email | Safely treated as literal string via PDO prepared statements. |
| ST-02 | Stored XSS | Enter `<script>alert(1)</script>` in item title/description | Escaped via `Security::e()` (`htmlspecialchars`) & stripped on input. |
| ST-03 | CSRF | Submit POST to `admin/claim_review.php` or `report_item.php` without `_csrf_token` | Request blocked and redirected with security token error. |
| ST-04 | Broken Access Control | Student directly opens `/admin/index.php` or `/admin/claim_review.php?id=1` | Denied by `AuthService::requireAdmin()` and redirected home. |
| ST-05 | Private Data Leak | Guest views Found item detail or calls `GET /api/items.php?id=X` | `private_notes`, `proof_image_path`, and private phone/email hidden. |
| ST-06 | Direct Proof Access | Unauthorized user opens `/proof_file.php?claim_id=1` or `/uploads/proofs/file.jpg` | `403 Forbidden` (both `.htaccess` and PHP authorization block access). |
| ST-07 | Duplicate Claim / Self-Claim | Finder attempts to claim own Found item | Blocked with warning message. |

---

## 4. Usability Evaluation Checklist (Representative Campus Users)

Ask 5 students/staff to complete the following tasks and rate ease of use (1–5):
1. Register an account and sign in.
2. Report a lost item with an image and private notes.
3. Find a specific item using search + category/location filters.
4. Locate a suggested Smart Match and understand why it matched (score breakdown).
5. Submit an ownership claim and locate its status update in **My Claims**.
