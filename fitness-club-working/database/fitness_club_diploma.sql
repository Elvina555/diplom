-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Хост: MySQL-8.4:3306
-- Время создания: Май 11 2026 г., 21:18
-- Версия сервера: 8.4.6
-- Версия PHP: 8.4.13

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- База данных: `fitness_club_diploma`
--

-- --------------------------------------------------------

--
-- Структура таблицы `attendance`
--

CREATE TABLE `attendance` (
  `id` int UNSIGNED NOT NULL,
  `booking_id` int UNSIGNED NOT NULL,
  `client_id` int UNSIGNED NOT NULL,
  `workout_id` int UNSIGNED NOT NULL,
  `visited` tinyint(1) NOT NULL DEFAULT '1',
  `marked_by` int UNSIGNED DEFAULT NULL,
  `marked_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `bookings`
--

CREATE TABLE `bookings` (
  `id` int UNSIGNED NOT NULL,
  `user_id` int UNSIGNED NOT NULL,
  `workout_id` int UNSIGNED NOT NULL,
  `status` enum('pending','confirmed','cancelled','visited') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `bookings`
--

INSERT INTO `bookings` (`id`, `user_id`, `workout_id`, `status`, `created_at`, `updated_at`) VALUES
(1, 4, 1, 'confirmed', '2026-04-26 18:51:25', NULL),
(2, 4, 2, 'pending', '2026-04-26 18:51:25', NULL),
(3, 5, 1, 'confirmed', '2026-04-26 18:51:25', NULL);

-- --------------------------------------------------------

--
-- Структура таблицы `client_notes`
--

CREATE TABLE `client_notes` (
  `id` int UNSIGNED NOT NULL,
  `client_id` int UNSIGNED NOT NULL,
  `title` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL,
  `note` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `client_notes`
--

INSERT INTO `client_notes` (`id`, `client_id`, `title`, `note`, `created_at`, `updated_at`) VALUES
(1, 4, 'Цель на месяц', 'Посетить 12 тренировок и добавить 2 персональных занятия.', '2026-04-26 18:51:25', NULL),
(2, 4, 'Самочувствие', 'После Functional Drive нужно больше времени на восстановление.', '2026-04-26 18:51:25', NULL);

-- --------------------------------------------------------

--
-- Структура таблицы `halls`
--

CREATE TABLE `halls` (
  `id` int UNSIGNED NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `capacity` int UNSIGNED NOT NULL DEFAULT '10',
  `description` text COLLATE utf8mb4_unicode_ci
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `halls`
--

INSERT INTO `halls` (`id`, `name`, `capacity`, `description`) VALUES
(1, 'Красный зал', 18, 'Большой зал для групповых тренировок'),
(2, 'Черный зал', 8, 'Зал функционального тренинга'),
(3, 'Персональная студия', 1, 'Зал для индивидуальных занятий');

-- --------------------------------------------------------

--
-- Структура таблицы `notifications`
--

CREATE TABLE `notifications` (
  `id` int UNSIGNED NOT NULL,
  `user_id` int UNSIGNED NOT NULL,
  `title` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `message` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` enum('booking','schedule','payment','system') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'system',
  `is_read` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `title`, `message`, `type`, `is_read`, `created_at`) VALUES
(1, 4, 'Запись подтверждена', 'Вы записаны на тренировку Total Body.', 'booking', 0, '2026-04-26 18:51:25'),
(2, 4, 'Новая акция', 'Персональный блок 8 доступен со скидкой для активных клиентов.', 'system', 0, '2026-04-26 18:51:25');

-- --------------------------------------------------------

--
-- Структура таблицы `payments`
--

