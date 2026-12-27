-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 27 Des 2026 pada 14.04
-- Versi server: 10.4.32-MariaDB
-- Versi PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `sw_01`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `cash_transactions`
--

CREATE TABLE `cash_transactions` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `payment_id` int(11) DEFAULT NULL,
  `transaction_type` enum('in','out','opening','closing') NOT NULL,
  `category` varchar(50) NOT NULL,
  `amount` decimal(12,0) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `cash_transactions`
--

INSERT INTO `cash_transactions` (`id`, `user_id`, `payment_id`, `transaction_type`, `category`, `amount`, `description`, `created_at`) VALUES
(1, 2, 2, 'in', 'penjualan_cash', 15000, 'Pembayaran Order #2', '2026-12-23 01:25:02'),
(2, 2, 3, 'in', 'penjualan_cash', 5000, 'Pembayaran Order #3', '2026-12-23 01:25:29'),
(3, 2, 4, 'in', 'penjualan_cash', 4000, 'Pembayaran Order #4', '2026-12-23 01:28:46'),
(4, 2, NULL, 'opening', 'Es batu', 500, 'per cup es', '2026-12-24 04:55:08'),
(5, 2, NULL, 'out', 'Es batu', 30000, '10kg es batu', '2026-12-24 04:58:29'),
(6, 2, 5, 'in', 'penjualan_cash', 28000, 'Pembayaran Order #5', '2026-12-24 05:01:45'),
(7, 2, NULL, 'opening', 'modal', 200000, 'uang kembalian receh', '2026-12-24 05:12:13'),
(9, 2, 6, 'in', 'penjualan_cash', 10000, 'Pembayaran Order #6', '2026-12-24 06:47:31');

-- --------------------------------------------------------

--
-- Struktur dari tabel `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `categories`
--

INSERT INTO `categories` (`id`, `name`) VALUES
(1, 'Makanan'),
(2, 'Minuman'),
(3, 'Camilan');

-- --------------------------------------------------------

--
-- Struktur dari tabel `deliveries`
--

CREATE TABLE `deliveries` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `waiter_id` int(11) NOT NULL,
  `delivery_status` enum('delivering','completed') DEFAULT 'delivering',
  `picked_up_at` datetime DEFAULT current_timestamp(),
  `delivered_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `deliveries`
--

INSERT INTO `deliveries` (`id`, `order_id`, `waiter_id`, `delivery_status`, `picked_up_at`, `delivered_at`) VALUES
(1, 2, 4, 'completed', '2026-12-23 08:27:46', '2026-12-23 08:27:49'),
(2, 3, 4, 'completed', '2026-12-23 08:27:47', '2026-12-23 08:27:50'),
(3, 4, 4, 'completed', '2026-12-24 13:33:52', '2026-12-24 13:33:54'),
(4, 5, 4, 'completed', '2026-12-24 13:33:55', '2026-12-24 13:33:56'),
(5, 6, 4, 'completed', '2026-12-24 14:08:56', '2026-12-24 14:08:58');

-- --------------------------------------------------------

--
-- Struktur dari tabel `menus`
--

