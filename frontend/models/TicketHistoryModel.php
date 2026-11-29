<?php

// Database: історичні дані. Зберігаємо копію квитка, щоб зміна тарифу не переписала покупку.
class TicketHistoryModel extends BaseModel
{
    public function available(): bool
    {
        return (bool) $this->query(
            "SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() " .
            "AND TABLE_NAME='TicketHistory'"
        )->fetchColumn();
    }

    // Нові покупки мають ціну на момент продажу; для старих її чесно залишаємо невідомою.
    public function capture(int $booking, bool $newPurchase = false): void
    {
        if (!$this->available()) {
            throw new RuntimeException("Database upgrade required before completing this operation.");
        }
        $this->query(
            "INSERT INTO TicketHistory " .
            "(Ticket_ID,Booking_ID,ShowDate,ShowTime,`Row`,SeatNumber,Hall,Type,MovieTitle,UnitPrice) " .
            "SELECT t.Ticket_ID,t.Booking_ID,s.ShowDate,s.ShowTime,st.`Row`,st.SeatNumber,h.Name,p.Type,m.Title, " .
            "CASE WHEN ?=1 THEN p.Price+COALESCE(v.AdditionalFee,0) ELSE NULL END " .
            "FROM Ticket t JOIN Screening s ON s.Screening_ID=t.Screening_ID " .
            "JOIN Movie m ON m.Movie_ID=s.Movie_ID LEFT JOIN Version v ON v.Version_ID=m.Version_ID " .
            "JOIN Seat st ON st.Seat_ID=t.Seat_ID JOIN CinemaHall h ON h.CinemaHall_ID=s.CinemaHall_ID " .
            "JOIN TicketPrice p ON p.Price_ID=t.Price_ID WHERE t.Booking_ID=? " .
            "AND NOT EXISTS (SELECT 1 FROM TicketHistory x WHERE x.Ticket_ID=t.Ticket_ID)",
            [(int) $newPurchase, $booking]
        );
    }

    public function tickets(int $booking): PDOStatement
    {
        return $this->query("SELECT * FROM TicketHistory WHERE Booking_ID=? ORDER BY Ticket_ID", [$booking]);
    }
}
