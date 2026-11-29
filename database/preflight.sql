-- Перед міграцією всі результати повинні бути порожні. Нічого не виправляємо автоматично.
SELECT * FROM Screening WHERE ShowDate IS NULL OR ShowTime IS NULL OR CinemaHall_ID IS NULL OR Movie_ID IS NULL;
SELECT * FROM Seat WHERE SeatNumber IS NULL OR `Row` IS NULL OR CinemaHall_ID IS NULL;
SELECT * FROM Ticket WHERE Screening_ID IS NULL OR Seat_ID IS NULL OR Price_ID IS NULL OR Booking_ID IS NULL;
SELECT CinemaHall_ID,`Row`,SeatNumber,COUNT(*) FROM Seat
GROUP BY CinemaHall_ID,`Row`,SeatNumber HAVING COUNT(*)>1;
SELECT Invoice_ID,COUNT(*) FROM Booking WHERE Invoice_ID IS NOT NULL GROUP BY Invoice_ID HAVING COUNT(*)>1;
SELECT Booking_ID FROM Booking WHERE (User_ID IS NULL)=(GuestUser_ID IS NULL);
