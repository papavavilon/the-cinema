# Relational model from schema.sql

Generated from the current SQL schema. PK = primary key, FK = foreign key.

| Relation | All columns (PK and FK marked) |
|---|---|
| Admin | Admin_ID PK, Email, Password |
| AuthAttempts | ID PK, IP, Action, AttemptedAt |
| Booking | Booking_ID PK, Movie_ID FK, User_ID FK, GuestUser_ID FK, BookingDate, NumberOfTickets, PaymentStatus, TotalPrice, Payment_ID FK, Invoice_ID FK, Coupon_ID FK |
| CinemaHall | CinemaHall_ID PK, Name, TotalSeats |
| Company | Company_ID PK, Name, Description, OpeningHours, Email, Location |
| ContactMessages | Message_ID PK, Name, Email, Subject, Message, Submitted_At, Reply |
| Coupon | Coupon_ID PK, CouponCode, DiscountAmount, ExpireDate |
| Genre | Genre_ID PK, Name, Description |
| GuestUser | GuestUser_ID PK, Firstname, Lastname, Email, TelephoneNumber |
| Invoice | Invoice_ID PK, InvoiceDate, TotalAmount, InvoiceStatus |
| LandingMovies | LandingMovie_ID PK, Movie_ID FK, DisplayOrder |
| Login_Attempts | Login_Attempts_Id PK, Ip_Address, Attempt_Time, Success, Blocked_Until |
| MailOutbox | ID PK, Recipient, Subject, Body, CreatedAt |
| Media | Media_ID PK, FileName, UploadAt, IsFeatured, Format, Movie_ID FK, News_ID FK |
| Movie | Movie_ID PK, Title, Director, Language, Year, Duration, Rating, Description, TrailerLink, AgeLimit, Genre_ID FK, Version_ID FK |
| News | News_ID PK, Title, Content, DatePosted |
| PasswordResets | Reset_ID PK, Email, Token, Expiry |
| Payment | Payment_ID PK, AmountPaid, PaymentMethod, PaymentDate, PaymentStatus |
| Screening | Screening_ID PK, ShowDate, ShowTime, CinemaHall_ID FK, Movie_ID FK |
| Seat | Seat_ID PK, SeatNumber, Row, CinemaHall_ID FK |
| Ticket | Ticket_ID PK, Screening_ID FK, Seat_ID FK, Price_ID FK, Booking_ID FK |
| TicketHistory | Ticket_ID PK, Booking_ID FK, ShowDate, ShowTime, Row, SeatNumber, Hall, Type, MovieTitle, UnitPrice |
| TicketPrice | Price_ID PK, Type, Price, ValidFrom, ValidTo |
| User | User_ID PK, Name, Email, TelephoneNumber, Password |
| Version | Version_ID PK, Format, AdditionalFee |