CREATE TABLE `menus` (
  `id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(12,0) NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  `stock` int(11) NOT NULL DEFAULT 0,
  `is_available` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `menus`
--

INSERT INTO `menus` (`id`, `category_id`, `name`, `description`, `price`, `image`, `stock`, `is_available`) VALUES
(1, 1, 'Nasi Goreng Spesial', 'Nasi goreng dengan telur, ayam suwir, dan kerupuk', 15000, NULL, 20, 1),
(2, 1, 'Mie Goreng Jawa', 'Mie goreng bumbu tradisional manis gurih', 13000, NULL, 14, 1),
(3, 2, 'Es Teh Manis', 'Teh melati segar dengan es batu', 4000, NULL, 46, 1),
(4, 2, 'Kopi Hitam', 'Kopi tubruk hangat', 5000, NULL, 27, 1),
(5, 3, 'Mendoan Hangat', 'Tempe mendoan goreng tepung khas Banyumas (isi 3)', 6000, NULL, 22, 1);

-- --------------------------------------------------------

--
-- Struktur dari tabel `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `order_number` varchar(30) NOT NULL,
  `table_id` int(11) NOT NULL,
  `customer_name` varchar(100) NOT NULL,
  `tracking_token` varchar(64) NOT NULL,
  `total_amount` decimal(12,0) NOT NULL,
  `order_status` enum('pending_payment','confirmed','cooking','ready','delivering','completed','cancelled') DEFAULT 'pending_payment',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `orders`
--

INSERT INTO `orders` (`id`, `order_number`, `table_id`, `customer_name`, `tracking_token`, `total_amount`, `order_status`, `created_at`) VALUES
(1, 'ORD-20261223-5646', 1, 'anggit', '090e3a25f3d30cf86a0dc83bfa4f8b74', 22000, 'cancelled', '2026-12-23 01:17:29'),
(2, 'ORD-20261223-3793', 1, 'qibal', '51a44f4f009f2fefa40c6cbc69d99220', 15000, 'completed', '2026-12-23 01:24:59'),
(3, 'ORD-20261223-9530', 1, 'seto', 'd499b1b1f5aeee5393841c274b3df852', 5000, 'completed', '2026-12-23 01:25:23'),
(4, 'ORD-20261223-2295', 1, 'anggit', '61c4c385b373885afdb2a0df1b697615', 4000, 'completed', '2026-12-23 01:28:41'),
(5, 'ORD-20261224-5209', 1, 'andi', 'b7440d8d3b54824fc6cb48c08227976b', 28000, 'completed', '2026-12-24 04:52:09'),
(6, 'ORD-20261224-9340', 1, 'anggit', '9e4d0a87d47c7cecc73ddef7868aa5b5', 10000, 'completed', '2026-12-24 06:47:26');

-- --------------------------------------------------------

--
-- Struktur dari tabel `order_items`
--

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `menu_id` int(11) NOT NULL,
  `menu_name_snapshot` varchar(100) NOT NULL,
  `quantity` int(11) NOT NULL,
  `unit_price` decimal(12,0) NOT NULL,
  `subtotal` decimal(12,0) NOT NULL,
  `notes` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `menu_id`, `menu_name_snapshot`, `quantity`, `unit_price`, `subtotal`, `notes`) VALUES
(1, 1, 3, 'Es Teh Manis', 1, 4000, 4000, ''),
(2, 1, 4, 'Kopi Hitam', 1, 5000, 5000, ''),
(3, 1, 2, 'Mie Goreng Jawa', 1, 13000, 13000, ''),
(4, 2, 3, 'Es Teh Manis', 1, 4000, 4000, ''),
(5, 2, 4, 'Kopi Hitam', 1, 5000, 5000, ''),
(6, 2, 5, 'Mendoan Hangat', 1, 6000, 6000, ''),
(7, 3, 4, 'Kopi Hitam', 1, 5000, 5000, ''),
(8, 4, 3, 'Es Teh Manis', 1, 4000, 4000, ''),
(9, 5, 3, 'Es Teh Manis', 1, 4000, 4000, ''),
(10, 5, 4, 'Kopi Hitam', 1, 5000, 5000, ''),
(11, 5, 5, 'Mendoan Hangat', 1, 6000, 6000, ''),
(12, 5, 2, 'Mie Goreng Jawa', 1, 13000, 13000, ''),
(13, 6, 3, 'Es Teh Manis', 1, 4000, 4000, ''),
(14, 6, 5, 'Mendoan Hangat', 1, 6000, 6000, '');

-- --------------------------------------------------------

--
-- Struktur dari tabel `order_status_logs`
--

CREATE TABLE `order_status_logs` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `old_status` varchar(30) DEFAULT NULL,
  `new_status` varchar(30) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `order_status_logs`
--

