# TherapyConnect

An online therapy platform that connects patients with licensed therapists. Patients can find a therapist, book a session, and message them. Admins approve therapists and manage users.

Built with plain **PHP, MySQL, HTML, CSS and JavaScript**, with no framework, as the final project for *Web Technologies (CSC336)* at COMSATS University Islamabad.

![TherapyConnect home page](screenshots/home.png)

---

## Screenshots

| Find a therapist | Book a session |
|---|---|
| ![Find a therapist](screenshots/find-therapists.png) | ![Book a session](screenshots/book-session.png) |

| Messages (text and voice) | Admin dashboard |
|---|---|
| ![Messages](screenshots/messages.png) | ![Admin dashboard](screenshots/admin-dashboard.png) |

| Therapist: appointments | Therapist: patients |
|---|---|
| ![Therapist appointments](screenshots/therapist-appointments.png) | ![Therapist patients](screenshots/therapist-patients.png) |

| Login (with demo accounts) | Register as patient or therapist |
|---|---|
| ![Login](screenshots/login.png) | ![Register](screenshots/register.png) |

---

## Features

### For patients
- Search therapists by name or specialization, and sort by rating, experience or price
- Book a video, audio or chat session, with a date and time-slot picker
- The booking checks for conflicts, so the same therapist can't be double-booked
- Dashboard showing upcoming sessions, past sessions and recent messages

### For therapists
- Sign up with a specialization, license number, experience and hourly rate
- A new account stays **pending** until an admin approves it
- Patient list, appointment management (mark a session completed or cancel it) and profile editing

### For admins
- Platform stats: patients, therapists, appointments and revenue
- Approve, suspend, reactivate or delete users
- Filter users by role and status, and search by name or email

### Shared
- Text **and voice messages** between patients and therapists
- Video-call screen with camera and microphone access, built on the browser's WebRTC APIs
- Role-based navigation with an unread-message badge

---

## Tech stack

| Layer    | Technology |
|----------|------------|
| Backend  | PHP 7.4+ (sessions, MySQLi) |
| Database | MySQL 8 / MariaDB (InnoDB, utf8mb4) |
| Frontend | HTML5, CSS3 (flexbox / grid), vanilla JavaScript |
| Media    | WebRTC `getUserMedia`, MediaRecorder for voice notes |

---

## Security basics

- Passwords are hashed with `password_hash()` (bcrypt) and checked with `password_verify()`
- Prepared statements are used for database queries that take user input
- Input is cleaned and output is escaped against XSS
- Role checks on every dashboard page: patients, therapists and admins only see their own area

---

## Database

There are four tables: `users`, `therapists`, `appointments` and `messages`.

- One user can have **one** therapist profile
- One user can have **many** appointments and messages
- Foreign keys use `ON DELETE CASCADE`, so deleting a user also cleans up their appointments and messages

The full schema and demo data are in [`database.sql`](database.sql).

---

## Run it locally (XAMPP)

1. Install [XAMPP](https://www.apachefriends.org/) and start **Apache** and **MySQL**
2. Copy this folder into `htdocs/`, for example `htdocs/TherapyConnect`
3. Open **phpMyAdmin**, create a database called `therapyconnect`, then import `database.sql`
4. Visit `http://localhost/TherapyConnect`

The database settings are in [`config/db.php`](config/db.php). They default to `root` with no password.

### Demo accounts

All demo accounts use the password `admin123`.

| Role      | Email |
|-----------|-------|
| Patient   | `john.doe@email.com` |
| Therapist | `sarah.johnson@therapy.com` |
| Admin     | `admin@therapyconnect.com` |

---

## Project structure

```
TherapyConnect/
├── index.php, about.php, contact.php, privacy.php, terms.php   # public pages
├── auth/        # login, register, logout
├── patient/     # dashboard, find therapists, book appointment, profile
├── therapist/   # dashboard, patients, profile
├── admin/       # dashboard, manage users, profile
├── shared/      # appointments, messages, video call (used by all roles)
├── includes/    # header and footer
├── config/      # database connection and helper functions
└── database.sql # schema and demo data
```

---

## Limitations and next steps

This is a student project, not a production medical system.

- **Video calls:** the call screen opens your camera and microphone, but a signaling server is still needed to connect two people for real
- **Not HIPAA-certified:** a real deployment would need encryption at rest, audit logging and a compliance review
- **Ideas for later:** payment processing, email notifications and a mobile app

---

## Authors

- **Sakina Abbas**
- **Ayesha Mansoor**

Data Science, COMSATS University Islamabad, December 2025
