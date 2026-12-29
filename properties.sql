CREATE TABLE IF NOT EXISTS stay_properties (
    property_id INT PRIMARY KEY,
    title VARCHAR(100) NOT NULL,
    city VARCHAR(80) NOT NULL,
    area VARCHAR(80) NOT NULL,
    category VARCHAR(40) NOT NULL,
    nightly_usd INT UNSIGNED NOT NULL,
    capacity TINYINT UNSIGNED NOT NULL,
    amenities VARCHAR(160) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO stay_properties VALUES
(1,'Amber Courtyard','Karachi','Clifton','Hotel',72,3,'Wi-Fi, Breakfast, Air conditioning'),
(2,'Lagoon House','Maldives','North Male Atoll','Resort',245,3,'Wi-Fi, Pool, Breakfast'),
(3,'Bloomsbury Corner','London','Bloomsbury','Apartment',145,4,'Wi-Fi, Kitchen, Laundry'),
(4,'The Blue Door','Lahore','Gulberg','Hotel',58,2,'Wi-Fi, Breakfast, Parking'),
(6,'Margalla Garden Suites','Islamabad','F-7','Apartment',86,5,'Wi-Fi, Kitchen, Parking'),
(7,'Palm Shore','Dubai','Palm Jumeirah','Resort',210,4,'Wi-Fi, Pool, Breakfast'),
(8,'Pinewater Lodge','Skardu','Kachura','Cabin',96,4,'Wi-Fi, Heating, Parking'),
(9,'Valley View Inn','Hunza','Karimabad','Hotel',62,3,'Wi-Fi, Breakfast, Heating'),
(10,'Harbour Lights','Karachi','DHA','Resort',119,4,'Wi-Fi, Pool, Parking'),
(11,'Cedar Hideaway','Murree','Bhurban','Cabin',78,5,'Kitchen, Heating, Parking'),
(12,'Westminster Court','London','Westminster','Hotel',178,3,'Wi-Fi, Breakfast, Air conditioning'),
(13,'Creekside Loft','Dubai','Dubai Creek','Apartment',110,4,'Wi-Fi, Kitchen, Laundry'),
(14,'White Sands Villa','Bali','Seminyak','Villa',165,6,'Wi-Fi, Pool, Kitchen'),
(15,'Canal Studio','Amsterdam','Jordaan','Apartment',125,2,'Wi-Fi, Kitchen, Heating');

ALTER TABLE hotel_requests
    ADD COLUMN IF NOT EXISTS property_id INT NULL,
    ADD COLUMN IF NOT EXISTS nightly_usd INT UNSIGNED NULL,
    ADD COLUMN IF NOT EXISTS total_usd BIGINT UNSIGNED NULL,
    ADD FOREIGN KEY IF NOT EXISTS requested_property (property_id) REFERENCES stay_properties(property_id);