INSERT INTO `order_status_logs` (`id`, `order_id`, `user_id`, `old_status`, `new_status`, `created_at`) VALUES
(1, 1, NULL, NULL, 'pending_payment', '2026-12-23 01:17:29'),
(2, 1, 2, 'pending_payment', 'cancelled', '2026-12-23 01:24:45'),
(3, 2, NULL, NULL, 'pending_payment', '2026-12-23 01:24:59'),
(4, 2, 2, 'pending_payment', 'confirmed', '2026-12-23 01:25:02'),
(5, 3, NULL, NULL, 'pending_payment', '2026-12-23 01:25:23'),
(6, 3, 2, 'pending_payment', 'confirmed', '2026-12-23 01:25:29'),
(7, 2, 3, 'confirmed', 'cooking', '2026-12-23 01:27:29'),
(8, 3, 3, 'confirmed', 'cooking', '2026-12-23 01:27:30'),
(9, 2, 3, 'cooking', 'ready', '2026-12-23 01:27:32'),
(10, 3, 3, 'cooking', 'ready', '2026-12-23 01:27:33'),
(11, 2, 4, 'ready', 'delivering', '2026-12-23 01:27:46'),
(12, 3, 4, 'ready', 'delivering', '2026-12-23 01:27:47'),
(13, 2, 4, 'delivering', 'completed', '2026-12-23 01:27:49'),
(14, 3, 4, 'delivering', 'completed', '2026-12-23 01:27:50'),
(15, 4, NULL, NULL, 'pending_payment', '2026-12-23 01:28:41'),
(16, 4, 2, 'pending_payment', 'confirmed', '2026-12-23 01:28:46'),
(17, 5, NULL, NULL, 'pending_payment', '2026-12-24 04:52:09'),
(18, 5, 2, 'pending_payment', 'confirmed', '2026-12-24 05:01:45'),
(19, 4, 3, 'confirmed', 'cooking', '2026-12-24 06:32:57'),
(20, 5, 3, 'confirmed', 'cooking', '2026-12-24 06:33:02'),
(21, 4, 3, 'cooking', 'ready', '2026-12-24 06:33:05'),
(22, 5, 3, 'cooking', 'ready', '2026-12-24 06:33:10'),
(23, 4, 4, 'ready', 'delivering', '2026-12-24 06:33:52'),
(24, 4, 4, 'delivering', 'completed', '2026-12-24 06:33:54'),
(25, 5, 4, 'ready', 'delivering', '2026-12-24 06:33:55'),
(26, 5, 4, 'delivering', 'completed', '2026-12-24 06:33:56'),
(27, 6, NULL, NULL, 'pending_payment', '2026-12-24 06:47:26'),
(28, 6, 2, 'pending_payment', 'confirmed', '2026-12-24 06:47:31'),
(29, 6, 3, 'confirmed', 'cooking', '2026-12-24 07:08:28'),
(30, 6, 3, 'cooking', 'ready', '2026-12-24 07:08:30'),
(31, 6, 4, 'ready', 'delivering', '2026-12-24 07:08:56'),
(32, 6, 4, 'delivering', 'completed', '2026-12-24 07:08:58');

-- --------------------------------------------------------

--
-- Struktur dari tabel `payments`
--

CREATE TABLE `payments` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `payment_method` enum('cash','qris') NOT NULL,
  `amount` decimal(12,0) NOT NULL,
  `payment_status` enum('pending','paid','failed','expired','cancelled','refunded') DEFAULT 'pending',
  `gateway_reference` varchar(100) DEFAULT NULL,
  `confirmed_by` int(11) DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `payments`
--

INSERT INTO `payments` (`id`, `order_id`, `payment_method`, `amount`, `payment_status`, `gateway_reference`, `confirmed_by`, `paid_at`) VALUES
(1, 1, 'cash', 22000, 'cancelled', NULL, NULL, NULL),
(2, 2, 'cash', 15000, 'paid', NULL, 2, '2026-12-23 08:25:02'),
(3, 3, 'cash', 5000, 'paid', NULL, 2, '2026-12-23 08:25:29'),
(4, 4, 'cash', 4000, 'paid', NULL, 2, '2026-12-23 08:28:46'),
(5, 5, 'cash', 28000, 'paid', NULL, 2, '2026-12-24 12:01:45'),
(6, 6, 'cash', 10000, 'paid', NULL, 2, '2026-12-24 13:47:31');

-- --------------------------------------------------------

--
-- Struktur dari tabel `tables`
--

