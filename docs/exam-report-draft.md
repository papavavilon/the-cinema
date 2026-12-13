# The Cinema - exam report draft

**Web Programming Backend / Databases.** Draft for review against the submitted application and live database. The live deployment, email delivery and the newly prepared clean installation still need direct verification. Adapt the description of your personal design and development process before submission.

## 1. Purpose and site map

The Cinema is a PHP cinema CMS. A visitor can browse films and halls, read news, inspect screenings, choose seats and complete a demonstration booking without a real charge. A registered visitor can see a profile and previous bookings. Staff manage the programme and company information through a session-protected dashboard.

| Page | Visitor's task |
|---|---|
| Home | See film highlights, news, today's screenings and company introduction. |
| Movies / movie | Filter the catalogue; see a film's details and upcoming screenings. |
| About / contact / news | Find halls and opening hours, send a message, read news. |
| Seat / overview / invoice | Choose seats and ticket types, review the total, confirm the demo booking, read the invoice. |
| Login / profile | Sign in, update contact details and inspect bookings. |
| Staff dashboard | Edit films, screenings, news, company details and featured films; inspect bookings and invoices. |

## 2. Architecture, OOP and design pattern

`index.php` receives every request. `ControllerFactory` selects a controller from explicit GET/POST route tables and returns a `ControllerInterface`; arbitrary class names from a URL are never instantiated. This is a Front Controller combined with a Factory. `BaseController` holds the PDO connection. The chosen controller validates input and invokes a model. `BaseModel` executes prepared SQL with parameters; PHP templates in `frontend/views` and `admin/views` render the result. HTML escaping uses `e()`.

Examples of instantiated classes are `Database` (creates the PDO connection), `ControllerFactory` (selects a route), `MoviesModel` (queries the catalogue), `CheckoutModel` (writes bookings) and `ImageResizer` (processes uploaded images). Shared `handle()` calls illustrate polymorphism; `StaffController` checks the staff session before serving protected actions. This separation is MVC-inspired rather than a strict framework implementation.

## 3. Booking flow

1. `MovieController` obtains the film and showtimes from the database.
2. `SeatController` displays available seats and ticket prices. The visitor submits the selected seats and ticket quantities.
3. `SelectSeatsAction` calls `selection()`. PHP rejects nonexistent or past screenings, more than five seats, seats outside the hall, occupied seats and mismatched ticket quantities. The choice and a fresh nonce are stored in the PHP session.
4. `OverviewController` validates the stored selection again and shows the calculated total.
5. `CheckoutAction` checks the nonce, starts a transaction, locks the screening and current ticket prices, and validates seats again. It creates a guest record if needed, an invoice, a booking, tickets and a purchase snapshot. A unique constraint on `(Screening_ID, Seat_ID)` is the last line of defence against simultaneous sale of the same seat.
6. On success it commits, clears the selection and redirects to the invoice. On failure `index.php` rolls back the transaction. Confirmation is a demo booking; no payment is charged.

![Booking flowchart](booking-flow.svg)

## 4. Sessions, uploads and security

Sessions contain a visitor or staff identifier, the temporary seat selection, the nonce and the CSRF token. Staff pages require `admin_id`; forms check a CSRF token; passwords use `password_hash` and `password_verify`. Queries with user values use PDO placeholders and displayed text is escaped. Login and contact requests are rate limited.

Staff image uploads allow only verified JPEG, PNG or WebP under 8 MiB. `ImageResizer` checks image dimensions before decoding, rejects more than 12 million pixels or excessive memory needs, scales without distortion and writes a freshly encoded image with a random filename. The upload directory forbids PHP execution. When a database transaction fails, `MovieMediaService` removes newly written images.

Contact form submissions are stored in the database; an actual email to the owner requires working SMTP settings. Staff can inspect saved messages. The available evidence does not establish successful external email delivery.

## 5. Relational database design

MariaDB/InnoDB stores 25 tables. `Movie` describes a film; `Screening` connects it to a `CinemaHall` and a time; `Seat` belongs to a hall; `Ticket` ties a specific seat to a screening, booking and price type. `Booking` belongs to a registered `User` or `GuestUser`, links to an `Invoice` and optionally a `Coupon` and `Payment`. `Genre`, `Version` and `TicketPrice` are separate entities. `Company`, `News` and `ContactMessages` support the CMS. The full list of relations, primary keys and foreign keys is in `database/schema.sql` and the model below.

![ER diagram generated from the SQL schema](er-diagram.svg)

### Relational data model

[Full relational model with all 25 tables](relational-model.md).

<!-- RDM_TABLE -->

The schema separates facts about films, halls, screenings, seats and customers, avoiding repeated lists in one row. `Booking.NumberOfTickets`, `Booking.TotalPrice`, `Invoice.TotalAmount`, `CinemaHall.TotalSeats` and the fields of `TicketHistory` deliberately retain calculated values or historical snapshots. They must be discussed as exceptions to a strict no-duplication interpretation of 3NF: a historical ticket price must survive later changes to the price list. The student should be ready to explain how these values are kept consistent and whether the examiner expects a strictly normalized alternative.

## 6. Database features and performance

The local schema creates two views: `moviedetails` joins movie attributes and images for the film pages, while `detailedbookings` combines bookings with film and customer names for the staff listing. Models use these views when available; the public host without them reads the underlying tables. The local demonstration is necessary to show the actual views in use.

Two triggers, `check_screening_overlap` and `check_screening_overlap_update`, reject INSERT and UPDATE of a screening that overlaps another film in the same hall, with a 15-minute buffer. The teacher confirmed that triggers may be demonstrated locally. A unique index on `Ticket(Screening_ID, Seat_ID)` prevents double sale; `AuthAttempts(IP, Action, AttemptedAt)` supports rate-limiting lookups. Foreign keys keep references consistent. `database/exam-queries.sql` contains further joins and aggregates to discuss at the exam; use `EXPLAIN` on the actual database before claiming measured performance.

`database/install.sql` creates a separate sample database including the schema, views, triggers and invented test records. It must not be imported over the working database. Database transactions make checkout atomic: either invoice, booking, tickets and history all commit, or all roll back.

## 7. Development process and verification

Describe here, in your own words, how you chose the entities, changed the schema, used Git and tested a booking. Before submitting, record the output of the PHP checks, an isolated SQL import, view and trigger queries, and a real-browser walkthrough. Add screenshots of the final site and ER model only after verifying them. SMTP delivery and the currently deployed version have not been independently confirmed in this draft.

**Sources:** `DWP Assignment_2026.pdf`; `Semester Project Exam Case (PBA-WD) 2026e.pdf`; the application's `database/schema.sql`, controllers, models and tests.
