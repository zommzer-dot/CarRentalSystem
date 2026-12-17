
CREATE DATABASE car_rental_db;

USE car_rental_db;

CREATE TABLE offices (
    office_id INT AUTO_INCREMENT PRIMARY KEY,
    office_name VARCHAR(100) NOT NULL,
    address VARCHAR(255),
    phone VARCHAR(20)
);

CREATE TABLE customers (
    customer_id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    national_id VARCHAR(30),
    license_number VARCHAR(50)
);

CREATE TABLE cars (
    car_id INT AUTO_INCREMENT PRIMARY KEY,
    model VARCHAR(100) NOT NULL,
    brand VARCHAR(100),
    car_year INT,
    plate_id VARCHAR(30) UNIQUE NOT NULL,
    color VARCHAR(30),
    transmission VARCHAR(30),
    fuel_type VARCHAR(30),
    daily_price DECIMAL(10,2),
    status ENUM('Active','Rented','Out of Service')
    DEFAULT 'Active',
    office_id INT,
    FOREIGN KEY (office_id) REFERENCES offices(office_id)
);

CREATE TABLE reservations (
    reservation_id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    car_id INT NOT NULL,
    pickup_office INT NOT NULL,
    return_office INT NOT NULL,
    reservation_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    pickup_date DATE NOT NULL,
    return_date DATE NOT NULL,
    total_amount DECIMAL(10,2),
    status ENUM(
        'Pending','Confirmed','Picked Up',
        'Completed','Cancelled'
    ) DEFAULT 'Pending',
    FOREIGN KEY (customer_id) REFERENCES customers(customer_id),
    FOREIGN KEY (car_id) REFERENCES cars(car_id),
    FOREIGN KEY (pickup_office) REFERENCES offices(office_id),
    FOREIGN KEY (return_office) REFERENCES offices(office_id)
);

CREATE TABLE payments (
    payment_id INT AUTO_INCREMENT PRIMARY KEY,
    reservation_id INT NOT NULL,
    payment_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    amount DECIMAL(10,2) NOT NULL,
    payment_method VARCHAR(30),
    payment_status ENUM('Paid','Pending','Refunded')
    DEFAULT 'Pending',
    FOREIGN KEY (reservation_id)
    REFERENCES reservations(reservation_id)
);
----------------------------------------------------------------------------------
USE car_rental_db;

INSERT INTO offices (office_name, address, phone)
VALUES
('Alexandria Main Office', 'Alexandria, Egypt', '01000000001'),
('Cairo Office', 'Cairo, Egypt', '01000000002'),
('Giza Office', 'Giza, Egypt', '01000000003');

INSERT INTO cars
(model, brand, car_year, plate_id, color,
transmission, fuel_type, daily_price, status, office_id)
VALUES
('Corolla', 'Toyota', 2023, 'ABC-123', 'White',
'Automatic', 'Petrol', 1200, 'Active', 1),

('Elantra', 'Hyundai', 2022, 'DEF-456', 'Black',
'Automatic', 'Petrol', 1000, 'Active', 1),

('Sunny', 'Nissan', 2021, 'GHI-789', 'Silver',
'Manual', 'Petrol', 800, 'Active', 2),

('Civic', 'Honda', 2024, 'JKL-321', 'Blue',
'Automatic', 'Petrol', 1500, 'Out of Service', 2),

('Sportage', 'Kia', 2023, 'MNO-654', 'Gray',
'Automatic', 'Petrol', 1800, 'Active', 3);
--------------------------------------------------------------------------------
CREATE TABLE admins (
    admin_id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL
);