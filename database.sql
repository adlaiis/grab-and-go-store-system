-- Grab&Go database setup
-- Import this file in phpMyAdmin (Import tab). It creates the `finalproject` database.
--
-- Demo accounts (password for all three: demo1234)
--   admin     -> Admin
--   employee  -> Employee
--   cashier   -> Cashier

CREATE DATABASE IF NOT EXISTS `finalproject` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `finalproject`;

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
-- same timezone as APP_TIMEZONE in config.php, so "today's" demo sales really are today
SET time_zone = "+08:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;


-- --------------------------------------------------------

--
-- Table structure for table `logs`
--

CREATE TABLE `logs` (
  `log_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(255) NOT NULL,
  `action_time` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `logs`
--


-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `product_id` int(11) NOT NULL,
  `product_code` varchar(20) DEFAULT NULL,
  `product_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `quantity_available` int(11) NOT NULL DEFAULT 0,
  `is_archived` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`product_id`, `product_code`, `product_name`, `description`, `price`, `quantity_available`) VALUES
(41, 'P-41', 'Kopiko Lucky Day', 'Coffee Drink', 30.00, 0),
(42, 'P-42', 'Nescafe', 'Coffee Sachet', 30.00, 1),
(43, 'P-43', 'Corned Tuna', 'Sardines', 80.00, 0),
(44, 'P-44', 'Nature Spring', 'Bottled Water', 60.00, 6),
(45, 'P-45', 'Green Cross Alcohol', 'Ethyl Alcohol', 50.00, 61),
(46, 'P-46', 'Bactidol', 'Mouthwash', 90.00, 57),
(47, 'P-47', 'Colgate', 'Toothpaste', 70.00, 1),
(51, 'P-51', 'Big 250', ' Juice\r\n', 30.00, 19),
(52, 'P-52', 'Piattos Cheese', 'Potato Crisps', 35.00, 24),
(53, 'P-53', 'Rebisco Crackers', 'Crackers', 12.00, 4),
(54, 'P-54', 'Downy Sunrise Fresh', 'Fabric Conditioner', 12.00, 36);

-- --------------------------------------------------------

--
-- Table structure for table `sales`
--