CREATE TABLE `tables` (
  `id` int(11) NOT NULL,
  `table_number` varchar(20) NOT NULL,
  `qr_token` varchar(64) NOT NULL,
  `status` enum('available','occupied') DEFAULT 'available'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `tables`
--

INSERT INTO `tables` (`id`, `table_number`, `qr_token`, `status`) VALUES
(1, '01', 'meja-01-a1b2c3', 'available'),
(2, '02', 'meja-02-d4e5f6', 'available'),
(3, '03', 'meja-03-g7h8i9', 'available'),
(5, '04', 'meja-04-54b187', 'available');

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('manager','cashier','kitchen','waiter') NOT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id`, `name`, `username`, `password`, `role`, `is_active`, `created_at`) VALUES
(1, 'Manajer Warung', 'manajer', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'manager', 1, '2026-12-23 01:09:29'),
(2, 'Kasir Satu', 'kasir', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'cashier', 1, '2026-12-23 01:09:29'),
(3, 'Tim Dapur', 'dapur', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'kitchen', 1, '2026-12-23 01:09:29'),
(4, 'Waiter Satu', 'waiter', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'waiter', 1, '2026-12-23 01:09:29');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `cash_transactions`
--
ALTER TABLE `cash_transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_cash_user` (`user_id`),
  ADD KEY `fk_cash_payment` (`payment_id`);

--
-- Indeks untuk tabel `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `deliveries`
--
ALTER TABLE `deliveries`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_id` (`order_id`),
  ADD KEY `fk_deliveries_waiter` (`waiter_id`);

--
-- Indeks untuk tabel `menus`
--
ALTER TABLE `menus`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_menus_category` (`category_id`);

--
-- Indeks untuk tabel `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_number` (`order_number`),
  ADD UNIQUE KEY `tracking_token` (`tracking_token`),
  ADD KEY `fk_orders_table` (`table_id`);

--
-- Indeks untuk tabel `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_items_order` (`order_id`),
  ADD KEY `fk_items_menu` (`menu_id`);

--
-- Indeks untuk tabel `order_status_logs`
--
ALTER TABLE `order_status_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_logs_order` (`order_id`),
  ADD KEY `fk_logs_user` (`user_id`);

--
-- Indeks untuk tabel `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `gateway_reference` (`gateway_reference`),
  ADD KEY `fk_payments_order` (`order_id`),
  ADD KEY `fk_payments_user` (`confirmed_by`);

--
-- Indeks untuk tabel `tables`
--
ALTER TABLE `tables`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `table_number` (`table_number`),
  ADD UNIQUE KEY `qr_token` (`qr_token`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `cash_transactions`
--
ALTER TABLE `cash_transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT untuk tabel `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT untuk tabel `deliveries`
--
ALTER TABLE `deliveries`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT untuk tabel `menus`
--
ALTER TABLE `menus`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT untuk tabel `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT untuk tabel `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT untuk tabel `order_status_logs`
--
ALTER TABLE `order_status_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=33;

--
-- AUTO_INCREMENT untuk tabel `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT untuk tabel `tables`
--
ALTER TABLE `tables`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `cash_transactions`
--
ALTER TABLE `cash_transactions`
  ADD CONSTRAINT `fk_cash_payment` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_cash_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Ketidakleluasaan untuk tabel `deliveries`
--
ALTER TABLE `deliveries`
  ADD CONSTRAINT `fk_deliveries_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_deliveries_waiter` FOREIGN KEY (`waiter_id`) REFERENCES `users` (`id`);

--
-- Ketidakleluasaan untuk tabel `menus`
--
ALTER TABLE `menus`
  ADD CONSTRAINT `fk_menus_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`);

--
-- Ketidakleluasaan untuk tabel `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `fk_orders_table` FOREIGN KEY (`table_id`) REFERENCES `tables` (`id`);

--
-- Ketidakleluasaan untuk tabel `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `fk_items_menu` FOREIGN KEY (`menu_id`) REFERENCES `menus` (`id`),
  ADD CONSTRAINT `fk_items_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `order_status_logs`
--
ALTER TABLE `order_status_logs`
  ADD CONSTRAINT `fk_logs_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_logs_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Ketidakleluasaan untuk tabel `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `fk_payments_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_payments_user` FOREIGN KEY (`confirmed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
