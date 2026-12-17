CREATE DATABASE IF NOT EXISTS `crud-based-website`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `crud-based-website`;

CREATE TABLE IF NOT EXISTS `students` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `student_id` VARCHAR(20) NOT NULL,
  `full_name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `dob` DATE NOT NULL,
  `gender` VARCHAR(15) NOT NULL,
  `department` VARCHAR(50) NOT NULL,
  `semester` VARCHAR(20) NOT NULL,
  `gpa` DECIMAL(3,2) NOT NULL,
  `status` VARCHAR(20) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_students_student_id` (`student_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
