CREATE DATABASE IF NOT EXISTS fitness_club_diploma
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE fitness_club_diploma;
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS user_logs;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS attendance;
DROP TABLE IF EXISTS trainer_client_comments;
DROP TABLE IF EXISTS client_notes;
DROP TABLE IF EXISTS reviews;
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS bookings;
DROP TABLE IF EXISTS subscriptions;
DROP TABLE IF EXISTS subscription_plans;
DROP TABLE IF EXISTS workouts;
DROP TABLE IF EXISTS halls;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(120) NOT NULL,
  email VARCHAR(160) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  phone VARCHAR(40) NULL,
  role ENUM('client','trainer','admin') NOT NULL DEFAULT 'client',
  status ENUM('active','blocked') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_users_role (role),
  INDEX idx_users_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE halls (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  capacity INT UNSIGNED NOT NULL DEFAULT 10,
  description TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE workouts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(160) NOT NULL,
  description TEXT NULL,
  workout_type ENUM('group','personal') NOT NULL DEFAULT 'group',
  trainer_id INT UNSIGNED NOT NULL,
  hall_id INT UNSIGNED NOT NULL,
  start_at DATETIME NOT NULL,
  end_at DATETIME NOT NULL,
  capacity INT UNSIGNED NOT NULL DEFAULT 1,
  price DECIMAL(10,2) NOT NULL DEFAULT 0,
  status ENUM('scheduled','cancelled','completed') NOT NULL DEFAULT 'scheduled',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_workouts_trainer FOREIGN KEY (trainer_id) REFERENCES users(id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_workouts_hall FOREIGN KEY (hall_id) REFERENCES halls(id) ON DELETE RESTRICT ON UPDATE CASCADE,
  INDEX idx_workouts_start (start_at),
  INDEX idx_workouts_status (status),
  INDEX idx_workouts_type (workout_type),
  INDEX idx_workouts_trainer (trainer_id),
  INDEX idx_workouts_hall (hall_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE subscription_plans (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  plan_type ENUM('subscription','personal_training') NOT NULL,
  price DECIMAL(10,2) NOT NULL DEFAULT 0,
  duration_days INT UNSIGNED NOT NULL DEFAULT 30,
  visits_count INT UNSIGNED NOT NULL DEFAULT 0,
  personal_sessions_count INT UNSIGNED NOT NULL DEFAULT 0,
  description TEXT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  INDEX idx_plans_active (is_active, plan_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE subscriptions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  plan_id INT UNSIGNED NOT NULL,
  amount DECIMAL(10,2) NOT NULL DEFAULT 0,
  starts_at DATE NOT NULL,
  expires_at DATE NOT NULL,
  visits_total INT UNSIGNED NOT NULL DEFAULT 0,
  visits_left INT UNSIGNED NOT NULL DEFAULT 0,
  personal_total INT UNSIGNED NOT NULL DEFAULT 0,
  personal_left INT UNSIGNED NOT NULL DEFAULT 0,
  status ENUM('active','expired') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_subscriptions_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_subscriptions_plan FOREIGN KEY (plan_id) REFERENCES subscription_plans(id) ON DELETE RESTRICT ON UPDATE CASCADE,
  INDEX idx_subscriptions_user_status (user_id, status),
  INDEX idx_subscriptions_expires (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE bookings (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  workout_id INT UNSIGNED NOT NULL,
  status ENUM('pending','confirmed','cancelled','visited') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_bookings_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_bookings_workout FOREIGN KEY (workout_id) REFERENCES workouts(id) ON DELETE CASCADE ON UPDATE CASCADE,
  UNIQUE KEY uq_booking_user_workout (user_id, workout_id),
  INDEX idx_bookings_status (status),
  INDEX idx_bookings_workout (workout_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE notifications (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  title VARCHAR(180) NOT NULL,
  message TEXT NOT NULL,
  type ENUM('booking','schedule','payment','system') NOT NULL DEFAULT 'system',
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,
  INDEX idx_notifications_user_read (user_id, is_read),
  INDEX idx_notifications_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE reviews (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  client_id INT UNSIGNED NOT NULL,
  trainer_id INT UNSIGNED NOT NULL,
  rating TINYINT UNSIGNED NOT NULL,
  comment TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_reviews_client FOREIGN KEY (client_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_reviews_trainer FOREIGN KEY (trainer_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,
  INDEX idx_reviews_trainer (trainer_id, rating),
  INDEX idx_reviews_client (client_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE client_notes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  client_id INT UNSIGNED NOT NULL,
  title VARCHAR(160) NOT NULL,
  note TEXT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_notes_client FOREIGN KEY (client_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,
  INDEX idx_notes_client (client_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE trainer_client_comments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  trainer_id INT UNSIGNED NOT NULL,
  client_id INT UNSIGNED NOT NULL,
  workout_id INT UNSIGNED NULL,
  comment TEXT NOT NULL,
  recommendation TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_tcc_trainer FOREIGN KEY (trainer_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_tcc_client FOREIGN KEY (client_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_tcc_workout FOREIGN KEY (workout_id) REFERENCES workouts(id) ON DELETE SET NULL ON UPDATE CASCADE,
  INDEX idx_tcc_pair (trainer_id, client_id),
  INDEX idx_tcc_workout (workout_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE attendance (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  booking_id INT UNSIGNED NOT NULL UNIQUE,
  client_id INT UNSIGNED NOT NULL,
  workout_id INT UNSIGNED NOT NULL,
  visited TINYINT(1) NOT NULL DEFAULT 1,
  marked_by INT UNSIGNED NULL,
  marked_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_attendance_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_attendance_client FOREIGN KEY (client_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_attendance_workout FOREIGN KEY (workout_id) REFERENCES workouts(id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_attendance_marker FOREIGN KEY (marked_by) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE,
  INDEX idx_attendance_workout (workout_id),
  INDEX idx_attendance_client (client_id),
  INDEX idx_attendance_marked_at (marked_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE payments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  subscription_id INT UNSIGNED NULL,
  amount DECIMAL(10,2) NOT NULL DEFAULT 0,
  payment_type ENUM('subscription','personal_training') NOT NULL,
  status ENUM('paid','refunded') NOT NULL DEFAULT 'paid',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_payments_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_payments_subscription FOREIGN KEY (subscription_id) REFERENCES subscriptions(id) ON DELETE SET NULL ON UPDATE CASCADE,
  INDEX idx_payments_created (created_at),
  INDEX idx_payments_type (payment_type),
  INDEX idx_payments_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE user_logs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL,
  action VARCHAR(255) NOT NULL,
  ip_address VARCHAR(45) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_logs_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE,
  INDEX idx_logs_created (created_at),
  INDEX idx_logs_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO users (full_name, email, password_hash, phone, role, status) VALUES
('Администратор Drive Fit', 'admin@fitclub.local', '$2y$12$pcgGGc5tDw7Z/YHuV0SAYuJI40HEL.LPXPHKSuIdP4ddP0Yjgt4La', '+7 900 000-00-01', 'admin', 'active'),
('Мария Волкова', 'trainer@fitclub.local', '$2y$12$pcgGGc5tDw7Z/YHuV0SAYuJI40HEL.LPXPHKSuIdP4ddP0Yjgt4La', '+7 900 000-00-02', 'trainer', 'active'),
('Илья Орлов', 'trainer2@fitclub.local', '$2y$12$pcgGGc5tDw7Z/YHuV0SAYuJI40HEL.LPXPHKSuIdP4ddP0Yjgt4La', '+7 900 000-00-03', 'trainer', 'active'),
('Эльвина Горелова', 'client@fitclub.local', '$2y$12$pcgGGc5tDw7Z/YHuV0SAYuJI40HEL.LPXPHKSuIdP4ddP0Yjgt4La', '+7 900 000-00-04', 'client', 'active'),
('Анна Смирнова', 'anna@fitclub.local', '$2y$12$pcgGGc5tDw7Z/YHuV0SAYuJI40HEL.LPXPHKSuIdP4ddP0Yjgt4La', '+7 900 000-00-05', 'client', 'active');

INSERT INTO halls (name, capacity, description) VALUES
('Красный зал', 18, 'Большой зал для групповых тренировок'),
('Черный зал', 8, 'Зал функционального тренинга'),
('Персональная студия', 1, 'Зал для индивидуальных занятий');

INSERT INTO subscription_plans (name, plan_type, price, duration_days, visits_count, personal_sessions_count, description, is_active) VALUES
('Карта Start 8', 'subscription', 2900.00, 30, 8, 0, '8 посещений групповых тренировок на 30 дней', 1),
('Карта Drive 16', 'subscription', 4900.00, 30, 16, 0, '16 посещений клуба и групповых программ', 1),
('Карта Unlimited', 'subscription', 7900.00, 30, 30, 0, 'До 30 посещений в течение месяца', 1),
('Персональный блок 4', 'personal_training', 7200.00, 45, 0, 4, '4 персональные тренировки', 1),
('Персональный блок 8', 'personal_training', 13600.00, 60, 0, 8, '8 персональных тренировок', 1);

INSERT INTO workouts (title, description, workout_type, trainer_id, hall_id, start_at, end_at, capacity, price, status) VALUES
('Total Body', 'Силовая групповая тренировка на все тело', 'group', 2, 1, DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 1 DAY), INTERVAL 10 HOUR), DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 1 DAY), INTERVAL 11 HOUR), 18, 0, 'scheduled'),
('Stretch & Mobility', 'Растяжка и восстановление подвижности', 'group', 3, 1, DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 1 DAY), INTERVAL 18 HOUR), DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 1 DAY), INTERVAL 19 HOUR), 18, 0, 'scheduled'),
('Functional Drive', 'Интенсивный функциональный тренинг', 'group', 2, 2, DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 2 DAY), INTERVAL 19 HOUR), DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 2 DAY), INTERVAL 20 HOUR), 8, 0, 'scheduled'),
('Персональная тренировка', 'Индивидуальная работа с тренером', 'personal', 3, 3, DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 3 DAY), INTERVAL 12 HOUR), DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 3 DAY), INTERVAL 13 HOUR), 1, 1800.00, 'scheduled');

INSERT INTO subscriptions (user_id, plan_id, amount, starts_at, expires_at, visits_total, visits_left, personal_total, personal_left, status) VALUES
(4, 2, 4900.00, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 30 DAY), 16, 14, 0, 0, 'active'),
(4, 4, 7200.00, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 45 DAY), 0, 0, 4, 4, 'active');

INSERT INTO payments (user_id, subscription_id, amount, payment_type, status) VALUES
(4, 1, 4900.00, 'subscription', 'paid'),
(4, 2, 7200.00, 'personal_training', 'paid');

INSERT INTO bookings (user_id, workout_id, status) VALUES
(4, 1, 'confirmed'),
(4, 2, 'pending'),
(5, 1, 'confirmed');

INSERT INTO notifications (user_id, title, message, type, is_read) VALUES
(4, 'Запись подтверждена', 'Вы записаны на тренировку Total Body.', 'booking', 0),
(4, 'Новая акция', 'Персональный блок 8 доступен со скидкой для активных клиентов.', 'system', 0);

INSERT INTO reviews (client_id, trainer_id, rating, comment) VALUES
(4, 2, 5, 'Очень понятные объяснения и сильная мотивация.'),
(5, 2, 4, 'Тренировка интенсивная, понравился подход.'),
(4, 3, 5, 'Отличная растяжка, стало легче после занятия.');

INSERT INTO client_notes (client_id, title, note) VALUES
(4, 'Цель на месяц', 'Посетить 12 тренировок и добавить 2 персональных занятия.'),
(4, 'Самочувствие', 'После Functional Drive нужно больше времени на восстановление.');

INSERT INTO trainer_client_comments (trainer_id, client_id, workout_id, comment, recommendation) VALUES
(2, 4, 1, 'Клиент стабильно посещает тренировки, техника приседаний улучшилась.', 'Добавить разминку голеностопа перед силовой частью.');

INSERT INTO user_logs (user_id, action, ip_address) VALUES
(1, 'Создана демонстрационная база данных', '127.0.0.1');
