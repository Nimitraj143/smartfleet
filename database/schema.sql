-- SmartFleet schema (MySQL / MariaDB). Import in phpMyAdmin or run: php database/setup.php
CREATE DATABASE IF NOT EXISTS smartfleet CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE smartfleet;

DROP TABLE IF EXISTS alerts;
DROP TABLE IF EXISTS trips;
DROP TABLE IF EXISTS location_pings;
DROP TABLE IF EXISTS devices;
DROP TABLE IF EXISTS vehicles;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  name           VARCHAR(100) NOT NULL,
  email          VARCHAR(150) NOT NULL UNIQUE,
  password_hash  VARCHAR(255) NOT NULL,
  role           ENUM('admin','manager','driver') NOT NULL DEFAULT 'driver',
  remember_token CHAR(64) NULL,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE vehicles (
  id              INT AUTO_INCREMENT PRIMARY KEY,
  name            VARCHAR(100) NOT NULL,
  plate           VARCHAR(20)  NOT NULL UNIQUE,
  type            VARCHAR(30)  NOT NULL DEFAULT 'Truck',
  driver_id       INT NULL,
  speed_limit     INT NOT NULL DEFAULT 80,
  fence_lat       DECIMAL(9,6) NULL,
  fence_lng       DECIMAL(9,6) NULL,
  fence_radius_km DECIMAL(7,2) NULL,
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_vehicle_driver FOREIGN KEY (driver_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE devices (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  vehicle_id INT NOT NULL UNIQUE,
  imei       VARCHAR(20) NOT NULL UNIQUE,
  api_key    CHAR(40)    NOT NULL UNIQUE,
  CONSTRAINT fk_device_vehicle FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE location_pings (
  id          BIGINT AUTO_INCREMENT PRIMARY KEY,
  vehicle_id  INT NOT NULL,
  lat         DECIMAL(9,6) NOT NULL,
  lng         DECIMAL(9,6) NOT NULL,
  speed       DECIMAL(5,1) NOT NULL DEFAULT 0,
  recorded_at DATETIME NOT NULL,
  INDEX idx_ping_vehicle_time (vehicle_id, recorded_at),
  CONSTRAINT fk_ping_vehicle FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE trips (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  vehicle_id  INT NOT NULL,
  started_at  DATETIME NOT NULL,
  ended_at    DATETIME NULL,
  distance_km DECIMAL(8,2) NOT NULL DEFAULT 0,
  max_speed   DECIMAL(5,1) NOT NULL DEFAULT 0,
  INDEX idx_trip_vehicle (vehicle_id, started_at),
  CONSTRAINT fk_trip_vehicle FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE alerts (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  vehicle_id INT NOT NULL,
  type       ENUM('overspeed','geofence') NOT NULL,
  message    VARCHAR(255) NOT NULL,
  created_at DATETIME NOT NULL,
  INDEX idx_alert_vehicle (vehicle_id, type, created_at),
  CONSTRAINT fk_alert_vehicle FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE CASCADE
) ENGINE=InnoDB;
