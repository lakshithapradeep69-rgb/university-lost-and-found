# System Architecture & Design Diagrams

**Project:** Campus Lost-and-Found Portal with Verified Ownership Claims and Rule-Based Smart Matching  
**Course:** TICT3153 — Software Engineering (ICT Expo 5.0)  
**Student:** K.H.M.P.L. Bandara (`2022/ICTS/162`)

---

## 1. Three-Layer System Architecture Diagram

```mermaid
flowchart TB
    subgraph L1["Layer 1 — Presentation Layer (Frontend)"]
        UI["HTML5 / CSS3 / Bootstrap 5 / JavaScript"]
        PUB["Public & User Views<br/>(index, items, report_item, submit_claim, matches)"]
        ADM["Admin Console Views<br/>(dashboard, claims, claim_review, users, audit_logs)"]
        API_CLIENT["Optional REST API Clients (Postman)"]
    end

    subgraph L2["Layer 2 — Application / Business Logic Layer (PHP)"]
        BOOT["bootstrap.php & Security.php<br/>(Session Hardening, CSRF, XSS, Safe Upload)"]
        AUTH["AuthService<br/>(RBAC, bcrypt Hashing)"]
        ITEM["ItemService<br/>(CRUD, Filtering, Status History)"]
        MATCH["SmartMatcher<br/>(Weighted Rule-Based Engine: 100 pts)"]
        CLAIM["ClaimService<br/>(Private Proof Verification & Approval)"]
        NOTIF["NotificationService<br/>(In-System Alerts)"]
        ADMIN["AdminService<br/>(Analytics & Audit Logging)"]
        REST["REST API Layer (/api/*.php)"]
    end

    subgraph L3["Layer 3 — Data Layer (MySQL / Storage)"]
        PDO["PDO Singleton (config/database.php)<br/>Prepared Statements Only"]
        DB[("MySQL Database<br/>campus_lost_found (9 tables)")]
        FS_ITEMS["uploads/items/<br/>(No PHP Execution)"]
        FS_PROOFS["uploads/proofs/<br/>(Blocked Direct Access via proof_file.php)"]
    end

    UI --> PUB
    UI --> ADM
    API_CLIENT --> REST
    PUB --> BOOT
    ADM --> BOOT
    REST --> BOOT
    BOOT --> AUTH & ITEM & MATCH & CLAIM & NOTIF & ADMIN
    AUTH & ITEM & MATCH & CLAIM & NOTIF & ADMIN --> PDO
    PDO --> DB
    ITEM --> FS_ITEMS
    CLAIM --> FS_PROOFS
```

---

## 2. Use Case Diagram

```mermaid
flowchart LR
    Guest(["Visitor / Guest"])
    User(["Registered User<br/>(Student / Academic / Non-Academic Staff)"])
    Admin(["Campus Administrator /<br/>Lost-and-Found Officer"])

    subgraph System["Campus Lost-and-Found Portal"]
        UC1["Register & Login"]
        UC2["Browse, Search & Filter Items"]
        UC3["Report Lost Item + Image"]
        UC4["Report Found Item + Private Notes"]
        UC5["View Rule-Based Smart Matches"]
        UC6["Submit Verified Ownership Claim + Proof"]
        UC7["Track Report & Claim Status"]
        UC8["Receive In-System Notifications"]
        UC9["Review Claims Side-by-Side"]
        UC10["Approve / Reject Ownership Claims"]
        UC11["Manage Items & Update Statuses"]
        UC12["Manage Users, Categories & Locations"]
        UC13["View Analytics & Audit Logs"]
    end

    Guest --> UC1
    Guest --> UC2
    User --> UC2
    User --> UC3
    User --> UC4
    User --> UC5
    User --> UC6
    User --> UC7
    User --> UC8
    Admin --> UC9
    Admin --> UC10
    Admin --> UC11
    Admin --> UC12
    Admin --> UC13
    Admin --> UC8
```

---

## 3. Database Entity-Relationship (ER) Diagram

