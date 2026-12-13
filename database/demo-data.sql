-- Database: демонстраційні дані лише для нової порожньої бази; не імпортувати в робочу.
START TRANSACTION;
INSERT INTO Genre (Genre_ID,Name) VALUES (1,'Drama');
INSERT INTO Version (Version_ID,Format,AdditionalFee) VALUES (1,'2D',0);
INSERT INTO Movie (Movie_ID,Title,Duration,Genre_ID,Version_ID,Year)
VALUES (1,'Cinema Demo', '02:00:00',1,1,2026), (2,'Second Demo','01:30:00',1,1,2026);
INSERT INTO CinemaHall (CinemaHall_ID,Name,TotalSeats) VALUES (1,'Demo Hall',3);
INSERT INTO Company (Company_ID,Name,Description,OpeningHours,Email,Location)
VALUES (1,'The Cinema','A small cinema for film nights in Esbjerg.','Daily 10:00–23:00',
        'owner@example.invalid','Esbjerg, Denmark');
INSERT INTO News (News_ID,Title,Content,DatePosted)
VALUES (1,'Welcome to The Cinema','Our programme is ready to explore.',CURRENT_DATE);
INSERT INTO LandingMovies (LandingMovie_ID,Movie_ID,DisplayOrder) VALUES (1,1,1);
INSERT INTO Seat (Seat_ID,SeatNumber,`Row`,CinemaHall_ID) VALUES (1,1,1,1),(2,2,1,1),(3,3,1,1);
INSERT INTO TicketPrice (Price_ID,Type,Price) VALUES (1,'Adult',100);
INSERT INTO GuestUser (GuestUser_ID,Firstname,Lastname,Email) VALUES (1,'Demo','Guest','demo@example.invalid');
INSERT INTO Screening (Screening_ID,ShowDate,ShowTime,CinemaHall_ID,Movie_ID)
VALUES (1,CURRENT_DATE+INTERVAL 1 DAY,'10:00:00',1,1);
INSERT INTO Invoice (Invoice_ID,InvoiceDate,TotalAmount,InvoiceStatus)
VALUES (1,CURRENT_DATE,100,'Demo confirmed');
INSERT INTO Booking (Booking_ID,Movie_ID,GuestUser_ID,BookingDate,NumberOfTickets,
                     PaymentStatus,TotalPrice,Invoice_ID)
VALUES (1,1,1,CURRENT_DATE,1,'Demo confirmed',100,1);
INSERT INTO Ticket (Ticket_ID,Screening_ID,Seat_ID,Price_ID,Booking_ID)
VALUES (1,1,1,1,1);
COMMIT;