CREATE TABLE `payments` (
  `id` int UNSIGNED NOT NULL,
  `user_id` int UNSIGNED NOT NULL,
  `subscription_id` int UNSIGNED DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `payment_type` enum('subscription','personal_training') COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('paid','refunded') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'paid',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `payments`
--

INSERT INTO `payments` (`id`, `user_id`, `subscription_id`, `amount`, `payment_type`, `status`, `created_at`) VALUES
(1, 4, 1, 4900.00, 'subscription', 'paid', '2026-04-26 18:51:25'),
(2, 4, 2, 7200.00, 'personal_training', 'paid', '2026-04-26 18:51:25');

-- --------------------------------------------------------

--
-- Структура таблицы `reviews`
--

CREATE TABLE `reviews` (
  `id` int UNSIGNED NOT NULL,
  `client_id` int UNSIGNED NOT NULL,
  `trainer_id` int UNSIGNED NOT NULL,
  `rating` tinyint UNSIGNED NOT NULL,
  `comment` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `reviews`
--

INSERT INTO `reviews` (`id`, `client_id`, `trainer_id`, `rating`, `comment`, `created_at`) VALUES
(1, 4, 2, 5, 'Очень понятные объяснения и сильная мотивация.', '2026-04-26 18:51:25'),
(2, 5, 2, 4, 'Тренировка интенсивная, понравился подход.', '2026-04-26 18:51:25'),
(3, 4, 3, 5, 'Отличная растяжка, стало легче после занятия.', '2026-04-26 18:51:25');

-- --------------------------------------------------------

--
-- Структура таблицы `subscriptions`
--

CREATE TABLE `subscriptions` (
  `id` int UNSIGNED NOT NULL,
  `user_id` int UNSIGNED NOT NULL,
  `plan_id` int UNSIGNED NOT NULL,
  `amount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `starts_at` date NOT NULL,
  `expires_at` date NOT NULL,
  `visits_total` int UNSIGNED NOT NULL DEFAULT '0',
  `visits_left` int UNSIGNED NOT NULL DEFAULT '0',
  `personal_total` int UNSIGNED NOT NULL DEFAULT '0',
  `personal_left` int UNSIGNED NOT NULL DEFAULT '0',
  `status` enum('active','expired') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `subscriptions`
--

INSERT INTO `subscriptions` (`id`, `user_id`, `plan_id`, `amount`, `starts_at`, `expires_at`, `visits_total`, `visits_left`, `personal_total`, `personal_left`, `status`, `created_at`) VALUES
(1, 4, 2, 4900.00, '2026-04-26', '2026-05-26', 16, 14, 0, 0, 'active', '2026-04-26 18:51:25'),
(2, 4, 4, 7200.00, '2026-04-26', '2026-06-10', 0, 0, 4, 4, 'active', '2026-04-26 18:51:25');

-- --------------------------------------------------------

--
-- Структура таблицы `subscription_plans`
--

CREATE TABLE `subscription_plans` (
  `id` int UNSIGNED NOT NULL,
  `name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `plan_type` enum('subscription','personal_training') COLLATE utf8mb4_unicode_ci NOT NULL,
  `price` decimal(10,2) NOT NULL DEFAULT '0.00',
  `duration_days` int UNSIGNED NOT NULL DEFAULT '30',
  `visits_count` int UNSIGNED NOT NULL DEFAULT '0',
  `personal_sessions_count` int UNSIGNED NOT NULL DEFAULT '0',
  `description` text COLLATE utf8mb4_unicode_ci,
  `is_active` tinyint(1) NOT NULL DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `subscription_plans`
--

INSERT INTO `subscription_plans` (`id`, `name`, `plan_type`, `price`, `duration_days`, `visits_count`, `personal_sessions_count`, `description`, `is_active`) VALUES
(1, 'Карта Start 8', 'subscription', 2900.00, 30, 8, 0, '8 посещений групповых тренировок на 30 дней', 1),
(2, 'Карта Drive 16', 'subscription', 4900.00, 30, 16, 0, '16 посещений клуба и групповых программ', 1),
(3, 'Карта Unlimited', 'subscription', 7900.00, 30, 30, 0, 'До 30 посещений в течение месяца', 1),
(4, 'Персональный блок 4', 'personal_training', 7200.00, 45, 0, 4, '4 персональные тренировки', 1),
(5, 'Персональный блок 8', 'personal_training', 13600.00, 60, 0, 8, '8 персональных тренировок', 1);

-- --------------------------------------------------------

--
-- Структура таблицы `trainer_client_comments`
--

CREATE TABLE `trainer_client_comments` (
  `id` int UNSIGNED NOT NULL,
  `trainer_id` int UNSIGNED NOT NULL,
  `client_id` int UNSIGNED NOT NULL,
  `workout_id` int UNSIGNED DEFAULT NULL,
  `comment` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `recommendation` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `trainer_client_comments`
--

INSERT INTO `trainer_client_comments` (`id`, `trainer_id`, `client_id`, `workout_id`, `comment`, `recommendation`, `created_at`) VALUES
(1, 2, 4, 1, 'Клиент стабильно посещает тренировки, техника приседаний улучшилась.', 'Добавить разминку голеностопа перед силовой частью.', '2026-04-26 18:51:25');

-- --------------------------------------------------------

--
-- Структура таблицы `users`
--

CREATE TABLE `users` (
  `id` int UNSIGNED NOT NULL,
  `full_name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `role` enum('client','trainer','admin') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'client',
  `status` enum('active','blocked') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `users`
--

INSERT INTO `users` (`id`, `full_name`, `email`, `password_hash`, `phone`, `role`, `status`, `created_at`) VALUES
(1, 'Администратор Drive Fit', 'admin@fitclub.local', '$2y$12$pcgGGc5tDw7Z/YHuV0SAYuJI40HEL.LPXPHKSuIdP4ddP0Yjgt4La', '+7 900 000-00-01', 'admin', 'active', '2026-04-26 18:51:24'),
(2, 'Мария Волкова', 'trainer@fitclub.local', '$2y$12$pcgGGc5tDw7Z/YHuV0SAYuJI40HEL.LPXPHKSuIdP4ddP0Yjgt4La', '+7 900 000-00-02', 'trainer', 'active', '2026-04-26 18:51:24'),
(3, 'Илья Орлов', 'trainer2@fitclub.local', '$2y$12$pcgGGc5tDw7Z/YHuV0SAYuJI40HEL.LPXPHKSuIdP4ddP0Yjgt4La', '+7 900 000-00-03', 'trainer', 'active', '2026-04-26 18:51:24'),
(4, 'Эльвина Горелова', 'client@fitclub.local', '$2y$12$pcgGGc5tDw7Z/YHuV0SAYuJI40HEL.LPXPHKSuIdP4ddP0Yjgt4La', '+7 900 000-00-04', 'client', 'active', '2026-04-26 18:51:24'),
(5, 'Анна Смирнова', 'anna@fitclub.local', '$2y$12$pcgGGc5tDw7Z/YHuV0SAYuJI40HEL.LPXPHKSuIdP4ddP0Yjgt4La', '+7 900 000-00-05', 'client', 'active', '2026-04-26 18:51:24');

-- --------------------------------------------------------

--
-- Структура таблицы `user_logs`
--

CREATE TABLE `user_logs` (
  `id` int UNSIGNED NOT NULL,
  `user_id` int UNSIGNED DEFAULT NULL,
  `action` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `user_logs`
--

INSERT INTO `user_logs` (`id`, `user_id`, `action`, `ip_address`, `created_at`) VALUES
(1, 1, 'Создана демонстрационная база данных', '127.0.0.1', '2026-04-26 18:51:25');

-- --------------------------------------------------------

--
-- Структура таблицы `workouts`
--

CREATE TABLE `workouts` (
  `id` int UNSIGNED NOT NULL,
  `title` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `workout_type` enum('group','personal') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'group',
  `trainer_id` int UNSIGNED NOT NULL,
  `hall_id` int UNSIGNED NOT NULL,
  `start_at` datetime NOT NULL,
  `end_at` datetime NOT NULL,
  `capacity` int UNSIGNED NOT NULL DEFAULT '1',
  `price` decimal(10,2) NOT NULL DEFAULT '0.00',
  `status` enum('scheduled','cancelled','completed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'scheduled',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `workouts`
--

INSERT INTO `workouts` (`id`, `title`, `description`, `workout_type`, `trainer_id`, `hall_id`, `start_at`, `end_at`, `capacity`, `price`, `status`, `created_at`) VALUES
(1, 'Total Body', 'Силовая групповая тренировка на все тело', 'group', 2, 1, '2026-04-27 10:00:00', '2026-04-27 11:00:00', 18, 0.00, 'scheduled', '2026-04-26 18:51:25'),
(2, 'Stretch & Mobility', 'Растяжка и восстановление подвижности', 'group', 3, 1, '2026-04-27 18:00:00', '2026-04-27 19:00:00', 18, 0.00, 'scheduled', '2026-04-26 18:51:25'),
(3, 'Functional Drive', 'Интенсивный функциональный тренинг', 'group', 2, 2, '2026-04-28 19:00:00', '2026-04-28 20:00:00', 8, 0.00, 'scheduled', '2026-04-26 18:51:25'),
(4, 'Персональная тренировка', 'Индивидуальная работа с тренером', 'personal', 3, 3, '2026-04-29 12:00:00', '2026-04-29 13:00:00', 1, 1800.00, 'scheduled', '2026-04-26 18:51:25');

--
-- Индексы сохранённых таблиц
--

--
-- Индексы таблицы `attendance`
--
ALTER TABLE `attendance`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `booking_id` (`booking_id`),
  ADD KEY `fk_attendance_marker` (`marked_by`),
  ADD KEY `idx_attendance_workout` (`workout_id`),
  ADD KEY `idx_attendance_client` (`client_id`),
  ADD KEY `idx_attendance_marked_at` (`marked_at`);

--
-- Индексы таблицы `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_booking_user_workout` (`user_id`,`workout_id`),
  ADD KEY `idx_bookings_status` (`status`),
  ADD KEY `idx_bookings_workout` (`workout_id`);

--
-- Индексы таблицы `client_notes`
--
ALTER TABLE `client_notes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_notes_client` (`client_id`);

--
-- Индексы таблицы `halls`
--
ALTER TABLE `halls`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_notifications_user_read` (`user_id`,`is_read`),
  ADD KEY `idx_notifications_created` (`created_at`);

--
-- Индексы таблицы `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_payments_subscription` (`subscription_id`),
  ADD KEY `idx_payments_created` (`created_at`),
  ADD KEY `idx_payments_type` (`payment_type`),
  ADD KEY `idx_payments_user` (`user_id`);

--
-- Индексы таблицы `reviews`
--
ALTER TABLE `reviews`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_reviews_trainer` (`trainer_id`,`rating`),
  ADD KEY `idx_reviews_client` (`client_id`);

--
-- Индексы таблицы `subscriptions`
--
ALTER TABLE `subscriptions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_subscriptions_plan` (`plan_id`),
  ADD KEY `idx_subscriptions_user_status` (`user_id`,`status`),
  ADD KEY `idx_subscriptions_expires` (`expires_at`);

--
-- Индексы таблицы `subscription_plans`
--
ALTER TABLE `subscription_plans`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_plans_active` (`is_active`,`plan_type`);

--
-- Индексы таблицы `trainer_client_comments`
--
ALTER TABLE `trainer_client_comments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_tcc_client` (`client_id`),
  ADD KEY `idx_tcc_pair` (`trainer_id`,`client_id`),
  ADD KEY `idx_tcc_workout` (`workout_id`);

--
-- Индексы таблицы `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_users_role` (`role`),
  ADD KEY `idx_users_status` (`status`);

--
-- Индексы таблицы `user_logs`
--
ALTER TABLE `user_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_logs_created` (`created_at`),
  ADD KEY `idx_logs_user` (`user_id`);

--
-- Индексы таблицы `workouts`
--
ALTER TABLE `workouts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_workouts_start` (`start_at`),
  ADD KEY `idx_workouts_status` (`status`),
  ADD KEY `idx_workouts_type` (`workout_type`),
  ADD KEY `idx_workouts_trainer` (`trainer_id`),
  ADD KEY `idx_workouts_hall` (`hall_id`);

--
-- AUTO_INCREMENT для сохранённых таблиц
--

--
-- AUTO_INCREMENT для таблицы `attendance`
--
ALTER TABLE `attendance`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `bookings`
--
ALTER TABLE `bookings`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT для таблицы `client_notes`
--
ALTER TABLE `client_notes`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT для таблицы `halls`
--
ALTER TABLE `halls`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT для таблицы `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT для таблицы `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT для таблицы `reviews`
--
ALTER TABLE `reviews`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT для таблицы `subscriptions`
--
ALTER TABLE `subscriptions`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT для таблицы `subscription_plans`
--
ALTER TABLE `subscription_plans`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT для таблицы `trainer_client_comments`
--
ALTER TABLE `trainer_client_comments`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT для таблицы `users`
--
ALTER TABLE `users`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT для таблицы `user_logs`
--
ALTER TABLE `user_logs`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT для таблицы `workouts`
--
ALTER TABLE `workouts`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Ограничения внешнего ключа сохраненных таблиц
--

--
-- Ограничения внешнего ключа таблицы `attendance`
--
ALTER TABLE `attendance`
  ADD CONSTRAINT `fk_attendance_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_attendance_client` FOREIGN KEY (`client_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_attendance_marker` FOREIGN KEY (`marked_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_attendance_workout` FOREIGN KEY (`workout_id`) REFERENCES `workouts` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ограничения внешнего ключа таблицы `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `fk_bookings_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_bookings_workout` FOREIGN KEY (`workout_id`) REFERENCES `workouts` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ограничения внешнего ключа таблицы `client_notes`
--
ALTER TABLE `client_notes`
  ADD CONSTRAINT `fk_notes_client` FOREIGN KEY (`client_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ограничения внешнего ключа таблицы `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `fk_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ограничения внешнего ключа таблицы `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `fk_payments_subscription` FOREIGN KEY (`subscription_id`) REFERENCES `subscriptions` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_payments_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ограничения внешнего ключа таблицы `reviews`
--
ALTER TABLE `reviews`
  ADD CONSTRAINT `fk_reviews_client` FOREIGN KEY (`client_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_reviews_trainer` FOREIGN KEY (`trainer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ограничения внешнего ключа таблицы `subscriptions`
--
ALTER TABLE `subscriptions`
  ADD CONSTRAINT `fk_subscriptions_plan` FOREIGN KEY (`plan_id`) REFERENCES `subscription_plans` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_subscriptions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ограничения внешнего ключа таблицы `trainer_client_comments`
--
ALTER TABLE `trainer_client_comments`
  ADD CONSTRAINT `fk_tcc_client` FOREIGN KEY (`client_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_tcc_trainer` FOREIGN KEY (`trainer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_tcc_workout` FOREIGN KEY (`workout_id`) REFERENCES `workouts` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Ограничения внешнего ключа таблицы `user_logs`
--
ALTER TABLE `user_logs`
  ADD CONSTRAINT `fk_logs_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Ограничения внешнего ключа таблицы `workouts`
--
ALTER TABLE `workouts`
  ADD CONSTRAINT `fk_workouts_hall` FOREIGN KEY (`hall_id`) REFERENCES `halls` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_workouts_trainer` FOREIGN KEY (`trainer_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
