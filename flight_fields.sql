CREATE TABLE IF NOT EXISTS flight_requests (
  booking_id INT PRIMARY KEY,
  origin CHAR(3) NOT NULL,
  destination CHAR(3) NOT NULL,
  journey ENUM('oneway','round') NOT NULL,
  baggage_kg TINYINT UNSIGNED NOT NULL,
  offer_id VARCHAR(128) NULL,
  itinerary TEXT NULL,
  quote_amount DECIMAL(14,3) NULL,
  currency CHAR(3) NULL,
  expires_at DATETIME NULL,
  CONSTRAINT flight_booking FOREIGN KEY (booking_id) REFERENCES bookings(booking_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
