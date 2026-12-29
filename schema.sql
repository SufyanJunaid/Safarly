-- Run in an empty MariaDB database. Only demo catalog entries are included.
CREATE TABLE users (
 user_id INT AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(100) NOT NULL,
 email VARCHAR(100) NOT NULL UNIQUE,
 password VARCHAR(255) NOT NULL,
 contact_info VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE travel (
 travel_id INT AUTO_INCREMENT PRIMARY KEY,
 destination VARCHAR(100) NOT NULL,
 departure_date DATE NULL,
 return_date DATE NULL,
 type ENUM('Flight','Hotel','Package') NOT NULL,
 price DECIMAL(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE bookings (
 booking_id INT AUTO_INCREMENT PRIMARY KEY,
 customer_id INT NOT NULL,
 travel_id INT NULL,
 booking_date DATE NOT NULL,
 status ENUM('Confirmed','Pending','Cancelled') NOT NULL,
 departure_date DATE NULL,
 return_date DATE NULL,
 travel_type ENUM('Flight','Hotel','Package') NULL,
 FOREIGN KEY (customer_id) REFERENCES users(user_id) ON DELETE CASCADE,
 FOREIGN KEY (travel_id) REFERENCES travel(travel_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO travel (travel_id,destination,type,price) VALUES
(1,'Paris','Flight',450),(2,'New York','Hotel',1200),(3,'Maldives','Package',3500),
(4,'Dubai','Flight',750),(5,'London','Hotel',950),(6,'Bangkok','Package',2500),
(7,'Rome','Flight',400),(8,'Sydney','Hotel',1800),(9,'Cape Town','Package',3500),
(10,'Istanbul','Flight',600),(11,'Barcelona','Hotel',1350),(12,'Amsterdam','Flight',700),
(13,'San Francisco','Package',3200),(14,'Hong Kong','Flight',800),(15,'Berlin','Hotel',1000),
(16,'Marrakech','Package',2200),(17,'Seoul','Flight',900),(18,'Auckland','Hotel',2500),
(19,'Mexico City','Package',2000),(20,'Beirut','Flight',550),(21,'Doha','Flight',650),
(22,'Cairo','Hotel',900),(23,'Bangkok','Package',2300),(24,'Los Angeles','Flight',1000),
(25,'Bora Bora','Package',4000),(26,'Tokyo','Package',3000);

