-- Database: цілісність даних — обов’язкові зв’язки, унікальні місця та один власник бронювання.
ALTER TABLE `Screening`
  MODIFY `ShowDate` date NOT NULL,
  MODIFY `ShowTime` time NOT NULL,
  MODIFY `CinemaHall_ID` int(11) NOT NULL,
  MODIFY `Movie_ID` int(11) NOT NULL;

ALTER TABLE `Seat`
  MODIFY `SeatNumber` int(11) NOT NULL,
  MODIFY `Row` int(11) NOT NULL,
  MODIFY `CinemaHall_ID` int(11) NOT NULL;

ALTER TABLE `Ticket`
  MODIFY `Screening_ID` int(11) NOT NULL,
  MODIFY `Seat_ID` int(11) NOT NULL,
  MODIFY `Price_ID` int(11) NOT NULL,
  MODIFY `Booking_ID` int(11) NOT NULL;

ALTER TABLE Seat ADD UNIQUE KEY unique_hall_seat (CinemaHall_ID,`Row`,SeatNumber);

ALTER TABLE Booking ADD UNIQUE KEY unique_booking_invoice (Invoice_ID),
  ADD CONSTRAINT booking_owner CHECK ((User_ID IS NULL) <> (GuestUser_ID IS NULL));
