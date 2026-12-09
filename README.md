<div align="center">

# 🩸 RAKTA.bd

**Campus Blood Donation Network for Bangladeshi universities**

Students register their blood group, post emergency requests and find eligible donors on their campus in seconds.

![PHP](https://img.shields.io/badge/PHP-7.4%2B-777BB4?style=flat-square&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-5.7%2B-4479A1?style=flat-square&logo=mysql&logoColor=white)
![MariaDB](https://img.shields.io/badge/MariaDB-supported-003545?style=flat-square&logo=mariadb&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-vanilla-F7DF1E?style=flat-square&logo=javascript&logoColor=black)
![Project](https://img.shields.io/badge/DBMS-course%20project-dc2626?style=flat-square)

</div>

---

## 💡 The idea

Emergency blood is hard to find quickly in Bangladesh. RAKTA lets students:

- 🧾 **Register** their blood group on a campus-based platform
- 🚨 **Post** emergency blood requests
- 🔎 **Find** nearby eligible donors instantly
- 🗓️ **Filter** donors by the medical 90-day rule (donors must wait 90+ days between donations)

## 🧰 Tech stack

| Layer | Tech |
|---|---|
| ⚙️ Backend | PHP 7.4+ with `mysqli` and prepared statements |
| 🗄️ Database | MySQL 5.7+ or MariaDB |
| 🎨 Frontend | HTML5, CSS3 (Fraunces, Inter and JetBrains Mono from Google Fonts), vanilla JavaScript |
| 🖥️ Server | Any PHP server: XAMPP, WAMP, MAMP or LAMP |

## 🚀 Getting started

### 1️⃣ Install XAMPP

Download [XAMPP](https://www.apachefriends.org/) and install it. Open the XAMPP Control Panel and start **Apache** and **MySQL**.

### 2️⃣ Put the project in `htdocs`

```bash
cd C:\xampp\htdocs
git clone https://github.com/ali-maruf/rakta-bd.git
```

You should now have `C:\xampp\htdocs\rakta-bd\`.

### 3️⃣ Create the database

1. Open phpMyAdmin 👉 <http://localhost/phpmyadmin>
2. Click **Import**, choose `sql/database.sql` and click **Go**.
3. Import these two files the same way, in this order:
   - `sql/migrate_campus.sql` (adds campus targeting to requests)
   - `sql/migrate_privacy.sql` (adds the private-profile option for donors)

This creates the `blood_donation_db` database with 4 tables, the `eligible_donors` view, 12 sample donors and 5 sample requests.

### 4️⃣ Check the database login (optional)

If your MySQL user or password isn't the XAMPP default, edit `php/db.php`:

```php
$host = 'localhost';
$username = 'root';
$password = '';
$database = 'blood_donation_db';
```

### 5️⃣ Open the site

👉 <http://localhost/rakta-bd/>

### 6️⃣ Log in with a demo account

| | |
|---|---|
| 📧 Email | any seeded email, e.g. `rahim@university.edu.bd` |
| 🔑 Password | `demo123` |

Or create your own account on the **Register** page.

## 🗺️ Pages

| | Page | File | Purpose |
|---|---|---|---|
| 🏠 | Home | `index.php` | Hero, live stats, how it works |
| 📝 | Register | `register.php` | New donor sign-up |
| 🔐 | Login | `login.php` | Donor login |
| 🔎 | Find Donors | `donors.php` | Search and filter donors by eligibility |
| 📋 | Requests | `requests.php` | All blood requests, filterable |
| 🚨 | Post Request | `request.php` | Create an emergency request |
| 🤝 | Respond | `respond.php` | Respond to a specific request |
| 🏫 | Campus | `campus.php` | Your campus's donors and requests |
| 📊 | Dashboard | `dashboard.php` | Matching requests, history and donation logging |
| ℹ️ | About | `about.php` | Explains the database schema |

### 💬 Built-in chatbot

`php/chatbot_widget.php` + `php/chatbot_api.php` add a chat assistant to the site. Ask in plain language, e.g. *"O+ donors at BUET"* or *"urgent requests"*, and it searches donors, requests and stats straight from the database.

General (non-platform) questions get a quick answer from DuckDuckGo. For smarter AI answers, optionally set an `OPENROUTER_API_KEY` environment variable for Apache (a free key from [openrouter.ai](https://openrouter.ai/)). Never paste the key into the code.

## 🗄️ Database design

**Tables**

| Table | Holds |
|---|---|
| `donors` | Student profiles: blood group, last donation, eligibility |
| `blood_requests` | Emergency requests: urgency, status, hospital info |
| `donations` | History of every donation |
| `responses` | Donors responding to specific requests |

**View: `eligible_donors`** computes each donor's status automatically:

- 🆕 `Never Donated`: no donation on record yet
- ✅ `Eligible`: 90+ days since the last donation
- ⏳ `Not Eligible`: donated within the last 90 days

**Indexes** on `blood_group`, `campus`, `last_donation_date`, `request_status` and `request_blood` keep filtering fast. **Foreign keys** use `ON DELETE CASCADE` / `SET NULL` for referential integrity.

Example queries (JOINs, aggregates and more) are in [`sql/demo_queries.sql`](sql/demo_queries.sql).

## 🎓 DBMS highlights

1. 🧱 **4 normalized tables** with proper relationships
2. 👁️ A **view** for computed eligibility (`eligible_donors`)
3. 🔒 **ENUM constraints** for blood groups, urgency and status
4. ⚡ **Indexes** on every common filter column
5. 🔗 **Foreign keys** with cascade rules
6. 🛡️ **Prepared statements** against SQL injection
7. 🔀 **Multi-table JOINs** in the dashboard
8. 📈 **Aggregates** (`COUNT`, `SUM`) for the live homepage stats
9. 📅 **Date arithmetic** (`DATEDIFF`) for the 90-day rule

---

<div align="center"><sub>Built with ❤️ for Bangladesh 🇧🇩 · every drop counts</sub></div>
