-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jan 29, 2026 at 04:44 PM
-- Server version: 10.4.28-MariaDB
-- PHP Version: 8.0.28

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `inventarisbarang`
--

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id_categories` int(11) NOT NULL,
  `category_name` varchar(100) NOT NULL,
  `description` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id_categories`, `category_name`, `description`) VALUES
(1, 'Elektronik', 'Peralatan elektronik'),
(2, 'Makanan', 'Produk makanan dan minuman'),
(3, 'ATK', 'Alat Tulis Kantoran'),
(4, 'Rumah tangga', 'Peralatan rumah tangga');

-- --------------------------------------------------------

--
-- Table structure for table `items`
--

CREATE TABLE `items` (
  `id_item` int(11) NOT NULL,
  `item_name` varchar(100) NOT NULL,
  `id_categories` int(11) NOT NULL,
  `stock` int(11) NOT NULL,
  `unit` varchar(20) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `items`
--

INSERT INTO `items` (`id_item`, `item_name`, `id_categories`, `stock`, `unit`, `created_at`) VALUES
(1, 'Laptop Asus', 1, 12, 'unit', '2025-12-26 16:50:15'),
(2, 'Mouse Wireless', 1, 116, 'unit', '2025-12-26 16:50:36'),
(3, 'Buku Tulis', 3, 21, 'buah', '2025-12-26 16:50:36'),
(12, 'Pulpen standart', 3, 2, 'buah', '2026-01-29 21:30:18'),
(13, 'asbak bali', 4, 4, 'buah', '2026-01-29 21:30:44'),
(14, 'Monitor', 3, 7, 'unit', '2026-01-29 22:23:45');

-- --------------------------------------------------------

--
-- Table structure for table `supplier`
--

CREATE TABLE `supplier` (
  `id_supplier` int(11) NOT NULL,
  `supplier_name` varchar(100) NOT NULL,
  `no_tlp` varchar(20) NOT NULL,
  `alamat` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `supplier`
--

INSERT INTO `supplier` (`id_supplier`, `supplier_name`, `no_tlp`, `alamat`) VALUES
(1, 'PT. Supplier Jaya', '08123456789', 'Jl. Merdeka No. 123'),
(2, 'CV. Barang Berkah', '08198765432', 'Jl. Sudirman No. 456'),
(3, 'PT. sukamaju', '08123456789', 'ngawi'),
(4, 'PT. Maju terus', '08123456789', 'agartha');

-- --------------------------------------------------------

--
-- Table structure for table `transactions`
--

CREATE TABLE `transactions` (
  `id_transaction` int(11) NOT NULL,
  `id_item` int(11) NOT NULL,
  `id_supplier` int(11) DEFAULT NULL,
  `jenis_transaksi` enum('masuk','keluar','','') NOT NULL,
  `quantity` int(11) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `transactions`
--

INSERT INTO `transactions` (`id_transaction`, `id_item`, `id_supplier`, `jenis_transaksi`, `quantity`, `created_at`) VALUES
(1, 3, 2, 'masuk', 10, '2026-01-28 21:51:48'),
(5, 13, 4, 'masuk', 10, '2026-01-29 21:31:20'),
(7, 1, 2, 'masuk', 10, '2026-01-29 21:31:55'),
(9, 13, 2, 'masuk', 4, '2026-01-29 21:32:30'),
(18, 13, 4, 'masuk', 16, '2026-01-29 21:44:54'),
(39, 13, NULL, 'keluar', 5, '2026-01-29 22:11:53'),
(40, 2, NULL, 'keluar', 5, '2026-01-29 22:12:00'),
(41, 2, NULL, 'keluar', 5, '2026-01-29 22:12:06'),
(42, 2, NULL, 'keluar', 5, '2026-01-29 22:12:20'),
(43, 1, 2, 'masuk', 15, '2026-01-29 22:13:03'),
(45, 13, NULL, 'keluar', 2, '2026-01-29 22:16:33');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id_user` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','staff','','') NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id_user`, `username`, `password`, `role`, `created_at`) VALUES
(1, 'admin', 'admin123', 'admin', '2025-12-22 17:35:04'),
(2, 'staff', 'staff123', 'staff', '2025-12-22 17:35:28'),
(3, 'rusdi', 'rusdi123', 'staff', '2026-01-29 21:27:30'),
(6, 'hoshirodesu', 'hoshi123', 'staff', '2026-01-29 21:28:36'),
(9, 'ayaka', 'ayaka123', 'admin', '2026-01-29 21:33:20');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id_categories`);

--
-- Indexes for table `items`
--
ALTER TABLE `items`
  ADD PRIMARY KEY (`id_item`),
  ADD KEY `id_categories` (`id_categories`);

--
-- Indexes for table `supplier`
--
ALTER TABLE `supplier`
  ADD PRIMARY KEY (`id_supplier`);

--
-- Indexes for table `transactions`
--
ALTER TABLE `transactions`
  ADD PRIMARY KEY (`id_transaction`),
  ADD KEY `id_supplier` (`id_supplier`),
  ADD KEY `id_item` (`id_item`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id_user`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id_categories` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `items`
--
ALTER TABLE `items`
  MODIFY `id_item` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `supplier`
--
ALTER TABLE `supplier`
  MODIFY `id_supplier` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `transactions`
--
ALTER TABLE `transactions`
  MODIFY `id_transaction` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=46;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id_user` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `items`
--
ALTER TABLE `items`
  ADD CONSTRAINT `fk_items_categories` FOREIGN KEY (`id_categories`) REFERENCES `categories` (`id_categories`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `transactions`
--
ALTER TABLE `transactions`
  ADD CONSTRAINT `fk_transaction_supplier` FOREIGN KEY (`id_supplier`) REFERENCES `supplier` (`id_supplier`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `transactions_ibfk_1` FOREIGN KEY (`id_item`) REFERENCES `items` (`id_item`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