CREATE TABLE `sales` (
  `sales_id` int(11) NOT NULL,
  `transaction_id` int(11) NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `payment_method` varchar(50) NOT NULL,
  `sales_date` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `sales`
--


-- --------------------------------------------------------

--
-- Table structure for table `transactions`
--

CREATE TABLE `transactions` (
  `transaction_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity_sold` int(11) NOT NULL,
  `transaction_date` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `transactions`
--


-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `role` varchar(50) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(100) NOT NULL,
  `img_path` varchar(255) DEFAULT NULL,
  `status` varchar(45) DEFAULT NULL,
  `otp` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `full_name`, `role`, `username`, `password`, `email`, `img_path`, `status`, `otp`) VALUES
(1, 'Demo Admin', 'Admin', 'admin', '$2y$10$4gDHyMIv2cOAviuC/g5Rcel9/c9tAs6sTwE6BFl3pNlwMtD.1YKmK', 'admin@example.com', 'default-photo.png', 'Active', NULL),
(2, 'Demo Employee', 'Employee', 'employee', '$2y$10$4gDHyMIv2cOAviuC/g5Rcel9/c9tAs6sTwE6BFl3pNlwMtD.1YKmK', 'employee@example.com', 'default-photo.png', 'Active', NULL),
(3, 'Demo Cashier', 'Cashier', 'cashier', '$2y$10$4gDHyMIv2cOAviuC/g5Rcel9/c9tAs6sTwE6BFl3pNlwMtD.1YKmK', 'cashier@example.com', 'default-photo.png', 'Active', NULL);

-- sample sales, dated relative to the day this file is imported (last 7 days)
INSERT INTO `transactions` (`transaction_id`, `product_id`, `quantity_sold`, `transaction_date`) VALUES
(10001, 52, 2, CURDATE() - INTERVAL 6 DAY + INTERVAL 9 HOUR + INTERVAL 15 MINUTE),
(10002, 44, 3, CURDATE() - INTERVAL 6 DAY + INTERVAL 13 HOUR + INTERVAL 40 MINUTE),
(10003, 41, 4, CURDATE() - INTERVAL 6 DAY + INTERVAL 18 HOUR + INTERVAL 5 MINUTE),
(10004, 46, 1, CURDATE() - INTERVAL 5 DAY + INTERVAL 10 HOUR + INTERVAL 20 MINUTE),
(10005, 53, 6, CURDATE() - INTERVAL 5 DAY + INTERVAL 16 HOUR + INTERVAL 45 MINUTE),
(10006, 42, 5, CURDATE() - INTERVAL 4 DAY + INTERVAL 8 HOUR + INTERVAL 50 MINUTE),
(10007, 45, 2, CURDATE() - INTERVAL 4 DAY + INTERVAL 12 HOUR + INTERVAL 10 MINUTE),
(10008, 52, 3, CURDATE() - INTERVAL 4 DAY + INTERVAL 19 HOUR + INTERVAL 30 MINUTE),
(10009, 54, 4, CURDATE() - INTERVAL 4 DAY + INTERVAL 20 HOUR + INTERVAL 5 MINUTE),
(10010, 43, 2, CURDATE() - INTERVAL 3 DAY + INTERVAL 11 HOUR + INTERVAL 0 MINUTE),
(10011, 51, 6, CURDATE() - INTERVAL 3 DAY + INTERVAL 15 HOUR + INTERVAL 25 MINUTE),
(10012, 44, 4, CURDATE() - INTERVAL 2 DAY + INTERVAL 9 HOUR + INTERVAL 40 MINUTE),
(10013, 47, 1, CURDATE() - INTERVAL 2 DAY + INTERVAL 13 HOUR + INTERVAL 15 MINUTE),
(10014, 52, 5, CURDATE() - INTERVAL 2 DAY + INTERVAL 17 HOUR + INTERVAL 50 MINUTE),
(10015, 46, 2, CURDATE() - INTERVAL 2 DAY + INTERVAL 18 HOUR + INTERVAL 30 MINUTE),
(10016, 41, 3, CURDATE() - INTERVAL 1 DAY + INTERVAL 10 HOUR + INTERVAL 5 MINUTE),
(10017, 45, 3, CURDATE() - INTERVAL 1 DAY + INTERVAL 12 HOUR + INTERVAL 45 MINUTE),
(10018, 53, 10, CURDATE() - INTERVAL 1 DAY + INTERVAL 16 HOUR + INTERVAL 20 MINUTE),
(10019, 54, 6, CURDATE() - INTERVAL 1 DAY + INTERVAL 19 HOUR + INTERVAL 55 MINUTE),
(10020, 52, 2, NOW() - INTERVAL 25 MINUTE),
(10021, 44, 2, NOW() - INTERVAL 70 MINUTE),
(10022, 46, 1, NOW() - INTERVAL 150 MINUTE),
(10023, 42, 3, NOW() - INTERVAL 210 MINUTE);

INSERT INTO `sales` (`sales_id`, `transaction_id`, `total_amount`, `payment_method`, `sales_date`) VALUES
(1, 10001, 70.00, 'Cash', CURDATE() - INTERVAL 6 DAY + INTERVAL 9 HOUR + INTERVAL 15 MINUTE),
(2, 10002, 180.00, 'GCash', CURDATE() - INTERVAL 6 DAY + INTERVAL 13 HOUR + INTERVAL 40 MINUTE),
(3, 10003, 120.00, 'Cash', CURDATE() - INTERVAL 6 DAY + INTERVAL 18 HOUR + INTERVAL 5 MINUTE),
(4, 10004, 90.00, 'Card', CURDATE() - INTERVAL 5 DAY + INTERVAL 10 HOUR + INTERVAL 20 MINUTE),
(5, 10005, 72.00, 'Cash', CURDATE() - INTERVAL 5 DAY + INTERVAL 16 HOUR + INTERVAL 45 MINUTE),
(6, 10006, 150.00, 'Cash', CURDATE() - INTERVAL 4 DAY + INTERVAL 8 HOUR + INTERVAL 50 MINUTE),
(7, 10007, 100.00, 'GCash', CURDATE() - INTERVAL 4 DAY + INTERVAL 12 HOUR + INTERVAL 10 MINUTE),
(8, 10008, 105.00, 'Cash', CURDATE() - INTERVAL 4 DAY + INTERVAL 19 HOUR + INTERVAL 30 MINUTE),
(9, 10009, 48.00, 'Cash', CURDATE() - INTERVAL 4 DAY + INTERVAL 20 HOUR + INTERVAL 5 MINUTE),
(10, 10010, 160.00, 'Card', CURDATE() - INTERVAL 3 DAY + INTERVAL 11 HOUR + INTERVAL 0 MINUTE),
(11, 10011, 180.00, 'GCash', CURDATE() - INTERVAL 3 DAY + INTERVAL 15 HOUR + INTERVAL 25 MINUTE),
(12, 10012, 240.00, 'Cash', CURDATE() - INTERVAL 2 DAY + INTERVAL 9 HOUR + INTERVAL 40 MINUTE),
(13, 10013, 70.00, 'Cash', CURDATE() - INTERVAL 2 DAY + INTERVAL 13 HOUR + INTERVAL 15 MINUTE),
(14, 10014, 175.00, 'GCash', CURDATE() - INTERVAL 2 DAY + INTERVAL 17 HOUR + INTERVAL 50 MINUTE),
(15, 10015, 180.00, 'Card', CURDATE() - INTERVAL 2 DAY + INTERVAL 18 HOUR + INTERVAL 30 MINUTE),
(16, 10016, 90.00, 'Cash', CURDATE() - INTERVAL 1 DAY + INTERVAL 10 HOUR + INTERVAL 5 MINUTE),
(17, 10017, 150.00, 'Cash', CURDATE() - INTERVAL 1 DAY + INTERVAL 12 HOUR + INTERVAL 45 MINUTE),
(18, 10018, 120.00, 'GCash', CURDATE() - INTERVAL 1 DAY + INTERVAL 16 HOUR + INTERVAL 20 MINUTE),
(19, 10019, 72.00, 'Cash', CURDATE() - INTERVAL 1 DAY + INTERVAL 19 HOUR + INTERVAL 55 MINUTE),
(20, 10020, 70.00, 'Cash', NOW() - INTERVAL 25 MINUTE),
(21, 10021, 120.00, 'GCash', NOW() - INTERVAL 70 MINUTE),
(22, 10022, 90.00, 'Card', NOW() - INTERVAL 150 MINUTE),
(23, 10023, 90.00, 'Cash', NOW() - INTERVAL 210 MINUTE);

INSERT INTO `logs` (`log_id`, `user_id`, `action`, `action_time`) VALUES
(1, 1, 'Logged In', CURDATE() - INTERVAL 6 DAY + INTERVAL 8 HOUR + INTERVAL 55 MINUTE),
(2, 1, 'Added Product: Downy Sunrise Fresh', CURDATE() - INTERVAL 6 DAY + INTERVAL 9 HOUR + INTERVAL 2 MINUTE),
(3, 1, 'Created New User Account: Demo Cashier', CURDATE() - INTERVAL 6 DAY + INTERVAL 9 HOUR + INTERVAL 10 MINUTE),
(4, 1, 'Logged Out', CURDATE() - INTERVAL 6 DAY + INTERVAL 9 HOUR + INTERVAL 20 MINUTE),
(5, 2, 'Logged In', CURDATE() - INTERVAL 4 DAY + INTERVAL 8 HOUR + INTERVAL 40 MINUTE),
(6, 2, 'Edited Product: Nature Spring', CURDATE() - INTERVAL 4 DAY + INTERVAL 8 HOUR + INTERVAL 45 MINUTE),
(7, 2, 'Added Transaction #10006', CURDATE() - INTERVAL 4 DAY + INTERVAL 8 HOUR + INTERVAL 50 MINUTE),
(8, 2, 'Logged Out', CURDATE() - INTERVAL 4 DAY + INTERVAL 21 HOUR + INTERVAL 0 MINUTE),
(9, 3, 'Logged In', CURDATE() - INTERVAL 1 DAY + INTERVAL 9 HOUR + INTERVAL 58 MINUTE),
(10, 3, 'Added Transaction #10016', CURDATE() - INTERVAL 1 DAY + INTERVAL 10 HOUR + INTERVAL 5 MINUTE),
(11, 3, 'Logged Out', CURDATE() - INTERVAL 1 DAY + INTERVAL 20 HOUR + INTERVAL 10 MINUTE),
(12, 3, 'Logged In', NOW() - INTERVAL 240 MINUTE),
(13, 3, 'Added Transaction #10023', NOW() - INTERVAL 210 MINUTE);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `logs`
--
ALTER TABLE `logs`
  ADD PRIMARY KEY (`log_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`product_id`);

--
-- Indexes for table `sales`
--
ALTER TABLE `sales`
  ADD PRIMARY KEY (`sales_id`),
  ADD KEY `transaction_id` (`transaction_id`);

--
-- Indexes for table `transactions`
--
ALTER TABLE `transactions`
  ADD PRIMARY KEY (`transaction_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `logs`
--
ALTER TABLE `logs`
  MODIFY `log_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `product_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=55;

--
-- AUTO_INCREMENT for table `sales`
--
ALTER TABLE `sales`
  MODIFY `sales_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `transactions`
--
ALTER TABLE `transactions`
  MODIFY `transaction_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10024;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `logs`
--
ALTER TABLE `logs`
  ADD CONSTRAINT `logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

--
-- Constraints for table `sales`
--
ALTER TABLE `sales`
  ADD CONSTRAINT `sales_ibfk_1` FOREIGN KEY (`transaction_id`) REFERENCES `transactions` (`transaction_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
