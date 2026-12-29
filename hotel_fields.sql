CREATE TABLE IF NOT EXISTS hotel_requests (
    booking_id INT PRIMARY KEY,
    location VARCHAR(160) NOT NULL,
    rooms TINYINT UNSIGNED NOT NULL,
    adults TINYINT UNSIGNED NOT NULL,
    child_ages VARCHAR(32) NOT NULL DEFAULT '',
    CONSTRAINT hotel_booking FOREIGN KEY (booking_id) REFERENCES bookings(booking_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
