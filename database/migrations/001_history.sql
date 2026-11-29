-- Database: історія квитків. Ціна до знижки; NULL означає, що стару ціну не було збережено.
CREATE TABLE TicketHistory (
  Ticket_ID int(11) NOT NULL PRIMARY KEY,
  Booking_ID int(11) NOT NULL,
  ShowDate date NOT NULL,
  ShowTime time NOT NULL,
  `Row` int(11) NOT NULL,
  SeatNumber int(11) NOT NULL,
  Hall varchar(255) NOT NULL,
  Type varchar(255) NOT NULL,
  MovieTitle varchar(255) NOT NULL,
  UnitPrice decimal(10,2) DEFAULT NULL,
  CONSTRAINT history_booking_fk FOREIGN KEY (Booking_ID) REFERENCES Booking (Booking_ID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

