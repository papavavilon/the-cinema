-- Вимога викладача: views. Показуємо результат збереженого SQL-запиту.
SELECT * FROM detailedbookings;
SELECT * FROM moviedetails;

-- Database: JOIN — поєднуємо сеанс із назвою фільму та залу.
SELECT m.Title,s.ShowDate,s.ShowTime,h.Name AS Hall
FROM Screening s JOIN Movie m ON m.Movie_ID=s.Movie_ID
JOIN CinemaHall h ON h.CinemaHall_ID=s.CinemaHall_ID;

-- Database: GROUP BY — рахуємо бронювання кожного фільму, зокрема фільми без бронювань.
SELECT m.Movie_ID,m.Title,COUNT(b.Booking_ID) AS BookingCount
FROM Movie m LEFT JOIN Booking b ON b.Movie_ID=m.Movie_ID
GROUP BY m.Movie_ID,m.Title;

-- Database: підзапит — знаходимо фільми довші за середню тривалість.
SELECT Title,Duration FROM Movie
WHERE TIME_TO_SEC(Duration)>(SELECT AVG(TIME_TO_SEC(Duration)) FROM Movie);

-- Database: ACID — зміна всередині транзакції не збережеться після ROLLBACK.
-- Запускати приклад тільки на демонстраційній базі.
START TRANSACTION;
UPDATE Movie SET Title='Rollback demonstration' WHERE Movie_ID=1;
ROLLBACK;
