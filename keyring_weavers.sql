-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Sep 11, 2025 at 06:49 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `keyring_weavers`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin`
--

CREATE TABLE `admin` (
  `user_name` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin`
--

INSERT INTO `admin` (`user_name`) VALUES
('admin05'),
('adminuser'),
('newadmin'),
('testuser');

-- --------------------------------------------------------

--
-- Table structure for table `cart`
--

CREATE TABLE `cart` (
  `cart_id` int(11) NOT NULL,
  `qty` int(11) NOT NULL,
  `city` varchar(100) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `amount` decimal(10,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `cart`
--

INSERT INTO `cart` (`cart_id`, `qty`, `city`, `address`, `amount`) VALUES
(1, 1, 'Dhaka', '14 North Road, Assroy 2, Kalabagan\r\nAssroy 2, Flat F1', 320.00),
(2, 19, 'Tangail', '14 North Road, Assroy 2, Kalabagan', 3800.00),
(3, 1, 'Dhaka', '14 North Road, Assroy 2, Kalabagan\r\nAssroy 2, Flat F1', 240.00),
(4, 1, 'Dhaka', '14 North Road, Assroy 2, Kalabagan\r\nAssroy 2, Flat F1', 120.00),
(5, 1, 'Dhaka', '14 North Road, Assroy 2, Kalabagan\r\nAssroy 2, Flat F1', 200.00),
(6, 1, 'Bogura', '14 North Road, Assroy 2, Kalabagan\r\nAssroy 2, Flat F1', 200.00),
(7, 1, 'Narayanganj', '14 North Road, Assroy 2, Kalabagan', 200.00);

-- --------------------------------------------------------

--
-- Table structure for table `cart_items`
--

CREATE TABLE `cart_items` (
  `id` int(11) NOT NULL,
  `c_user_name` varchar(50) NOT NULL,
  `product_id` int(11) NOT NULL,
  `qty` int(11) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `customer`
--

CREATE TABLE `customer` (
  `user_name` varchar(50) NOT NULL,
  `name` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `customer`
--

INSERT INTO `customer` (`user_name`, `name`, `phone`) VALUES
('easha', 'easha', '01236965'),
('fardin04', 'fardin04', '01764526243'),
('rahin155', 'rahin155', '01764526243'),
('sadik03', 'Sanzid Sadik', '01754598338'),
('Sheldon12', 'Sheldon12', '01754598338'),
('testuser', 'Test User', '0123456789');

-- --------------------------------------------------------

--
-- Table structure for table `custom_made`
--

CREATE TABLE `custom_made` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `phn` varchar(20) NOT NULL,
  `blood_grp` varchar(5) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `custom_made`
--

INSERT INTO `custom_made` (`id`, `name`, `phn`, `blood_grp`) VALUES
(1, 'Custom A', '01700000001', 'A+'),
(2, 'Custom B', '01700000002', 'B+'),
(3, 'Rahin Hossain', '01764526243', 'A+'),
(4, 'Rahin Hossain', '01764526243', 'A+'),
(5, 'Rahin Hossain', '01764526243', 'A+'),
(6, 'fardin', '01764526243', 'B-'),
(7, 'fardin', '01764526243', 'O+'),
(8, 'fardin', '01764526243', 'A+'),
(14, 'fardin', '01764526243', 'AB+');

-- --------------------------------------------------------

--
-- Table structure for table `keychain`
--

CREATE TABLE `keychain` (
  `id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `keychain`
--

INSERT INTO `keychain` (`id`) VALUES
(1),
(2),
(3),
(4),
(5),
(6),
(7),
(8),
(13),
(14);

-- --------------------------------------------------------

--
-- Table structure for table `keyholder`
--

CREATE TABLE `keyholder` (
  `id` int(11) NOT NULL,
  `type` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `keyholder`
--

INSERT INTO `keyholder` (`id`, `type`) VALUES
(1, 'Metal'),
(2, 'Plastic'),
(12, 'Plastic');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `cart_id` int(11) NOT NULL,
  `p_id` int(11) NOT NULL,
  `c_user_name` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`cart_id`, `p_id`, `c_user_name`) VALUES
(1, 50, 'fardin04'),
(2, 51, 'fardin04'),
(2, 52, 'fardin04'),
(3, 53, 'fardin04'),
(4, 54, 'fardin04'),
(5, 55, 'fardin04'),
(6, 56, 'fardin04'),
(7, 57, 'fardin04'),
(7, 58, 'fardin04');

-- --------------------------------------------------------

--
-- Table structure for table `payment`
--

CREATE TABLE `payment` (
  `id` int(11) NOT NULL,
  `type` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payment`
--

INSERT INTO `payment` (`id`, `type`) VALUES
(1, 'Cash on Delivery'),
(2, 'Online Payment'),
(3, 'cash'),
(4, 'cash'),
(5, 'mobile_banking'),
(6, 'cash'),
(7, 'cash'),
(8, 'mobile_banking'),
(9, 'cash'),
(10, 'cash'),
(11, 'cash'),
(12, 'mobile_banking'),
(13, 'cash'),
(14, 'cash'),
(15, 'mobile_banking'),
(16, 'cash'),
(17, 'cash'),
(18, 'mobile_banking'),
(19, 'cash'),
(20, 'mobile_banking'),
(21, 'cash'),
(22, 'cash'),
(23, 'mobile_banking'),
(24, 'cash'),
(25, 'mobile_banking'),
(26, 'mobile_banking'),
(27, 'mobile_banking'),
(28, 'cash'),
(29, 'mobile_banking'),
(30, 'cash'),
(31, 'mobile_banking'),
(32, 'cash'),
(33, 'cash'),
(34, 'mobile_banking'),
(35, 'cash'),
(36, 'mobile_banking'),
(37, 'mobile_banking'),
(38, 'cash'),
(39, 'mobile_banking'),
(40, 'cash'),
(41, 'mobile_banking'),
(42, 'mobile_banking'),
(43, 'cash'),
(44, 'mobile_banking'),
(45, 'cash'),
(46, 'mobile_banking'),
(47, 'cash'),
(48, 'mobile_banking'),
(49, 'cash'),
(50, 'cash'),
(51, 'mobile_banking'),
(52, 'cash'),
(53, 'cash'),
(54, 'cash'),
(55, 'cash'),
(56, 'mobile_banking'),
(57, 'mobile_banking'),
(58, 'cash');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `stock` int(11) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `image` varchar(255) DEFAULT 'default.jpg'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `name`, `stock`, `price`, `image`) VALUES
(1, 'Anime Keyring', 13, 120.00, 'anime.jpg'),
(2, 'Bike Keyring', 5, 200.00, 'bike.jpg'),
(12, 'Shinchan Keyholder', 5, 200.00, '1757098892_Shinchan Keyholder.jpg'),
(13, 'Harry Potter Keychain', 10, 300.00, 'Potter Spinning Keychain.jpg');

-- --------------------------------------------------------

--
-- Table structure for table `product_reviews`
--

CREATE TABLE `product_reviews` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `c_user_name` varchar(50) NOT NULL,
  `rating` tinyint(1) NOT NULL,
  `comments` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `product_reviews`
--

INSERT INTO `product_reviews` (`id`, `product_id`, `c_user_name`, `rating`, `comments`, `created_at`) VALUES
(1, 1, 'Sheldon12', 5, 'Onek shundor shei hoise bhai waooo!', '2025-09-08 17:00:31');

-- --------------------------------------------------------

--
-- Table structure for table `ready_made`
--

CREATE TABLE `ready_made` (
  `id` int(11) NOT NULL,
  `designs` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `ready_made`
--

INSERT INTO `ready_made` (`id`, `designs`) VALUES
(1, 'Anime Keyring'),
(2, 'Bike Keyring'),
(13, 'Spinning Design');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`username`, `email`, `password`) VALUES
('admin05', 'fardin.rahinhossain2.0@gmail.com', 'adminabc'),
('adminuser', 'admin@example.com', 'admin1234'),
('easha', 'easha12@gmail.com', '$2y$10$ss0P1N/q.X5/44fUmBt0FOmLlnqrKvg/S36Y/6jzp54K7sF.zWv5e'),
('fardin04', 'fardin.rahinhossain@gmail.com', '$2y$10$r6xBzMCYaYgtA2lSkD/I6.p//TBYXjbKVqppq7ziOd1p1zTUrV/XO'),
('newadmin', 'newadmin@test.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
('rahin155', 'fardin.mrahin.hossain@g.bracu.ac.bd', '$2y$10$o9lLCIwf540g3VnZCM0yoOd.mqp6xIt.uHRuEec4NLwpcEEUqkfTe'),
('sadik03', 'sanzid.rahman.sadik@g.bracu.ac.bd', '$2y$10$zTeUg3Z3SCBtUGM9gSTYPeySXutk49Z5sJ3jmTff8YLeA4dTjD9wm'),
('Sheldon12', 'dihan@gmail.com', '$2y$10$Kovf4LNWxRrEH1/S6Z9L1OXwDG3hvmipSZVD7xMLnrsCRfAry1kJi'),
('testuser', 'test@example.com', '$2y$10$u3iXKz2v0fG8aJtWf4H5nO1xV3eLk9QqTj0lP8rV6sB1yZ3uR5eQe');

-- --------------------------------------------------------

--
-- Table structure for table `wishlist`
--

CREATE TABLE `wishlist` (
  `id` int(11) NOT NULL,
  `c_user_name` varchar(50) NOT NULL,
  `product_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `wishlist`
--

INSERT INTO `wishlist` (`id`, `c_user_name`, `product_id`) VALUES
(3, 'fardin04', 1),
(4, 'rahin155', 1);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`user_name`);

--
-- Indexes for table `cart`
--
ALTER TABLE `cart`
  ADD PRIMARY KEY (`cart_id`);

--
-- Indexes for table `cart_items`
--
ALTER TABLE `cart_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `c_user_name` (`c_user_name`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `customer`
--
ALTER TABLE `customer`
  ADD PRIMARY KEY (`user_name`);

--
-- Indexes for table `custom_made`
--
ALTER TABLE `custom_made`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `keychain`
--
ALTER TABLE `keychain`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `keyholder`
--
ALTER TABLE `keyholder`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`cart_id`,`p_id`,`c_user_name`),
  ADD KEY `orders_ibfk_2` (`p_id`),
  ADD KEY `orders_ibfk_3` (`c_user_name`);

--
-- Indexes for table `payment`
--
ALTER TABLE `payment`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `product_reviews`
--
ALTER TABLE `product_reviews`
  ADD PRIMARY KEY (`id`),
  ADD KEY `pr_product_id` (`product_id`),
  ADD KEY `pr_user_name` (`c_user_name`);

--
-- Indexes for table `ready_made`
--
ALTER TABLE `ready_made`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `wishlist`
--
ALTER TABLE `wishlist`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_wishlist_item` (`c_user_name`,`product_id`),
  ADD KEY `wishlist_user_fk` (`c_user_name`),
  ADD KEY `wishlist_product_fk` (`product_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `cart`
--
ALTER TABLE `cart`
  MODIFY `cart_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT for table `cart_items`
--
ALTER TABLE `cart_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=33;

--
-- AUTO_INCREMENT for table `keychain`
--
ALTER TABLE `keychain`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=124;

--
-- AUTO_INCREMENT for table `payment`
--
ALTER TABLE `payment`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=59;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `product_reviews`
--
ALTER TABLE `product_reviews`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `wishlist`
--
ALTER TABLE `wishlist`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `admin`
--
ALTER TABLE `admin`
  ADD CONSTRAINT `admin_ibfk_1` FOREIGN KEY (`user_name`) REFERENCES `users` (`username`) ON DELETE CASCADE;

--
-- Constraints for table `cart_items`
--
ALTER TABLE `cart_items`
  ADD CONSTRAINT `cart_items_ibfk_1` FOREIGN KEY (`c_user_name`) REFERENCES `customer` (`user_name`) ON DELETE CASCADE,
  ADD CONSTRAINT `cart_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `customer`
--
ALTER TABLE `customer`
  ADD CONSTRAINT `customer_ibfk_1` FOREIGN KEY (`user_name`) REFERENCES `users` (`username`) ON DELETE CASCADE;

--
-- Constraints for table `custom_made`
--
ALTER TABLE `custom_made`
  ADD CONSTRAINT `custom_made_ibfk_1` FOREIGN KEY (`id`) REFERENCES `keychain` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `keyholder`
--
ALTER TABLE `keyholder`
  ADD CONSTRAINT `keyholder_ibfk_1` FOREIGN KEY (`id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`cart_id`) REFERENCES `cart` (`cart_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `orders_ibfk_2` FOREIGN KEY (`p_id`) REFERENCES `payment` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `orders_ibfk_3` FOREIGN KEY (`c_user_name`) REFERENCES `customer` (`user_name`) ON DELETE CASCADE;

--
-- Constraints for table `product_reviews`
--
ALTER TABLE `product_reviews`
  ADD CONSTRAINT `pr_customer_fk` FOREIGN KEY (`c_user_name`) REFERENCES `customer` (`user_name`) ON DELETE CASCADE,
  ADD CONSTRAINT `pr_product_fk` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `wishlist`
--
ALTER TABLE `wishlist`
  ADD CONSTRAINT `wishlist_product_fk` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `wishlist_user_fk` FOREIGN KEY (`c_user_name`) REFERENCES `customer` (`user_name`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
