# LoyalWash – System Logical View Diagrams

---

## 1. Entity Relationship Diagram (ERD)

```mermaid
erDiagram
    USERS {
        int id PK
        string name
        string email
        string phone
        string password
        string qr_code
        int loyalty_points
        timestamp created_at
    }

    ADMINS {
        int id PK
        string username
        string password
    }

    ORDERS {
        int id PK
        int user_id FK
        string service_type
        text description
        enum status
        enum delivery_type
        text address
        int points_earned
        string promo_applied
        timestamp created_at
        timestamp updated_at
    }

    LOYALTY_HISTORY {
        int id PK
        int user_id FK
        int order_id FK
        int points_used
        int points_added
        string note
        timestamp created_at
    }

    MESSAGES {
        int id PK
        int user_id FK
        enum sender
        text message
        tinyint is_read
        timestamp created_at
    }

    USERS ||--o{ ORDERS : "places"
    USERS ||--o{ LOYALTY_HISTORY : "earns / redeems"
    USERS ||--o{ MESSAGES : "chats"
    ORDERS ||--o| LOYALTY_HISTORY : "triggers on delivered"
    ADMINS ||--o{ ORDERS : "manages"
    ADMINS ||--o{ MESSAGES : "replies"
```

---

## 2. System Flow Diagram

```mermaid
flowchart TD
    A([🌐 Visit LoyalWash Website]) --> B{Has Account?}

    B -- No --> C[📝 Register\nname · email · phone · password]
    C --> D[🔑 QR Code Auto-Generated]
    D --> E[✅ Login]

    B -- Yes --> E

    E --> F{User Role?}

    %% ─── CUSTOMER PATH ───
    F -- Customer --> G[🏠 Customer Dashboard\nPoints · Orders · Balance]

    G --> H[📋 Submit Laundry Inquiry\nservice · delivery · description]
    H --> I[(📦 Order created\nstatus = pending)]

    G --> J[📦 My Orders\nView all orders]
    J --> K[🔍 Track Order\nAnimated status tracker]

    G --> L[🏅 Loyalty Account\nHistory · Today/Week/Month/Year]
    G --> M[📷 My QR Card\nShow & download]
    G --> N[💬 Chat Support\nReal-time with admin]

    %% ─── ADMIN PATH ───
    F -- Admin --> O[🛠️ Admin Dashboard\nStats · Charts · Recent Orders]

    O --> P[📷 QR Scanner\nScan customer card]
    P --> Q{Pre-selected Action?}
    Q -- Add --> R[➕ Add Points\n+10 Standard · +15 Premium]
    Q -- Deduct --> S[➖ Redeem Points\n-50 Small · -100 Big]
    R & S --> T[(💾 loyalty_history updated\nusers.loyalty_points updated)]

    O --> U[📦 Manage Orders\nUpdate order status]
    U --> V{New Status?}
    V -- Ready --> W[🔔 SMS + Chat Notification\nsent to customer]
    V -- Delivered --> X[🏅 Auto-award +10 pts\nlogged to loyalty_history]
    V -- Other --> Y[📝 Status updated only]

    O --> Z[👥 All Customers\nView · Search · Print QR Cards]
    O --> AA[🏅 Loyalty Points\nAdjust · Leaderboard · History]
    O --> AB[💬 Customer Chat\nAll conversations · Reply]
```

---

## 3. Order Status Flow

```mermaid
stateDiagram-v2
    [*] --> Pending : Customer submits inquiry

    Pending --> Washing : Admin updates status
    Washing --> Drying : Admin updates status
    Drying --> Folding : Admin updates status
    Folding --> Ready : Admin updates status

    Ready --> Delivered : Admin updates status

    Ready : Ready ✅\n──────────\nSMS sent to customer\nChat notification sent

    Delivered : Delivered 🚚\n──────────\n+10 loyalty points\nauto-awarded

    Delivered --> [*]
```

---

## 4. Loyalty Points Flow

```mermaid
flowchart LR
    A[🛒 Order Completed\nDelivered] -->|+10 pts auto| P[(👤 User\nloyalty_points)]
    B[📷 QR Scan\nStandard Wash] -->|+10 pts| P
    C[📷 QR Scan\nPremium Wash] -->|+15 pts| P
    D[⚙️ Admin Manual\nAdjustment] -->|+/- any pts| P

    P -->|All transactions| H[(📜 loyalty_history\nlogged with note + timestamp)]
    P -->|Redeem Small Promo| E[-50 pts]
    P -->|Redeem Big Discount| F[-100 pts]

    E & F --> H
```

---

## 5. Authentication Flow

```mermaid
flowchart TD
    A([User visits site]) --> B{Session active?}
    B -- Yes, customer --> C[Redirect to customer/dashboard.php]
    B -- Yes, admin --> D[Redirect to admin/dashboard.php]
    B -- No --> E[Show login/landing page]

    E --> F{Login type}
    F -- Customer --> G[login.php\nemail or phone + password]
    F -- Admin --> H[admin-login.php\nusername + password]

    G --> I{Credentials valid?}
    I -- Yes --> J[Set SESSION user_id + user_name]
    I -- No --> K[Show error message]
    J --> C

    H --> L{Credentials valid?}
    L -- Yes --> M[Set SESSION admin_id + admin_name]
    L -- No --> N[Show error message]
    M --> D
```

---

*LoyalWash Laundry Shop — Daet, Camarines Norte*
