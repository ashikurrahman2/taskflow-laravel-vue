***TaskFlow SaaS Application

A Taskflow web application built with Laravel, Inertia.js, and Vue 3, styled with Tailwind CSS. Includes email based OTP verification during registration, light/dark mode, and a full task CRUD system with search and filtering.

***Tech Stack

1.Backend: Laravel [version: 12.x]
2.Frontend: Vue 3 + Inertia.js
3.Styling: Tailwind CSS
4.Database: MySQL 
5.Auth: Laravel Breeze(customized) with email OTP verification
6.Other: SweetAlert2(delete confirmations)


***Features
1.User registration with 6-digit email OTP verification (10-minute expiry, resend support)
2.Login / logout system
3.Light/dark mode toggle (persisted via localStorage)


***Task management:
1.Create, edit, delete tasks (with confirmation modal)
2.Desktop table view + mobile card view in Dashboard
3.Dashboard page: Search and filter (Task title, status, priority, Due Date etc.)
4.Task detail page: title, description, status (Todo / In Progress / In Review / Done /   Cancelled), priority (Low / Medium / High / Urgent), due date, assigned to

*** Design Decisions, Assumptions & Improvements

1.Auth stack: Used Laravel's built-in auth scaffolding (Breeze) as a base and extended it with a custom email OTP verification step, so registration only completes after the user confirms a 6-digit code sent to their email rather than relying solely on the standard email verification link.

2.OTP flow: OTP codes are 6 digits, expire after 10 minutes, and can be resent. The code is stored on the users table (otp_code, otp_expires_at) rather than a separate table, since only one active OTP per user is needed at a time.

3.Frontend architecture: Chose Inertia.js + Vuejs 3 over a separate SPA/API split to keep routing, validation, and session handling on the Laravel side while still getting a fully reactive frontend reduces duplication of validation logic between backend and frontend.

4.Styling: Tailwind CSS utility classes throughout, with a light/dark mode toggle persisted in localStorage so the preference survives page reloads without needing a backend round trip.

5.Task list UI: Implemented as a responsive table on desktop and a card layout on mobile, rather than a single responsive table, since dense tabular data doesn't degrade well on small screens.

6.Delete confirmations: Used SweetAlert2 modals for destructive actions (task delete) instead of native browser confirm() dialogs, for a more consistent and polished UX.
