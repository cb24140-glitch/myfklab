# Product

## Platform

web

## Users

MyFKLab serves the Faculty of Computing (FK) laboratories at UMPSA. It has three roles, defined by the approved `User.role` ENUM:

- **Lab Technical Staff** are the primary, heaviest day-to-day users. They work at a lab or office computer: they register and maintain equipment, identify items by QR code, and review students' borrowing-eligibility documents.
- **Students** are the largest group but use the system in short visits, mostly on a phone: they register an account, submit borrowing-verification documents and check their status. Later modules add slot booking and equipment borrowing.
- **System Administrators** use a desktop to approve or reject new accounts and to manage user records.

## Product Purpose

MyFKLab replaces a mix of paper forms, manual spreadsheets and scattered WhatsApp and email requests. It brings lab reservations, workstation booking, equipment borrowing, returns and staff verification into one system with a single record of who did what.

Success means staff can see and act on what needs their attention without chasing messages, and students can complete a lab task and know its status without asking anyone.

## Positioning

It is built around the faculty's actual lab workflow and records: accounts approved by an administrator, borrowing eligibility verified from documents before any borrowing, equipment identified by its own QR code, and every decision stamped with the staff member who made it.

## Operating Context

- BCS2243 Web Engineering group project, built in four modules:
  1. Login, User Management and Equipment Registration
  2. Lab Venue and Slot Reservation
  3. Hardware Borrowing and Return
  4. Penalty Management
- Module 1 pages, from the approved presentation model:
  - login and student registration
  - user management with account approval
  - user profile
  - borrowing-verification submission and review
  - equipment management and registration
  - equipment QR identification
  - the Lab Technical Staff dashboard
- Staff often identify equipment physically, by scanning or looking up its QR code at the bench.

## Capabilities and Constraints

- **Stack:** Laravel 12 (PHP 8.2), Blade, Tailwind CSS 4, Alpine.js, GSAP and MySQL. Laravel MVC structure. No React, Vue or other frontend framework without approval.
- **The database schema is frozen.** The approved ERD and Data Dictionary (`docs/DATABASE_SCHEMA.md`) are authoritative. The interface adapts to the schema, never the reverse.
- **Terminology** follows the schema exactly: roles `Student`, `Lab Technical Staff`, `System Administrator`; account and verification statuses `Pending`, `Approved`, `Rejected`.
- **Equipment availability** is free text in the schema; it has no approved value list.
- **Module boundaries:** Module 1 is owned by this branch. Modules 2 and 3 are integrated later from the group's repository. Module 4 belongs to another team member and must not be changed.
- **No "Remember me"** (the schema has no `remember_token`). Sessions and cache are file-based.

## Brand Commitments

- Name: **MyFKLab**, for the Faculty of Computing, UMPSA.
- The UMPSA logo is not available in the project; any placeholder must be labelled as one.
- Language: English.

## Evidence on Hand

- `docs/DATABASE_SCHEMA.md`: the approved schema and module ownership.
- Module 1 presentation model: eight figures, kept outside the repo by the project leader.
- No real usage figures, testimonials or production data exist. Demo content (the seeded demonstration accounts and records) must be clearly demo data and must not be presented as real records.

## Product Principles

1. Staff attention first: surface what is waiting for a decision before anything else.
2. One record, one truth: every status shown comes from the system's own data, with who changed it and when.
3. Short visits for students: any student task should finish quickly on a phone.
4. The schema is the contract: features fit the approved data model instead of bending it.

## Accessibility & Inclusion

WCAG 2.2 AA as the baseline, which covers keyboard operation, visible focus, sufficient contrast and touch targets. Reduced-motion and reduced-transparency preferences must be respected.
