-- Database: демонстраційні дані лише для нової порожньої бази; не імпортувати в робочу.
START TRANSACTION;
INSERT INTO Genre (Genre_ID,Name) VALUES (1,'Drama');
INSERT INTO Version (Version_ID,Format,AdditionalFee) VALUES (1,'2D',0);
INSERT INTO Movie (Movie_ID,Title,Duration,Genre_ID,Version_ID,Year)
VALUES (1,'Cinema Demo', '02:00:00',1,1,2026), (2,'Second Demo','01:30:00',1,1,2026);
INSERT INTO CinemaHall (CinemaHall_ID,Name,TotalSeats) VALUES (1,'Demo Hall',3);
INSERT INTO Seat (Seat_ID,SeatNumber,`Row`,CinemaHall_ID) VALUES (1,1,1,1),(2,2,1,1),(3,3,1,1);
INSERT INTO TicketPrice (Price_ID,Type,Price) VALUES (1,'Adult',100);
INSERT INTO GuestUser (GuestUser_ID,Firstname,Lastname,Email) VALUES (1,'Demo','Guest','demo@example.invalid');
INSERT INTO Screening (Screening_ID,ShowDate,ShowTime,CinemaHall_ID,Movie_ID)
VALUES (1,CURRENT_DATE+INTERVAL 1 DAY,'10:00:00',1,1);
COMMIT;