```mermaid
erDiagram
    USERS ||--o{ ITEMS : "reports"
    USERS ||--o{ CLAIMS : "submits"
    USERS ||--o{ CLAIMS : "reviews (admin)"
    USERS ||--o{ NOTIFICATIONS : "receives"
    USERS ||--o{ ITEM_STATUS_HISTORY : "changes"
    USERS ||--o{ AUDIT_LOGS : "performs"
    CATEGORIES ||--o{ ITEMS : "classifies"
    LOCATIONS ||--o{ ITEMS : "locates"
    ITEMS ||--o{ CLAIMS : "receives"
    ITEMS ||--o{ ITEM_STATUS_HISTORY : "tracks"
    ITEMS ||--o{ ITEM_MATCHES : "lost_item_id"
    ITEMS ||--o{ ITEM_MATCHES : "found_item_id"

    USERS {
        int id PK
        string full_name
        string reg_number
        string email UK
        string phone
        string department
        enum role
        string password_hash
        boolean is_active
        datetime last_login_at
    }
    CATEGORIES {
        int id PK
        string name UK
        string icon
        string description
        boolean is_active
    }
    LOCATIONS {
        int id PK
        string name UK
        string zone
        boolean is_active
    }
    ITEMS {
        int id PK
        int user_id FK
        enum type
        string title
        int category_id FK
        int location_id FK
        string location_detail
        string color
        string brand
        text description
        string keywords
        text private_notes
        date item_date
        string image_path
        enum status
    }
    ITEM_MATCHES {
        int id PK
        int lost_item_id FK
        int found_item_id FK
        int score
        int category_score
        int keyword_score
        int color_score
        int location_score
        int date_score
        text match_details
    }
    CLAIMS {
        int id PK
        int item_id FK
        int claimant_id FK
        text verification_details
        string identifying_marks
        string serial_or_id_hint
        string lost_context
        string proof_image_path
        enum status
        text admin_notes
        int reviewed_by FK
        datetime reviewed_at
        datetime returned_at
    }
    ITEM_STATUS_HISTORY {
        int id PK
        int item_id FK
        string old_status
        string new_status
        int changed_by FK
        string note
        datetime created_at
    }
    NOTIFICATIONS {
        int id PK
        int user_id FK
        string type
        string title
        text message
        string link_url
        boolean is_read
    }
    AUDIT_LOGS {
        int id PK
        int actor_id FK
        string action
        string entity_type
        int entity_id
        string summary
        string ip_address
    }
```

---

## 4. Verified Ownership Claim Sequence Diagram

```mermaid
sequenceDiagram
    actor Owner as Lost Item Owner
    participant Portal as Web Portal (PHP)
    participant Matcher as SmartMatcher
    participant DB as MySQL Database
    actor Admin as Campus Administrator

    Owner->>Portal: Open Found Item & submit Claim + private proof
    Portal->>DB: Save claim (status = Pending) + proof file in uploads/proofs/
    Portal->>DB: Update item status -> Under Review + log status history
    Portal->>DB: Create Admin notification & Claimant confirmation
    Admin->>Portal: Open admin/claim_review.php?id=X
    Portal->>DB: Load Finder's private_notes + Claimant proof + related Lost reports
    Admin->>Portal: Click "Approve & Release Item" with pickup notes
    Portal->>DB: BEGIN TRANSACTION
    Portal->>DB: Mark Claim = Approved (returned_at = NOW())
    Portal->>DB: Reject competing Pending/Under Review claims
    Portal->>DB: Update Item status -> Claimed/Returned & remove open matches
    Portal->>DB: Insert status history, audit log & notifications
    Portal->>DB: COMMIT
    Portal-->>Owner: In-system notification: "Approved! Visit Security Office with ID"
```

---

## 5. Item Status Lifecycle (State Diagram)

```mermaid
stateDiagram-v2
    [*] --> Reported : User submits Lost / Found report
    Reported --> Matched : SmartMatcher score >= 55%
    Reported --> UnderReview : Ownership claim submitted
    Matched --> UnderReview : Ownership claim submitted
    UnderReview --> Matched : Claim rejected (open matches exist)
    UnderReview --> Reported : Claim rejected (no open matches)
    UnderReview --> ClaimedReturned : Admin approves ownership claim
    Reported --> Closed : Admin closes report
    Matched --> Closed : Admin closes report
    ClaimedReturned --> [*]
    Closed --> [*]
```

---

## 6. Rule-Based Smart Matching Weights

| Criterion | Max Points | Logic |
|---|---|---|
| Category Match | **30** | Exact `category_id` match = 30 pts |
| Keyword / Brand Similarity | **30** | Stop-word filtered Jaccard overlap + shared token bonus + exact brand bonus (+8 pts) |
| Colour Match | **15** | Exact colour = 15 pts; same colour family (e.g., Blue/Navy, Black/Charcoal) = 8 pts |
| Campus Location Match | **15** | Exact building = 15 pts; same campus zone (e.g., Technology Zone) = 9 pts |
| Date Proximity Bonus | **10** | Found 0–2 days after loss = 10 pts; 3–7 days = 7 pts; 8–21 days = 4 pts; -1 day tolerance = 5 pts |
| **Total** | **100** | Saved if score ≥ 40; auto-promotes to `Matched` & notifies if ≥ 55 |
