INSERT INTO customers (customer_id, full_name, email, phone, city, member_since) VALUES
(1, 'Budi Santoso',  'budi@example.com',  '081234567801', 'Yogyakarta', now_wib() - INTERVAL '120 days'),
(2, 'Siti Rahma',    'siti@example.com',  '081234567802', 'Sleman',     now_wib() - INTERVAL '90 days'),
(3, 'Andi Pratama',  'andi@example.com',  NULL,           'Bantul',     now_wib() - INTERVAL '45 days'),
(4, 'Dewi Lestari',  'dewi@example.com',  '081234567804', 'Jakarta',    now_wib() - INTERVAL '20 days'),
(5, 'Rizky Maulana', 'rizky@example.com', '081234567805', 'Yogyakarta', now_wib() - INTERVAL '7 days');

INSERT INTO movies (movie_id, title, genre, duration_min, rating_age, release_date, is_showing) VALUES
(1, 'Interstellar',     'Fiksi Ilmiah', 169, '13+', '2014-11-07', 1),
(2, 'Dune: Part Two',   'Fiksi Ilmiah', 166, '13+', '2024-03-01', 1),
(3, 'Inside Out 2',     'Animasi',       96, 'SU',  '2024-06-14', 1),
(4, 'Oppenheimer',      'Drama',        180, '17+', '2023-07-21', 1),
(5, 'Agak Laen',        'Komedi',       119, '13+', '2024-02-01', 1),
(6, 'The Dark Knight',  'Aksi',         152, '13+', '2008-07-18', 0),
(7, 'Pengabdi Setan 2', 'Horor',        119, '17+', '2022-08-04', 0);

INSERT INTO studios (studio_id, studio_name, studio_type, capacity) VALUES
(1, 'Studio 1', 'Reguler',  48),
(2, 'Studio 2', 'Reguler',  48),
(3, 'Studio 3', 'Premiere', 24),
(4, 'Studio 4', 'IMAX',     80);

INSERT INTO showtimes (showtime_id, movie_id, studio_id, starts_at, price) VALUES
(1,  1, 1, now_wib()::DATE - 2 + TIME '13:30:00',  50000),
(2,  3, 2, now_wib()::DATE - 2 + TIME '13:30:00',  45000),
(3,  2, 4, now_wib()::DATE - 2 + TIME '20:30:00',  75000),
(4,  1, 1, now_wib()::DATE + TIME '13:30:00',  50000),
(5,  1, 1, now_wib()::DATE + TIME '20:30:00',  50000),
(6,  2, 2, now_wib()::DATE + TIME '17:00:00',  50000),
(7,  3, 2, now_wib()::DATE + TIME '10:00:00',  45000),
(8,  4, 3, now_wib()::DATE + TIME '20:30:00', 100000),
(9,  2, 4, now_wib()::DATE + TIME '17:00:00',  75000),
(10, 5, 1, now_wib()::DATE + TIME '10:00:00',  40000),
(11, 1, 4, now_wib()::DATE + 1 + TIME '13:30:00',  75000),
(12, 3, 1, now_wib()::DATE + 1 + TIME '13:30:00',  45000),
(13, 2, 2, now_wib()::DATE + 1 + TIME '20:30:00',  50000),
(14, 5, 2, now_wib()::DATE + 1 + TIME '17:00:00',  40000),
(15, 4, 1, now_wib()::DATE + 1 + TIME '17:00:00',  50000),
(16, 3, 1, now_wib()::DATE + 2 + TIME '10:00:00',  45000),
(17, 2, 3, now_wib()::DATE + 2 + TIME '20:30:00', 100000),
(18, 1, 2, now_wib()::DATE + 2 + TIME '17:00:00',  50000),
(19, 5, 1, now_wib()::DATE + 2 + TIME '20:30:00',  40000),
(20, 4, 4, now_wib()::DATE + 3 + TIME '17:00:00',  75000),
(21, 3, 2, now_wib()::DATE + 3 + TIME '13:30:00',  45000);

INSERT INTO bookings (booking_id, customer_id, showtime_id, booked_at, status) VALUES
(1,  1, 1,  now_wib() - INTERVAL '3 days',  'Confirmed'),
(2,  2, 2,  now_wib() - INTERVAL '3 days',  'Confirmed'),
(3,  3, 3,  now_wib() - INTERVAL '3 days',  'Cancelled'),
(4,  1, 5,  now_wib() - INTERVAL '1 days',  'Confirmed'),
(5,  4, 6,  now_wib() - INTERVAL '1 days',  'Confirmed'),
(6,  5, 8,  now_wib() - INTERVAL '5 hours', 'Pending'),
(7,  2, 9,  now_wib() - INTERVAL '1 days',  'Confirmed'),
(8,  4, 11, now_wib() - INTERVAL '2 hours', 'Confirmed'),
(9,  3, 13, now_wib() - INTERVAL '1 hours', 'Confirmed'),
(10, 5, 1,  now_wib() - INTERVAL '3 days',  'Confirmed');

INSERT INTO tickets (booking_id, seat_code, price) VALUES
(1,  'D5',  50000), (1,  'D6',  50000),
(2,  'C3',  45000), (2,  'C4',  45000), (2, 'C5', 45000),
(3,  'E1',  75000),
(4,  'D4',  50000), (4,  'D5',  50000),
(5,  'A1',  50000),
(6,  'B2', 100000), (6,  'B3', 100000),
(7,  'F7',  75000), (7,  'F8',  75000),
(8,  'E4',  75000), (8,  'E5',  75000), (8, 'E6', 75000), (8, 'E7', 75000),
(9,  'C1',  50000),
(10, 'A3',  50000);

SELECT setval(pg_get_serial_sequence('customers', 'customer_id'), (SELECT MAX(customer_id) FROM customers));
SELECT setval(pg_get_serial_sequence('movies', 'movie_id'),       (SELECT MAX(movie_id) FROM movies));
SELECT setval(pg_get_serial_sequence('studios', 'studio_id'),     (SELECT MAX(studio_id) FROM studios));
SELECT setval(pg_get_serial_sequence('showtimes', 'showtime_id'), (SELECT MAX(showtime_id) FROM showtimes));
SELECT setval(pg_get_serial_sequence('bookings', 'booking_id'),   (SELECT MAX(booking_id) FROM bookings));
SELECT setval(pg_get_serial_sequence('tickets', 'ticket_id'),     (SELECT MAX(ticket_id) FROM tickets));
