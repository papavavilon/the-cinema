# Відповідність курсу: перевірка 30.11.2026

Це карта доказів, а не обіцянка оцінки викладача.
Обов'язкові функції беремо з DWP Assignment_2026, теми PHP — з Summary та OOP-лекцій.
Не кожна тема лекції є обов'язковою функцією сайту.

## Що можна показати у коді

| Вимога або тема | Реальний приклад | Що пояснити |
|---|---|---|
| DWP: PHP, щонайменше три створені об'єкти | Database, ControllerFactory, MoviesController, MoviesModel | Хто створює об'єкт і для чого |
| DWP: design pattern | index.php, includes/ControllerFactory.php, папки MVC | Front Controller приймає запит, Factory обирає клас, MVC ділить задачі |
| Summary: interface, abstract, inheritance | ControllerInterface, BaseController, StaffController | Спільний контракт, спільне PDO, захист адмінки |
| Summary: polymorphism | ControllerFactory::create(): ControllerInterface | Різні контролери мають однаковий handle() |
| Summary: encapsulation, getters, magic methods | ImageResizer | private приховує стан; getters читають розміри; __destruct звільняє ресурс |
| Summary: масиви, цикли, умови, switch | routes.php, ScheduleService, ImageResizer::save | Маршрути, вибір сеансів і формат картинки |
| Summary: upload/resizer, OOP Lecture 04.3 | uploads.php, ImageResizer, MovieMediaService | MIME, розмір, пропорції, запис файлу та прибирання після помилки |
| DWP: захист сесією | StaffController, LoginAction, security.php | Перевірка прав, password_hash/verify, CSRF |
| DWP: CRUD | StaffContentController, ContentValidator, AdminModel | Перевірені дані потрапляють у підготовлений PDO-запит |
| DWP: каталог, зали, новини, дані компанії | MoviesModel, AboutModel, NewsModel, HomeModel | Дані беруться з MySQL, а не з HTML |
| DWP: бронювання до 5 місць | selection.php, CheckoutAction, TicketHistoryModel | Сервер перевіряє місця й суму; транзакція захищає запис |
| DWP: рахунки й огляд | StaffInvoiceAction, StaffBookingsController | Доступ до рахунку, скасування зі збереженням історії |
| DWP: лист власнику | SendMessageAction, MailService | Код готовий; справжня доставка НЕ підтверджена без SMTP |
| Database: schema, views, triggers | database/schema.sql, exam-queries.sql | 25 таблиць, 2 views, 2 triggers локально |
| Database: integrity, ACID | FK/UNIQUE/CHECK, ScheduleGuardModel, CheckoutAction | Цілісність, блокування, COMMIT/ROLLBACK |

Singleton, власні __get/__set та окремі setters не додано штучно: вони не потрібні цим об'єктам.
MD5/SHA для паролів з оглядових слайдів не використовуємо: тут password_hash/password_verify.
Нових JavaScript-технологій не додано. HTML залишається у PHP-шаблонах, CSS/JS — у своїх файлах.

## Перевірено на ізольованій копії

- Усі маршрути Factory, неправильні HTTP-методи та невідомі адреси.
- Реєстрація, вхід, профіль, працівник, форми адмінпанелі та CRUD новин/фільмів.
- Контактна форма і відмова для неправильного CSRF.
- Гостьове бронювання, повторний продаж місця, закритий чужий рахунок, скасування.
- Справжнє multipart-завантаження, зменшення 1800×2700 до 1000×1500.
- Неправильна друга картинка відкочує зміну фільму й прибирає першу нову картинку.
- Успішна заміна прибирає старий файл, якщо база більше на нього не посилається.
- Прозорість PNG, пропорції, заборона розтягування маленьких картинок.
- UNIQUE для місць і квитків, правило власника, trigger від перетину сеансів, ROLLBACK.
- View працює з ONLY_FULL_GROUP_BY; генератор дає три різні часи щонайменше 65% фільмів.
- Повторна генерація не дублює розклад; конфліктів у залах немає.

Тести змін даних не виконуються на робочій базі.

## Локальна база та хостинг

InfinityFree не надає потрібних прав на views/triggers: їх демонструємо у локальному XAMPP.
PHP ScheduleGuardModel перевіряє конфлікти на хостингу, але це не тотожне тригеру для довільного SQL.
Не можна стверджувати, що хостинг має всі об'єкти локальної бази.
Зміни цього етапу не потребують міграції робочої бази.
У XAMPP виявлено стару структуру mysql.proc: mysqldump --routines завершується помилкою.
Пряме читання mysql.proc підтвердило: routines у thecinema_v2 відсутні.
Таблиці, дані, views і triggers успішно експортовано та відновлено в тестову базу.
Оновлення системних таблиць XAMPP — окрема операція обслуговування, цього разу не виконувалась.

## Що залишилося до повної готовності до захисту

1. Налаштувати SMTP приватно та перевірити справжній лист власнику і відновлення пароля.
2. Перевірити обліковий запис працівника на домені: у попередньому експорті Admin була порожня.
   Не відкривати публічний setup без захисту; локальний setup навмисно доступний лише на localhost.
3. Звірити ER/реляційну діаграми зі схемою, оновити sitemap/flowchart та розділ про OOP/patterns у звіті.
4. Уточнити у викладача склад WISEflow, кількість звітів і прийнятність локальної демонстрації views/triggers.
5. Підготувати по 10 хвилин виступу на предмет і самостійно пройти приклад запиту від форми до бази.

Справжня оплата у brief бажана, тому демонстраційний checkout позначаємо чесно.
Дизайн/UX потребує окремого зіставлення з матеріалами UX; цей етап перевіряє PHP та Database.
