ALTER TABLE `users`
  ADD COLUMN `semester_id` int(11) DEFAULT NULL AFTER `department_id`,
  ADD KEY `semester_id` (`semester_id`),
  ADD CONSTRAINT `users_ibfk_2` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`) ON DELETE SET NULL;
