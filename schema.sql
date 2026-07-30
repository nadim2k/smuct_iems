-- Database Creation
CREATE DATABASE IF NOT EXISTS `smuct iems`;
USE `smuct iems`;

-- Teacher Table
CREATE TABLE IF NOT EXISTS `teacher` (
  `teacher_id` int(20) NOT NULL AUTO_INCREMENT,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `department` varchar(20) NOT NULL,
  `designation` varchar(40) NOT NULL,
  `password` varchar(255) NOT NULL,
  PRIMARY KEY (`teacher_id`),
  UNIQUE KEY `unique_teacher_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Student Table
CREATE TABLE IF NOT EXISTS `student` (
  `student_id` int(10) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(15) NOT NULL,
  `department` varchar(20) NOT NULL,
  `semester` tinyint(2) NOT NULL,
  `teacher_id` int(20) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  PRIMARY KEY (`student_id`),
  UNIQUE KEY `unique_student_email` (`email`),
  KEY `teacher_id` (`teacher_id`),
  CONSTRAINT `student_teacher_fk` FOREIGN KEY (`teacher_id`) REFERENCES `teacher` (`teacher_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
