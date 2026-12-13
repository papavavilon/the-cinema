<?php

// Запускати лише на окремій копії: тест навмисно змінює її розклад.
define('ROOT_PATH', dirname(__DIR__));
$config = require ROOT_PATH . '/config/database.php';
if (!str_starts_with($config['db_name'], 'cinema_course_test_')) {
    exit("Refusing to change a non-test database.\n");
}
date_default_timezone_set($config['timezone']);
spl_autoload_register(function (string $class): void {
    foreach (['includes', 'services', 'frontend/models', 'admin/models'] as $folder) {
        $file = ROOT_PATH . '/' . $folder . '/' . $class . '.php';
        if (is_file($file)) {
            require_once $file;
            return;
        }
    }
});
$db = (new Database($config))->connection();
function check(bool $ok, string $label): void
{
    if (!$ok) {
        throw new LogicException($label);
    }
    echo "PASS $label\n";
}
function rejected(PDO $db, string $sql, string $label): void
{
    try {
        $db->exec($sql);
        throw new LogicException('Accepted invalid data: ' . $label);
    } catch (PDOException $error) {
        check(true, $label);
    }
}

// Перевіряємо реальні обмеження, які має забезпечити MySQL.
$db->beginTransaction();
try {
    rejected($db, 'INSERT INTO Seat (SeatNumber,`Row`,CinemaHall_ID) SELECT SeatNumber,`Row`,CinemaHall_ID FROM Seat LIMIT 1',
        'unique physical seat');
    rejected($db, 'INSERT INTO Booking (User_ID,GuestUser_ID) VALUES (NULL,NULL)', 'one booking owner');
    rejected($db, 'INSERT INTO Ticket (Screening_ID,Seat_ID,Price_ID,Booking_ID) '
        . 'SELECT Screening_ID,Seat_ID,Price_ID,Booking_ID FROM Ticket LIMIT 1', 'unique ticket');
    rejected($db, 'INSERT INTO Screening (ShowDate,ShowTime,CinemaHall_ID,Movie_ID) '
        . 'SELECT ShowDate,ShowTime,CinemaHall_ID,Movie_ID FROM Screening LIMIT 1', 'trigger rejects overlap');
    $before = $db->query('SELECT COUNT(*) FROM News')->fetchColumn();
    $db->exec("INSERT INTO News (Title,Content,DatePosted) VALUES ('Rollback test','Test',CURRENT_DATE)");
} finally {
    $db->rollBack();
}
check($db->query('SELECT COUNT(*) FROM News')->fetchColumn() === $before, 'rollback removes new record');
$db->exec("SET SESSION sql_mode='STRICT_TRANS_TABLES,ONLY_FULL_GROUP_BY'");
check(count($db->query('SELECT * FROM moviedetails')->fetchAll()) === (int) $db->query('SELECT COUNT(*) FROM Movie')->fetchColumn(),
    'movie view supports strict grouping');
check((new MovieModel($db))->findMovie([1])->fetch() !== false, 'film page reads movie view');
check(count((new MoviesModel($db))->search('', '', '')) > 0, 'film catalogue reads movie view');
check(count((new AdminModel($db))->fetchBooking()->fetchAll()) > 0, 'staff bookings read booking view');

// Лише в тестовій копії звільняємо майбутній розклад без проданих квитків.
$db->exec('DELETE s FROM Screening s LEFT JOIN Ticket t ON t.Screening_ID=s.Screening_ID '
    . 'WHERE TIMESTAMP(s.ShowDate,s.ShowTime)>NOW() AND t.Ticket_ID IS NULL');
$service = new ScheduleService($db);
$added = $service->generate(14);
$target = (int) ceil($db->query('SELECT COUNT(*) FROM Movie')->fetchColumn() * 0.65);
$count = $db->query('SELECT COUNT(*) FROM (SELECT Movie_ID FROM Screening WHERE TIMESTAMP(ShowDate,ShowTime)>NOW() '
    . 'GROUP BY Movie_ID HAVING COUNT(DISTINCT ShowDate,ShowTime)>=3) coverage')->fetchColumn();
check($count >= $target, '65 percent of movies have three different showtimes');
check($added > 0 && $service->generate(14) === 0, 'repeat generation does not duplicate screenings');
$pair = $db->query('SELECT a.ShowDate,a.ShowTime,b.Screening_ID FROM Screening a '
    . 'JOIN Screening b ON b.CinemaHall_ID=a.CinemaHall_ID AND b.Screening_ID<>a.Screening_ID '
    . 'WHERE TIMESTAMP(a.ShowDate,a.ShowTime)>NOW() LIMIT 1')->fetch();
check($pair !== false, 'two screenings exist in a hall for UPDATE trigger test');
rejected($db, "UPDATE Screening SET ShowDate='" . $pair['ShowDate'] . "',ShowTime='" . $pair['ShowTime']
    . "' WHERE Screening_ID=" . (int) $pair['Screening_ID'], 'update trigger rejects overlap');
$conflicts = $db->query('SELECT COUNT(*) FROM Screening a JOIN Movie m ON m.Movie_ID=a.Movie_ID '
    . 'JOIN Screening b ON a.CinemaHall_ID=b.CinemaHall_ID AND a.Screening_ID<b.Screening_ID '
    . 'JOIN Movie n ON n.Movie_ID=b.Movie_ID WHERE TIMESTAMP(a.ShowDate,a.ShowTime)>NOW() '
    . 'AND TIMESTAMP(a.ShowDate,a.ShowTime)<DATE_ADD(TIMESTAMP(b.ShowDate,b.ShowTime),INTERVAL (TIME_TO_SEC(n.Duration)+900) SECOND) '
    . 'AND TIMESTAMP(b.ShowDate,b.ShowTime)<DATE_ADD(TIMESTAMP(a.ShowDate,a.ShowTime),INTERVAL (TIME_TO_SEC(m.Duration)+900) SECOND)')
    ->fetchColumn();
check((int) $conflicts === 0, 'no hall overlaps including cleanup time');
