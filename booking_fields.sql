ALTER TABLE bookings
  ADD COLUMN IF NOT EXISTS departure_date DATE NULL,
  ADD COLUMN IF NOT EXISTS return_date DATE NULL,
  ADD COLUMN IF NOT EXISTS travel_type ENUM('Flight','Hotel','Package') NULL;
