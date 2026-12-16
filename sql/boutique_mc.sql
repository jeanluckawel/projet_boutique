-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1
-- Généré le : mer. 16 déc. 2026 à 08:59
-- Version du serveur : 10.4.32-MariaDB
-- Version de PHP : 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `boutique_mc`
--

-- --------------------------------------------------------

--
-- Structure de la table `app_settings`
--

CREATE TABLE `app_settings` (
  `boutique_id` int(10) UNSIGNED NOT NULL,
  `setting_key` varchar(64) NOT NULL,
  `setting_value` text NOT NULL,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `app_settings`
--

INSERT INTO `app_settings` (`boutique_id`, `setting_key`, `setting_value`, `updated_at`) VALUES
(1, 'admin_pin_hash', '$2y$10$YO9Befu.Rrbx7Ln.GFxxseaIfhlXhsqw46oRkOcZSCRtxBhS3wmMu', '2026-05-09 20:35:55'),
(1, 'taux_cdf_par_usd', '2850', '2026-05-12 23:31:23'),
(4, 'admin_pin_hash', '$2y$10$UfcDEvfQDQa0HKGUPj1H/Orid9c/As9.faKnNtaeRn3qCF7F/e1AK', '2026-10-19 12:51:49'),
(4, 'mail_from', 'jasonhodavia@gmail.com', '2026-10-07 13:55:42'),
(4, 'mail_smtp_host', 'smpt.gmail.com', '2026-10-07 13:55:42'),
(4, 'mail_smtp_pass', '123456', '2026-10-07 14:17:51'),
(4, 'mail_smtp_port', '587', '2026-10-07 13:55:42'),
(4, 'mail_smtp_secure', 'tls', '2026-10-07 13:55:42'),
(4, 'mail_smtp_user', 'jasonhodavia@gmail.com', '2026-10-07 14:05:32'),
(4, 'taux_cdf_par_usd', '2250', '2026-10-05 18:16:51'),
(6, 'taux_cdf_par_usd', '2850', '2026-10-07 11:20:22');

-- --------------------------------------------------------

--
-- Structure de la table `boutiques`
--

CREATE TABLE `boutiques` (
  `id` int(10) UNSIGNED NOT NULL,
  `nom` varchar(160) NOT NULL,
  `code` varchar(32) NOT NULL,
  `secteur` varchar(32) NOT NULL DEFAULT 'habillement',
  `secteur_autre` varchar(120) DEFAULT NULL,
  `adresse_ligne1` varchar(200) NOT NULL DEFAULT '',
  `adresse_ligne2` varchar(200) NOT NULL DEFAULT '',
  `email_notif` varchar(190) DEFAULT NULL,
  `actif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `boutiques`
--

INSERT INTO `boutiques` (`id`, `nom`, `code`, `secteur`, `secteur_autre`, `adresse_ligne1`, `adresse_ligne2`, `email_notif`, `actif`, `created_at`) VALUES
(1, 'Boutique principale', 'default', 'habillement', NULL, '', '', NULL, 1, '2026-05-09 20:35:53'),
(4, 'MC-1', 'principal-mandrandel', 'habillement', NULL, 'N° 231 AV MANDRANDEL', 'QUARTIER LATIN /KOLWEZI', 'simonmbumb75@gmail.com', 1, '2026-05-09 21:36:03'),
(6, 'FRERE PAULIN', '-1', 'habillement', NULL, 'N°09 AV LUKALA', 'Centre ville Kolwezi', NULL, 1, '2026-10-07 11:20:22');

-- --------------------------------------------------------

--
-- Structure de la table `clients`
--

CREATE TABLE `clients` (
  `id` int(10) UNSIGNED NOT NULL,
  `boutique_id` int(10) UNSIGNED NOT NULL,
  `code` varchar(20) DEFAULT NULL,
  `nom` varchar(200) NOT NULL,
  `telephone` varchar(40) NOT NULL,
  `point_vente_id` int(10) UNSIGNED DEFAULT NULL,
  `points_fidelite` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `clients`
--

INSERT INTO `clients` (`id`, `boutique_id`, `code`, `nom`, `telephone`, `point_vente_id`, `points_fidelite`, `created_at`) VALUES
(1, 1, 'CLI001', 'YAV', '0974410115', 2, 0, '2026-05-06 12:05:30'),
(3, 4, 'CLI003', 'Simon', '0974410115', 3, 0, '2026-07-21 22:15:05'),
(4, 4, 'CLI004', 'VIVIANE', '0971919999', 3, 0, '2026-07-21 23:18:09'),
(5, 4, 'CLI005', 'SIMON', '0974410115', 6, 0, '2026-07-29 20:28:54'),
(6, 4, 'CLI006', 'MADAME VIVIANE', '0905553054', 6, 0, '2026-07-29 20:36:10'),
(7, 4, 'CLI007', 'MICHEE', '0976877512', 6, 0, '2026-09-28 10:50:06'),
(8, 4, 'CLI008', 'MBUMB', '0976610115', 7, 0, '2026-09-30 15:44:15'),
(9, 4, 'CLI009', 'DAN', '0975566700', 6, 0, '2026-10-05 17:53:29'),
(10, 6, 'CLI010', 'Simon', '0974410115', 8, 0, '2026-10-15 17:58:10');

-- --------------------------------------------------------

--
-- Structure de la table `clotures_journalieres`
--

CREATE TABLE `clotures_journalieres` (
  `id` int(10) UNSIGNED NOT NULL,
  `boutique_id` int(10) UNSIGNED NOT NULL,
  `date_jour` date NOT NULL,
  `point_vente_id` int(10) UNSIGNED DEFAULT NULL,
  `cloture_par_user_id` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `clotures_journalieres`
--

INSERT INTO `clotures_journalieres` (`id`, `boutique_id`, `date_jour`, `point_vente_id`, `cloture_par_user_id`, `created_at`) VALUES
(8, 4, '2026-07-21', 3, 12, '2026-07-21 23:25:15'),
(9, 4, '2026-07-29', 6, 13, '2026-07-29 20:42:32'),
(10, 4, '2026-07-29', 3, 6, '2026-07-29 20:47:15'),
(18, 4, '2026-10-05', 6, 12, '2026-10-05 18:12:33'),
(19, 4, '2026-10-05', 3, 6, '2026-10-05 18:14:26'),
(21, 6, '2026-10-15', 8, 16, '2026-10-15 18:04:48'),
(23, 4, '2026-10-17', 6, 6, '2026-10-17 18:08:12');

-- --------------------------------------------------------

--
-- Structure de la table `creances`
--

CREATE TABLE `creances` (
  `id` int(10) UNSIGNED NOT NULL,
  `boutique_id` int(10) UNSIGNED NOT NULL,
  `client_id` int(10) UNSIGNED NOT NULL,
  `vente_id` int(10) UNSIGNED NOT NULL,
  `num_facture` varchar(40) NOT NULL,
  `montant_du` decimal(12,2) NOT NULL,
  `montant_paye` decimal(12,2) NOT NULL DEFAULT 0.00,
  `solde_restant` decimal(12,2) NOT NULL,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `creances`
--

INSERT INTO `creances` (`id`, `boutique_id`, `client_id`, `vente_id`, `num_facture`, `montant_du`, `montant_paye`, `solde_restant`, `updated_at`) VALUES
(1, 1, 1, 3, 'FAC-K01-000003', 50.00, 0.00, 50.00, '2026-05-09 20:35:54'),
(2, 4, 5, 19, 'FAC-MWA-000019', 350.00, 350.00, 0.00, '2026-09-30 14:59:21'),
(3, 4, 6, 20, 'FAC-MWA-000020', 176.09, 176.09, 0.00, '2026-09-30 14:58:37'),
(4, 4, 7, 29, 'FAC-MWA-000029', 120000.00, 120000.00, 0.00, '2026-09-30 14:30:15'),
(5, 4, 5, 41, 'FAC-MWA-000041', 45.00, 45.00, 0.00, '2026-10-03 09:14:36'),
(6, 4, 5, 68, 'FAC-MWA-000068', 30000.00, 20000.00, 10000.00, '2026-10-07 12:05:35'),
(7, 4, 5, 74, 'FAC-MWA-000074', 511250.00, 500000.00, 11250.00, '2026-10-15 13:32:11'),
(8, 4, 5, 77, 'FAC-MWA-000077', 63.33, 0.00, 63.33, '2026-10-15 13:29:14'),
(9, 6, 10, 80, 'FAC-KOL-000080', 20000.00, 10000.00, 10000.00, '2026-10-15 18:02:10'),
(10, 4, 3, 82, 'FAC-M1-000082', 5000.00, 3500.00, 1500.00, '2026-10-17 18:08:49');

-- --------------------------------------------------------

--
-- Structure de la table `creance_reglements`
--

CREATE TABLE `creance_reglements` (
  `id` int(10) UNSIGNED NOT NULL,
  `creance_id` int(10) UNSIGNED NOT NULL,
  `montant` decimal(12,2) NOT NULL,
  `date_heure` datetime NOT NULL DEFAULT current_timestamp(),
  `utilisateur_id` int(10) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `creance_reglements`
--

INSERT INTO `creance_reglements` (`id`, `creance_id`, `montant`, `date_heure`, `utilisateur_id`) VALUES
(1, 2, 100.00, '2026-07-29 20:33:11', 13),
(2, 3, 100.00, '2026-07-29 20:39:58', 13),
(3, 2, 200.00, '2026-07-29 20:40:12', 13),
(4, 4, 60000.00, '2026-09-28 10:53:02', 12),
(5, 4, 30000.00, '2026-09-28 11:01:09', 6),
(6, 4, 10000.00, '2026-09-30 08:27:05', 12),
(7, 4, 20000.00, '2026-09-30 14:30:15', 12),
(8, 5, 30.00, '2026-09-30 14:39:32', 12),
(9, 3, 76.09, '2026-09-30 14:58:37', 6),
(10, 2, 50.00, '2026-09-30 14:59:21', 6),
(11, 5, 10.00, '2026-09-30 20:36:07', 12),
(12, 5, 5.00, '2026-10-03 09:14:36', 6),
(13, 6, 15000.00, '2026-10-05 18:06:57', 6),
(14, 6, 5000.00, '2026-10-07 12:05:35', 6),
(15, 7, 200000.00, '2026-10-15 13:29:50', 6),
(16, 7, 100000.00, '2026-10-15 13:31:38', 6),
(17, 7, 200000.00, '2026-10-15 13:32:11', 6),
(18, 9, 10000.00, '2026-10-15 18:02:10', 16),
(19, 10, 2500.00, '2026-10-17 17:26:53', 10),
(20, 10, 1000.00, '2026-10-17 18:08:49', 10);

-- --------------------------------------------------------

--
-- Structure de la table `depenses_jour`
--

CREATE TABLE `depenses_jour` (
  `id` int(10) UNSIGNED NOT NULL,
  `boutique_id` int(10) UNSIGNED NOT NULL,
  `date_jour` date NOT NULL,
  `point_vente_id` int(10) UNSIGNED NOT NULL,
  `libelle` varchar(200) NOT NULL,
  `montant` decimal(12,2) NOT NULL DEFAULT 0.00,
  `devise` varchar(8) NOT NULL DEFAULT 'CDF',
  `utilisateur_id` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `depenses_jour`
--

INSERT INTO `depenses_jour` (`id`, `boutique_id`, `date_jour`, `point_vente_id`, `libelle`, `montant`, `devise`, `utilisateur_id`, `created_at`) VALUES
(1, 1, '2026-05-09', 2, 'Ration', 3000.00, 'CDF', 2, '2026-05-09 16:15:39'),
(5, 4, '2026-07-21', 3, 'Ration', 2000.00, 'CDF', 12, '2026-07-21 23:23:17'),
(6, 4, '2026-07-21', 3, 'Transport', 5000.00, 'CDF', 12, '2026-07-21 23:23:38'),
(7, 4, '2026-07-21', 3, 'Kinkurimba', 50.00, 'CDF', 12, '2026-07-21 23:24:01'),
(8, 4, '2026-07-21', 3, 'salongo', 3000.00, 'CDF', 12, '2026-07-21 23:25:15'),
(9, 4, '2026-07-29', 6, 'Transport', 5000.00, 'CDF', 13, '2026-07-29 20:42:32'),
(10, 4, '2026-07-29', 6, 'Ration', 10000.00, 'CDF', 13, '2026-07-29 20:42:32'),
(11, 4, '2026-07-29', 6, 'Eau', 2000.00, 'CDF', 13, '2026-07-29 20:42:32'),
(12, 4, '2026-07-29', 6, 'KINKURIMBA', 25000.00, 'CDF', 13, '2026-07-29 20:42:32'),
(13, 4, '2026-07-29', 6, 'MBOKA', 20000.00, 'CDF', 13, '2026-07-29 20:42:32'),
(14, 4, '2026-09-28', 6, 'TRANSPORT', 10000.00, 'CDF', 12, '2026-09-28 11:05:26'),
(15, 4, '2026-09-30', 6, 'TRANSPORT', 10000.00, 'CDF', 12, '2026-09-30 08:18:30'),
(16, 4, '2026-10-05', 6, 'TRANSPORT', 5000.00, 'CDF', 12, '2026-10-05 18:12:33'),
(17, 4, '2026-10-15', 6, 'Ration', 15000.00, 'CDF', 12, '2026-10-15 13:44:55'),
(18, 4, '2026-10-15', 6, 'salongo', 5000.00, 'CDF', 12, '2026-10-15 13:44:55'),
(19, 4, '2026-10-15', 6, 'MAIRIE', 15000.00, 'CDF', 12, '2026-10-15 13:44:55'),
(20, 4, '2026-10-17', 3, 'TRANSPORT', 1500.00, 'CDF', 10, '2026-10-17 18:06:01');

-- --------------------------------------------------------

--
-- Structure de la table `mouvements`
--

CREATE TABLE `mouvements` (
  `id` int(10) UNSIGNED NOT NULL,
  `boutique_id` int(10) UNSIGNED NOT NULL,
  `produit_id` int(10) UNSIGNED NOT NULL,
  `point_vente_id` int(10) UNSIGNED NOT NULL,
  `quantite` int(11) NOT NULL,
  `type_mouvement` enum('Entrée','Sortie') NOT NULL DEFAULT 'Entrée',
  `reference` varchar(40) DEFAULT NULL,
  `utilisateur_id` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `mouvements`
--

INSERT INTO `mouvements` (`id`, `boutique_id`, `produit_id`, `point_vente_id`, `quantite`, `type_mouvement`, `reference`, `utilisateur_id`, `created_at`) VALUES
(1, 1, 1, 2, 10, 'Entrée', 'ENT000', NULL, '2026-05-06 11:59:57'),
(2, 1, 1, 2, 2, 'Sortie', 'FAC-K01-000001', NULL, '2026-05-06 12:01:53'),
(3, 1, 1, 2, 1, 'Sortie', 'FAC-K01-000002', NULL, '2026-05-06 12:06:45'),
(4, 1, 1, 2, 1, 'Sortie', 'FAC-K01-000003', NULL, '2026-05-06 12:11:10'),
(5, 1, 2, 2, 10, 'Entrée', 'ENT004', NULL, '2026-05-06 13:22:13'),
(6, 1, 3, 2, 5, 'Entrée', 'ENT005', NULL, '2026-05-06 13:23:10'),
(7, 1, 4, 2, 5, 'Entrée', 'ENT006', NULL, '2026-05-06 13:24:43'),
(8, 1, 5, 2, 4, 'Entrée', 'ENT007', NULL, '2026-05-06 13:25:37'),
(9, 1, 2, 2, 1, 'Sortie', 'FAC-K01-000004', NULL, '2026-05-09 16:13:58'),
(16, 4, 8, 3, 8, 'Entrée', 'ENT000', NULL, '2026-05-12 23:07:58'),
(17, 4, 8, 3, 8, 'Entrée', 'ENT001', NULL, '2026-05-12 23:07:58'),
(18, 4, 8, 3, 8, 'Entrée', 'ENT002', NULL, '2026-05-12 23:08:59'),
(19, 4, 9, 3, 8, 'Entrée', 'ENT003', NULL, '2026-05-12 23:09:53'),
(20, 4, 10, 3, 20, 'Entrée', 'ENT004', NULL, '2026-05-12 23:12:02'),
(21, 4, 11, 3, 15, 'Entrée', 'ENT005', NULL, '2026-05-12 23:15:44'),
(22, 4, 12, 3, 5, 'Entrée', 'ENT006', NULL, '2026-05-12 23:32:24'),
(23, 4, 13, 3, 8, 'Entrée', 'ENT007', NULL, '2026-05-12 23:33:20'),
(24, 4, 12, 3, 1, 'Sortie', 'FAC-M1-000007', NULL, '2026-05-12 23:39:05'),
(25, 4, 13, 3, 1, 'Sortie', 'FAC-M1-000008', NULL, '2026-05-12 23:51:27'),
(26, 4, 12, 3, 1, 'Sortie', 'FAC-M1-000009', NULL, '2026-05-12 23:57:45'),
(27, 4, 13, 3, 1, 'Sortie', 'FAC-M1-000010', NULL, '2026-05-13 00:00:47'),
(28, 4, 11, 3, 1, 'Sortie', 'FAC-M1-000011', NULL, '2026-05-13 00:02:28'),
(29, 4, 10, 3, 1, 'Sortie', 'FAC-M1-000012', NULL, '2026-05-13 13:02:07'),
(30, 4, 10, 3, 2, 'Sortie', 'FAC-M1-000012', NULL, '2026-05-13 13:02:07'),
(31, 4, 8, 3, 3, 'Sortie', 'FAC-M1-000012', NULL, '2026-05-13 13:02:07'),
(32, 4, 11, 3, 1, 'Sortie', 'FAC-M1-000012', NULL, '2026-05-13 13:02:07'),
(33, 4, 13, 3, 1, 'Sortie', 'FAC-M1-000013', NULL, '2026-05-13 20:47:21'),
(34, 4, 14, 3, 5, 'Entrée', 'ENT018', NULL, '2026-07-20 21:34:22'),
(35, 4, 15, 3, 10, 'Entrée', 'ENT019', NULL, '2026-07-20 21:36:22'),
(36, 4, 11, 3, 2, 'Sortie', 'FAC-M1-000014', NULL, '2026-07-21 21:47:19'),
(37, 4, 15, 3, 1, 'Sortie', 'FAC-M1-000014', NULL, '2026-07-21 21:47:19'),
(38, 4, 11, 3, 1, 'Sortie', 'FAC-M1-000015', NULL, '2026-07-21 22:15:56'),
(39, 4, 14, 3, 1, 'Sortie', 'FAC-M1-000015', NULL, '2026-07-21 22:15:56'),
(40, 4, 11, 3, 2, 'Sortie', 'FAC-M1-000016', NULL, '2026-07-21 23:16:05'),
(41, 4, 14, 3, 1, 'Sortie', 'FAC-M1-000016', NULL, '2026-07-21 23:16:05'),
(42, 4, 9, 6, 3, 'Sortie', 'FAC-MWA-000017', NULL, '2026-07-29 20:30:10'),
(43, 4, 8, 6, 1, 'Sortie', 'FAC-MWA-000017', NULL, '2026-07-29 20:30:10'),
(44, 4, 12, 6, 1, 'Sortie', 'FAC-MWA-000018', NULL, '2026-07-29 20:31:35'),
(45, 4, 12, 6, 1, 'Sortie', 'FAC-MWA-000019', NULL, '2026-07-29 20:32:31'),
(46, 4, 11, 6, 2, 'Sortie', 'FAC-MWA-000020', NULL, '2026-07-29 20:39:14'),
(47, 4, 15, 6, 3, 'Sortie', 'FAC-MWA-000020', NULL, '2026-07-29 20:39:14'),
(48, 4, 13, 6, 2, 'Sortie', 'FAC-MWA-000020', NULL, '2026-07-29 20:39:14'),
(49, 4, 9, 6, 3, 'Sortie', 'FAC-MWA-000021', NULL, '2026-07-30 16:25:45'),
(50, 4, 8, 6, 2, 'Sortie', 'FAC-MWA-000022', NULL, '2026-07-31 21:21:23'),
(51, 4, 15, 6, 2, 'Sortie', 'FAC-MWA-000022', NULL, '2026-07-31 21:21:23'),
(52, 4, 16, 6, 5, 'Entrée', 'ENT036', NULL, '2026-08-01 21:00:21'),
(53, 4, 17, 6, 10, 'Entrée', 'ENT037', NULL, '2026-08-01 21:06:54'),
(54, 4, 18, 6, 10, 'Entrée', 'ENT038', NULL, '2026-08-01 21:07:41'),
(55, 4, 13, 6, 2, 'Sortie', 'FAC-MWA-000023', NULL, '2026-08-01 21:39:24'),
(56, 4, 15, 6, 2, 'Sortie', 'FAC-MWA-000023', NULL, '2026-08-01 21:39:24'),
(57, 4, 18, 6, 1, 'Sortie', 'FAC-MWA-000023', NULL, '2026-08-01 21:39:24'),
(58, 4, 16, 6, 1, 'Sortie', 'FAC-MWA-000023', NULL, '2026-08-01 21:39:24'),
(59, 4, 12, 6, 1, 'Sortie', 'FAC-MWA-000024', NULL, '2026-08-27 20:31:31'),
(60, 4, 13, 6, 1, 'Sortie', 'FAC-MWA-000024', NULL, '2026-08-27 20:31:31'),
(61, 4, 17, 6, 2, 'Sortie', 'FAC-MWA-000024', NULL, '2026-08-27 20:31:31'),
(62, 4, 17, 6, 2, 'Sortie', 'FAC-MWA-000025', NULL, '2026-09-10 17:09:12'),
(63, 4, 8, 6, 1, 'Sortie', 'FAC-MWA-000026', NULL, '2026-09-10 17:10:51'),
(64, 4, 16, 6, 1, 'Sortie', 'FAC-MWA-000027', NULL, '2026-09-28 10:46:55'),
(65, 4, 8, 6, 1, 'Sortie', 'FAC-MWA-000028', NULL, '2026-09-28 10:48:51'),
(66, 4, 8, 6, 1, 'Sortie', 'FAC-MWA-000029', NULL, '2026-09-28 10:50:54'),
(67, 4, 8, 6, 1, 'Sortie', 'FAC-MWA-000030', NULL, '2026-09-30 08:30:05'),
(68, 4, 19, 6, 100, 'Entrée', 'ENT052', NULL, '2026-09-30 08:33:58'),
(69, 4, 19, 6, 1, 'Sortie', 'FAC-MWA-000031', NULL, '2026-09-30 08:45:08'),
(70, 4, 15, 6, 1, 'Sortie', 'FAC-MWA-000031', NULL, '2026-09-30 08:45:08'),
(71, 4, 19, 6, 2, 'Sortie', 'FAC-MWA-000032', NULL, '2026-09-30 08:47:46'),
(72, 4, 19, 6, 3, 'Sortie', 'FAC-MWA-000033', NULL, '2026-09-30 08:49:03'),
(73, 4, 17, 6, 1, 'Sortie', 'FAC-MWA-000033', NULL, '2026-09-30 08:49:03'),
(74, 4, 19, 6, 1, 'Sortie', 'FAC-MWA-000034', NULL, '2026-09-30 13:11:07'),
(75, 4, 18, 6, 1, 'Sortie', 'FAC-MWA-000035', NULL, '2026-09-30 13:17:25'),
(76, 4, 9, 6, 1, 'Sortie', 'FAC-MWA-000036', NULL, '2026-09-30 13:46:35'),
(77, 4, 17, 6, 2, 'Sortie', 'FAC-MWA-000037', NULL, '2026-09-30 14:04:25'),
(78, 4, 19, 6, 1, 'Sortie', 'FAC-MWA-000037', NULL, '2026-09-30 14:04:25'),
(79, 4, 16, 6, 1, 'Sortie', 'FAC-MWA-000037', NULL, '2026-09-30 14:04:25'),
(80, 4, 15, 6, 1, 'Sortie', 'FAC-MWA-000037', NULL, '2026-09-30 14:04:25'),
(81, 4, 17, 6, 1, 'Sortie', 'FAC-MWA-000038', NULL, '2026-09-30 14:09:57'),
(82, 4, 9, 6, 1, 'Sortie', 'FAC-MWA-000039', NULL, '2026-09-30 14:26:19'),
(83, 4, 19, 6, 2, 'Sortie', 'FAC-MWA-000040', NULL, '2026-09-30 14:28:57'),
(84, 4, 16, 6, 1, 'Sortie', 'FAC-MWA-000041', NULL, '2026-09-30 14:32:50'),
(85, 4, 11, 6, 1, 'Sortie', 'FAC-MWA-000042', NULL, '2026-09-30 14:46:35'),
(86, 4, 10, 6, 1, 'Sortie', 'FAC-MWA-000042', NULL, '2026-09-30 14:46:35'),
(87, 4, 14, 6, 1, 'Sortie', 'FAC-MWA-000042', NULL, '2026-09-30 14:46:35'),
(88, 4, 12, 6, 1, 'Sortie', 'FAC-MWA-000042', NULL, '2026-09-30 14:46:35'),
(89, 4, 11, 6, 2, 'Sortie', 'FAC-MWA-000043', NULL, '2026-09-30 14:51:02'),
(90, 4, 10, 6, 2, 'Sortie', 'FAC-MWA-000043', NULL, '2026-09-30 14:51:02'),
(91, 4, 14, 6, 1, 'Sortie', 'FAC-MWA-000043', NULL, '2026-09-30 14:51:02'),
(92, 4, 19, 6, 1, 'Sortie', 'FAC-MWA-000043', NULL, '2026-09-30 14:51:02'),
(93, 4, 17, 6, 1, 'Sortie', 'FAC-MWA-000043', NULL, '2026-09-30 14:51:02'),
(94, 4, 15, 6, 1, 'Sortie', 'FAC-MWA-000043', NULL, '2026-09-30 14:51:02'),
(95, 4, 16, 6, 1, 'Sortie', 'FAC-MWA-000043', NULL, '2026-09-30 14:51:02'),
(96, 4, 8, 3, 1, 'Sortie', 'FAC-M1-000044', NULL, '2026-09-30 15:10:55'),
(97, 4, 20, 3, 10, 'Entrée', 'ENT081', NULL, '2026-09-30 15:24:32'),
(98, 4, 21, 6, 19, 'Entrée', 'ENT082', NULL, '2026-09-30 15:26:13'),
(99, 4, 24, 7, 10, 'Entrée', 'ENT083', NULL, '2026-09-30 15:46:19'),
(100, 4, 25, 7, 50000, 'Entrée', 'ENT084', NULL, '2026-09-30 15:47:18'),
(101, 4, 25, 7, 1, 'Sortie', 'FAC-VILLE-000045', NULL, '2026-09-30 15:48:13'),
(102, 4, 25, 7, 3, 'Sortie', 'FAC-VILLE-000046', NULL, '2026-09-30 15:49:59'),
(103, 4, 21, 6, 2, 'Sortie', 'FAC-MWA-000047', NULL, '2026-09-30 18:23:53'),
(104, 4, 18, 6, 2, 'Sortie', 'FAC-MWA-000047', NULL, '2026-09-30 18:23:53'),
(105, 4, 17, 6, 1, 'Sortie', 'FAC-MWA-000047', NULL, '2026-09-30 18:23:53'),
(106, 4, 19, 6, 1, 'Sortie', 'FAC-MWA-000047', NULL, '2026-09-30 18:23:53'),
(107, 4, 12, 6, 1, 'Sortie', 'FAC-MWA-000047', NULL, '2026-09-30 18:23:53'),
(108, 4, 12, 6, 1, 'Sortie', 'FAC-MWA-000048', NULL, '2026-09-30 18:28:10'),
(109, 4, 12, 6, 1, 'Sortie', 'FAC-MWA-000049', NULL, '2026-09-30 20:14:19'),
(110, 4, 26, 6, 150, 'Entrée', 'ENT094', NULL, '2026-09-30 20:16:35'),
(111, 4, 27, 6, 150, 'Entrée', 'ENT095', NULL, '2026-09-30 20:17:25'),
(112, 4, 28, 6, 50, 'Entrée', 'ENT096', NULL, '2026-09-30 20:18:19'),
(113, 4, 29, 6, 50, 'Entrée', 'ENT097', NULL, '2026-09-30 20:18:47'),
(114, 4, 30, 6, 3, 'Entrée', 'ENT098', NULL, '2026-09-30 20:19:48'),
(115, 4, 31, 6, 10, 'Entrée', 'ENT099', NULL, '2026-09-30 20:21:55'),
(116, 4, 32, 6, 15, 'Entrée', 'ENT100', NULL, '2026-09-30 20:23:03'),
(117, 4, 33, 6, 20, 'Entrée', 'ENT101', NULL, '2026-09-30 20:24:40'),
(118, 4, 17, 6, 1, 'Sortie', 'FAC-MWA-000050', NULL, '2026-09-30 20:34:38'),
(119, 4, 28, 6, 1, 'Sortie', 'FAC-MWA-000050', NULL, '2026-09-30 20:34:38'),
(120, 4, 19, 6, 1, 'Sortie', 'FAC-MWA-000050', NULL, '2026-09-30 20:34:38'),
(121, 4, 33, 6, 1, 'Sortie', 'FAC-MWA-000050', NULL, '2026-09-30 20:34:38'),
(122, 4, 26, 6, 1, 'Sortie', 'FAC-MWA-000050', NULL, '2026-09-30 20:34:38'),
(123, 4, 29, 6, 1, 'Sortie', 'FAC-MWA-000050', NULL, '2026-09-30 20:34:38'),
(124, 4, 31, 6, 1, 'Sortie', 'FAC-MWA-000050', NULL, '2026-09-30 20:34:38'),
(125, 4, 21, 6, 1, 'Sortie', 'FAC-MWA-000050', NULL, '2026-09-30 20:34:38'),
(126, 4, 30, 6, 1, 'Sortie', 'FAC-MWA-000050', NULL, '2026-09-30 20:34:38'),
(127, 4, 27, 6, 1, 'Sortie', 'FAC-MWA-000050', NULL, '2026-09-30 20:34:38'),
(128, 4, 18, 6, 1, 'Sortie', 'FAC-MWA-000050', NULL, '2026-09-30 20:34:38'),
(129, 4, 12, 6, 1, 'Sortie', 'FAC-MWA-000050', NULL, '2026-09-30 20:34:38'),
(130, 4, 18, 6, 1, 'Sortie', 'FAC-MWA-000051', NULL, '2026-09-30 20:36:44'),
(131, 4, 17, 6, 1, 'Sortie', 'FAC-MWA-000051', NULL, '2026-09-30 20:36:44'),
(132, 4, 31, 6, 1, 'Sortie', 'FAC-MWA-000052', NULL, '2026-09-30 20:39:40'),
(133, 4, 32, 6, 1, 'Sortie', 'FAC-MWA-000053', NULL, '2026-09-30 20:45:13'),
(134, 4, 33, 6, 2, 'Sortie', 'FAC-MWA-000053', NULL, '2026-09-30 20:45:13'),
(135, 4, 25, 7, 1, 'Sortie', 'FAC-VILLE-000054', NULL, '2026-09-30 21:28:04'),
(136, 4, 24, 7, 1, 'Sortie', 'FAC-VILLE-000054', NULL, '2026-09-30 21:28:04'),
(137, 4, 30, 6, 1, 'Sortie', 'FAC-MWA-000055', NULL, '2026-09-30 21:28:54'),
(138, 4, 32, 6, 1, 'Sortie', 'FAC-MWA-000056', NULL, '2026-10-01 16:28:34'),
(139, 4, 18, 6, 1, 'Sortie', 'FAC-MWA-000056', NULL, '2026-10-01 16:28:34'),
(140, 4, 33, 6, 1, 'Sortie', 'FAC-MWA-000056', NULL, '2026-10-01 16:28:34'),
(141, 4, 19, 6, 1, 'Sortie', 'FAC-MWA-000057', NULL, '2026-10-01 16:35:05'),
(142, 4, 28, 6, 1, 'Sortie', 'FAC-MWA-000058', NULL, '2026-10-01 20:24:50'),
(143, 4, 28, 6, 2, 'Sortie', 'FAC-MWA-000059', NULL, '2026-10-01 21:20:10'),
(144, 4, 33, 6, 2, 'Sortie', 'FAC-MWA-000059', NULL, '2026-10-01 21:20:10'),
(145, 4, 26, 6, 1, 'Sortie', 'FAC-MWA-000059', NULL, '2026-10-01 21:20:10'),
(146, 4, 31, 6, 1, 'Sortie', 'FAC-MWA-000059', NULL, '2026-10-01 21:20:10'),
(147, 4, 17, 6, 1, 'Sortie', 'FAC-MWA-000059', NULL, '2026-10-01 21:20:10'),
(148, 4, 29, 6, 1, 'Sortie', 'FAC-MWA-000059', NULL, '2026-10-01 21:20:10'),
(149, 4, 19, 6, 1, 'Sortie', 'FAC-MWA-000059', NULL, '2026-10-01 21:20:10'),
(150, 4, 27, 6, 2, 'Sortie', 'FAC-MWA-000059', NULL, '2026-10-01 21:20:10'),
(151, 4, 21, 6, 2, 'Sortie', 'FAC-MWA-000059', NULL, '2026-10-01 21:20:10'),
(152, 4, 32, 6, 1, 'Sortie', 'FAC-MWA-000060', NULL, '2026-10-01 22:53:29'),
(153, 4, 19, 6, 1, 'Sortie', 'FAC-MWA-000061', NULL, '2026-10-02 12:49:10'),
(154, 4, 17, 6, 2, 'Sortie', 'FAC-MWA-000061', NULL, '2026-10-02 12:49:10'),
(155, 4, 33, 6, 1, 'Sortie', 'FAC-MWA-000062', NULL, '2026-10-03 09:03:30'),
(156, 4, 17, 6, 2, 'Sortie', 'FAC-MWA-000062', NULL, '2026-10-03 09:03:30'),
(157, 4, 29, 6, 2, 'Sortie', 'FAC-MWA-000063', NULL, '2026-10-03 09:24:24'),
(158, 4, 16, 6, 3, 'Sortie', 'FAC-MWA-000064', NULL, '2026-10-03 09:26:24'),
(159, 4, 12, 6, 1, 'Sortie', 'FAC-MWA-000065', NULL, '2026-10-03 14:25:00'),
(160, 4, 17, 6, 1, 'Sortie', 'FAC-MWA-000066', NULL, '2026-10-03 18:21:33'),
(161, 4, 33, 6, 1, 'Sortie', 'FAC-MWA-000066', NULL, '2026-10-03 18:21:33'),
(162, 4, 32, 6, 1, 'Sortie', 'FAC-MWA-000067', NULL, '2026-10-05 16:54:53'),
(163, 4, 18, 6, 1, 'Sortie', 'FAC-MWA-000068', NULL, '2026-10-05 17:55:37'),
(164, 6, 34, 8, 10, 'Entrée', 'ENT000', NULL, '2026-10-07 11:25:36'),
(165, 6, 34, 8, 1, 'Sortie', 'FAC-KOL-000069', NULL, '2026-10-07 11:26:13'),
(166, 6, 34, 8, 1, 'Sortie', 'FAC-KOL-000070', NULL, '2026-10-07 11:34:33'),
(167, 6, 34, 8, 1, 'Sortie', 'FAC-KOL-000071', NULL, '2026-10-07 11:38:02'),
(168, 6, 34, 8, 1, 'Sortie', 'FAC-KOL-000072', NULL, '2026-10-07 11:39:30'),
(169, 4, 35, 3, 10, 'Entrée', 'ENT148', 10, '2026-10-07 13:32:37'),
(170, 4, 32, 6, 1, 'Sortie', 'FAC-MWA-000073', NULL, '2026-10-13 14:57:50'),
(171, 4, 17, 6, 1, 'Sortie', 'FAC-MWA-000074', NULL, '2026-10-13 15:02:45'),
(172, 4, 29, 6, 1, 'Sortie', 'FAC-MWA-000074', NULL, '2026-10-13 15:02:45'),
(173, 4, 31, 6, 1, 'Sortie', 'FAC-MWA-000074', NULL, '2026-10-13 15:02:45'),
(174, 4, 28, 6, 1, 'Sortie', 'FAC-MWA-000074', NULL, '2026-10-13 15:02:45'),
(175, 4, 16, 6, 1, 'Sortie', 'FAC-MWA-000074', NULL, '2026-10-13 15:02:45'),
(176, 4, 26, 6, 1, 'Sortie', 'FAC-MWA-000074', NULL, '2026-10-13 15:02:45'),
(177, 4, 19, 6, 1, 'Sortie', 'FAC-MWA-000074', NULL, '2026-10-13 15:02:45'),
(178, 4, 33, 6, 1, 'Sortie', 'FAC-MWA-000074', NULL, '2026-10-13 15:02:45'),
(179, 4, 32, 6, 1, 'Sortie', 'FAC-MWA-000075', NULL, '2026-10-13 17:18:35'),
(180, 4, 32, 6, 1, 'Sortie', 'FAC-MWA-000076', NULL, '2026-10-15 13:25:36'),
(181, 4, 29, 6, 1, 'Sortie', 'FAC-MWA-000077', NULL, '2026-10-15 13:29:14'),
(182, 4, 31, 6, 1, 'Sortie', 'FAC-MWA-000077', NULL, '2026-10-15 13:29:14'),
(183, 4, 36, 6, 15, 'Entrée', 'ENT162', 12, '2026-10-15 13:47:36'),
(184, 4, 36, 6, 3, 'Sortie', 'FAC-MWA-000078', NULL, '2026-10-15 14:31:47'),
(185, 4, 26, 6, 2, 'Sortie', 'FAC-MWA-000078', NULL, '2026-10-15 14:31:47'),
(186, 4, 29, 6, 2, 'Sortie', 'FAC-MWA-000078', NULL, '2026-10-15 14:31:47'),
(187, 6, 34, 8, 1, 'Entrée', 'ENT005', 18, '2026-10-15 17:54:47'),
(188, 6, 34, 8, 1, 'Sortie', 'FAC-KOL-000079', NULL, '2026-10-15 17:57:22'),
(189, 6, 34, 8, 1, 'Sortie', 'FAC-KOL-000080', NULL, '2026-10-15 17:58:50'),
(190, 4, 13, 3, 2, 'Sortie', 'FAC-M1-000081', NULL, '2026-10-17 17:23:39'),
(191, 4, 15, 3, 1, 'Sortie', 'FAC-M1-000082', NULL, '2026-10-17 17:25:27'),
(192, 4, 15, 3, 1, 'Sortie', 'FAC-M1-000083', NULL, '2026-10-17 18:02:52'),
(193, 4, 8, 3, 1, 'Sortie', 'FAC-M1-000084', NULL, '2026-10-19 14:30:22');

-- --------------------------------------------------------

--
-- Structure de la table `notifications_admin`
--

CREATE TABLE `notifications_admin` (
  `id` int(10) UNSIGNED NOT NULL,
  `boutique_id` int(10) UNSIGNED NOT NULL,
  `type` varchar(40) NOT NULL DEFAULT 'stock_entree',
  `titre` varchar(200) NOT NULL,
  `message` varchar(500) NOT NULL DEFAULT '',
  `lu` tinyint(1) NOT NULL DEFAULT 0,
  `produit_id` int(10) UNSIGNED DEFAULT NULL,
  `point_vente_id` int(10) UNSIGNED DEFAULT NULL,
  `utilisateur_id` int(10) UNSIGNED DEFAULT NULL,
  `quantite` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `notifications_admin`
--

INSERT INTO `notifications_admin` (`id`, `boutique_id`, `type`, `titre`, `message`, `lu`, `produit_id`, `point_vente_id`, `utilisateur_id`, `quantite`, `created_at`) VALUES
(1, 4, 'stock_entree', 'Entrée stock · 00RT — CULOTTE GARCONS', 'Simon a ajouté 10 unité(s) sur MALU (M1).', 1, 35, 3, 10, 10, '2026-10-07 13:32:37'),
(2, 4, 'stock_entree', 'Entrée stock · RL001 — ROUGE A LEVRE', 'JASON a ajouté 15 unité(s) sur MWANGEJI (MWA).', 1, 36, 6, 12, 15, '2026-10-15 13:47:36'),
(3, 6, 'stock_entree', 'Entrée stock · P001 — PANTALON', 'DAN a ajouté 1 unité(s) sur VILLE (KOL).', 1, 34, 8, 18, 1, '2026-10-15 17:54:47');

-- --------------------------------------------------------

--
-- Structure de la table `points_vente`
--

CREATE TABLE `points_vente` (
  `id` int(10) UNSIGNED NOT NULL,
  `boutique_id` int(10) UNSIGNED NOT NULL,
  `nom` varchar(120) NOT NULL,
  `code` varchar(16) NOT NULL,
  `actif` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `points_vente`
--

INSERT INTO `points_vente` (`id`, `boutique_id`, `nom`, `code`, `actif`) VALUES
(1, 1, 'Kolwezi principal', 'KOL', 1),
(2, 1, 'Mangi', 'K01', 1),
(3, 4, 'MALU', 'M1', 1),
(6, 4, 'MWANGEJI', 'MWA', 1),
(7, 4, 'CENTRE VILLE', 'VILLE', 1),
(8, 6, 'VILLE', 'KOL', 1);

-- --------------------------------------------------------

--
-- Structure de la table `points_vente_machines`
--

CREATE TABLE `points_vente_machines` (
  `id` int(10) UNSIGNED NOT NULL,
  `boutique_id` int(10) UNSIGNED NOT NULL,
  `machine_key` varchar(128) NOT NULL,
  `point_vente_id` int(10) UNSIGNED NOT NULL,
  `libelle` varchar(120) NOT NULL DEFAULT '',
  `actif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `points_vente_machines`
--

INSERT INTO `points_vente_machines` (`id`, `boutique_id`, `machine_key`, `point_vente_id`, `libelle`, `actif`, `created_at`, `updated_at`) VALUES
(1, 1, '04e7b3f35eb11e39952412c22e0077ad', 2, 'Enregistrement depuis login', 1, '2026-05-06 12:42:25', '2026-05-09 20:35:54'),
(2, 1, '29f1665e84797f4aa2accf429d0ce699', 2, 'Enregistrement depuis login', 1, '2026-05-09 16:10:22', '2026-05-09 20:35:54'),
(3, 4, '29f1665e84797f4aa2accf429d0ce699', 6, 'Aligné sur le point du compte vendeur', 1, '2026-05-09 21:42:01', '2026-10-08 07:26:31'),
(5, 4, '8301c8089d8a81ca4bb790742578a3aa', 3, 'Enregistrement depuis login', 1, '2026-05-12 23:35:51', '2026-05-12 23:35:51'),
(6, 4, 'a6a68745b848fd0cae4500960706c2bb', 3, 'Aligné sur le point du compte vendeur', 1, '2026-07-21 23:21:41', '2026-10-19 14:32:07'),
(7, 4, '04e7b3f35eb11e39952412c22e0077ad', 3, 'Aligné sur le point du compte vendeur', 1, '2026-08-27 20:28:14', '2026-10-08 07:25:53'),
(9, 6, '04e7b3f35eb11e39952412c22e0077ad', 8, 'Aligné sur le point du compte vendeur', 1, '2026-10-07 11:24:45', '2026-10-07 11:24:45'),
(12, 6, '8301c8089d8a81ca4bb790742578a3aa', 8, 'Aligné sur le point du compte vendeur', 1, '2026-10-15 17:53:18', '2026-10-15 17:53:18');

-- --------------------------------------------------------

--
-- Structure de la table `points_vente_stock`
--

CREATE TABLE `points_vente_stock` (
  `point_vente_id` int(10) UNSIGNED NOT NULL,
  `produit_id` int(10) UNSIGNED NOT NULL,
  `quantite` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `points_vente_stock`
--

INSERT INTO `points_vente_stock` (`point_vente_id`, `produit_id`, `quantite`) VALUES
(2, 1, 6),
(2, 2, 9),
(2, 3, 5),
(2, 4, 5),
(2, 5, 4),
(3, 8, 5),
(3, 9, 8),
(3, 10, 17),
(3, 11, 8),
(3, 12, 3),
(3, 13, 3),
(3, 14, 3),
(3, 15, 7),
(3, 20, 10),
(3, 35, 10),
(6, 8, 0),
(6, 9, 0),
(6, 10, 14),
(6, 11, 8),
(6, 12, 4),
(6, 13, 0),
(6, 14, 3),
(6, 15, 9),
(6, 16, 6),
(6, 17, 9),
(6, 18, 2),
(6, 19, 83),
(6, 21, 14),
(6, 26, 145),
(6, 27, 147),
(6, 28, 45),
(6, 29, 42),
(6, 30, 1),
(6, 31, 5),
(6, 32, 8),
(6, 33, 11),
(6, 36, 12),
(7, 24, 9),
(7, 25, 6),
(8, 34, 5);

-- --------------------------------------------------------

--
-- Structure de la table `produits`
--

CREATE TABLE `produits` (
  `id` int(10) UNSIGNED NOT NULL,
  `boutique_id` int(10) UNSIGNED NOT NULL,
  `point_vente_id` int(10) UNSIGNED DEFAULT NULL,
  `code` varchar(64) NOT NULL,
  `nom` varchar(200) NOT NULL,
  `taille` varchar(64) NOT NULL DEFAULT '',
  `couleur` varchar(64) NOT NULL DEFAULT '',
  `prix_unitaire` decimal(12,2) NOT NULL DEFAULT 0.00,
  `prix_devise` varchar(8) NOT NULL DEFAULT 'CDF',
  `stock_initial` int(11) NOT NULL DEFAULT 0,
  `stock_actuel` int(11) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `produits`
--

INSERT INTO `produits` (`id`, `boutique_id`, `point_vente_id`, `code`, `nom`, `taille`, `couleur`, `prix_unitaire`, `prix_devise`, `stock_initial`, `stock_actuel`, `created_at`) VALUES
(1, 1, 2, 'PR001', 'CHEMISE', 'XXL', 'NOIR', 50000.00, 'CDF', 10, 6, '2026-05-06 11:59:57'),
(2, 1, 2, 'CH01', 'CHAUSSURE HOMMES', '40', 'NOIR', 100000.00, 'CDF', 10, 9, '2026-05-06 13:22:13'),
(3, 1, 2, 'JD001', 'JUPES DAMES', 'XXL', 'BLEU', 50000.00, 'CDF', 5, 5, '2026-05-06 13:23:10'),
(4, 1, 2, 'JD002', 'JUPES DAMES', 'XL', 'NOIR', 50000.00, 'CDF', 5, 5, '2026-05-06 13:24:43'),
(5, 1, 2, 'CH001', 'CHAUSSURE HOMMES', '44', 'CAFE', 100000.00, 'CDF', 4, 4, '2026-05-06 13:25:37'),
(8, 4, 3, 'RBENF', 'robe enfants', '8', 'BEIGE', 120000.00, 'CDF', 24, 5, '2026-05-12 23:07:57'),
(9, 4, 3, 'RBEG', 'robe enfants', '10', 'BEIGE', 120000.00, 'CDF', 8, 8, '2026-05-12 23:09:53'),
(10, 4, 3, 'ENSG', 'ENSEMBLE GARCON', '8-24', 'BLEU', 100000.00, 'CDF', 20, 31, '2026-05-12 23:12:02'),
(11, 4, 3, 'ENSD', 'ENSEMBLE DAME', 'XXL', 'BEIGE', 80000.00, 'CDF', 15, 16, '2026-05-12 23:15:44'),
(12, 4, 6, 'VS', 'VESTE FERNANDO', '54', 'NOIR', 350.00, 'USD', 5, 7, '2026-05-12 23:32:23'),
(13, 4, 3, 'CH01', 'CHAUSSURES HOMME DOUBLE SEMELLES', '40', 'CAFE', 50.00, 'USD', 8, 3, '2026-05-12 23:33:20'),
(14, 4, 3, 'ENSH001', 'ENSEMBLE HOMME', 'XXL', 'BLEU DE NUIT', 100.00, 'USD', 5, 6, '2026-07-20 21:34:22'),
(15, 4, 3, 'CB991', 'COUCHES BEBE', '', 'BLANCHE', 5000.00, 'CDF', 10, 16, '2026-07-20 21:36:22'),
(16, 4, 6, 'CH001', 'CHEMISE HOMME', '3XL', 'BLEU CLAIR', 45.00, 'USD', 5, 6, '2026-08-01 21:00:21'),
(17, 4, 6, 'CHS002', 'CHAUSETTES', '', '', 10000.00, 'CDF', 10, 9, '2026-08-01 21:06:54'),
(18, 4, 6, 'PL001', 'POLO FEMME', '', '', 35000.00, 'CDF', 10, 2, '2026-08-01 21:07:41'),
(19, 4, 6, 'CHB-001', 'CHAUSSURES BEBE', '12', 'NOIR', 45000.00, 'CDF', 100, 83, '2026-09-30 08:33:58'),
(20, 4, 3, 'U001', 'PAGNE KALI WAX', '', '', 150.00, 'USD', 10, 10, '2026-09-30 15:24:32'),
(21, 4, 6, 'ML009', 'PENTALON HOMME', '', '', 35000.00, 'CDF', 19, 14, '2026-09-30 15:26:13'),
(24, 4, 7, 'JJJ009', 'POLO SLIM', '', '', 10.00, 'CDF', 10, 9, '2026-09-30 15:46:19'),
(25, 4, 7, 'KKL001', 'JUPE FILLE', '', '', 50000.00, 'CDF', 50000, 6, '2026-09-30 15:47:18'),
(26, 4, 6, 'UNI001', 'CHEMISE UNIFORME LM', '', 'BLANCHE', 45000.00, 'CDF', 150, 145, '2026-09-30 20:16:35'),
(27, 4, 6, 'PTL001', 'PENTALON UNIFORME', '', 'BLEU DE NUIT', 65000.00, 'CDF', 150, 147, '2026-09-30 20:17:25'),
(28, 4, 6, 'CH002', 'CHAUSSURES SCOLAIRE KIDS G', '', 'NOIR', 50.00, 'USD', 50, 45, '2026-09-30 20:18:19'),
(29, 4, 6, 'CH003', 'CHAUSSURES SCOLAIRE KIDS F', '', 'NOIR', 50.00, 'USD', 50, 42, '2026-09-30 20:18:47'),
(30, 4, 6, 'ENSD001', 'ENSEMBLE JEANS DAME', '', 'BLEU', 180.00, 'USD', 3, 1, '2026-09-30 20:19:48'),
(31, 4, 6, 'DZ001', 'DZ SINGLET HOMME', '', 'BLANCHE', 30000.00, 'CDF', 10, 5, '2026-09-30 20:21:55'),
(32, 4, 6, 'JP001', 'JUPE PLISSEE DAME', '', '', 75000.00, 'CDF', 15, 8, '2026-09-30 20:23:03'),
(33, 4, 6, 'CHF001', 'CHAUSSURES FERMEES DAME', '', 'MELIA', 55000.00, 'CDF', 20, 11, '2026-09-30 20:24:40'),
(34, 6, 8, 'P001', 'POLO HOMME', '', '', 20000.00, 'CDF', 11, 5, '2026-10-07 11:25:35'),
(35, 4, 3, '00RT', 'CULOTTE GARCONS', '', '', 55000.00, 'CDF', 10, 10, '2026-10-07 13:32:37'),
(36, 4, 6, 'RL001', 'ROUGE A LEVRE', '', 'ROUGE', 5000.00, 'CDF', 15, 12, '2026-10-15 13:47:36');

-- --------------------------------------------------------

--
-- Structure de la table `utilisateurs`
--

CREATE TABLE `utilisateurs` (
  `id` int(10) UNSIGNED NOT NULL,
  `boutique_id` int(10) UNSIGNED DEFAULT NULL,
  `login` varchar(64) NOT NULL,
  `mot_de_passe_hash` varchar(255) NOT NULL,
  `nom` varchar(120) NOT NULL,
  `role` enum('superadmin','admin','vendeur') NOT NULL DEFAULT 'vendeur',
  `point_vente_id` int(10) UNSIGNED DEFAULT NULL,
  `actif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `utilisateurs`
--

INSERT INTO `utilisateurs` (`id`, `boutique_id`, `login`, `mot_de_passe_hash`, `nom`, `role`, `point_vente_id`, `actif`, `created_at`) VALUES
(1, 1, 'boss', '$2y$10$tSG4PXV5bkz.QSZ6rcG/cOW/DG10PwswbTGRqU7Rn.33ZVO73nSU6', 'Administrateur', 'admin', NULL, 1, '2026-05-06 11:41:39'),
(2, 1, 'Simon', '$2y$10$5YiF/ggobgf.ImG8vsZ7Q.HXrb69zryqhs4CvYYm/NRySTG2F0sHW', 'Simon', 'vendeur', 2, 1, '2026-05-06 11:58:10'),
(3, 1, 'JASON', '$2y$10$k6DsRgv8QAh2lOesshClHuEHKS2kW6HOCQaQDduHJbD9Sq3H2Hoja', 'JASON', 'vendeur', 2, 1, '2026-05-06 12:36:12'),
(5, 1, 'nexsuper', '$2y$10$acDWcknY45jUjz8GvjB/muBBKFLGtsmP1MdCcE7XLFwdtct30W9Re', 'Super administrateur NexRetail', 'superadmin', NULL, 1, '2026-05-09 21:13:34'),
(6, 4, 'MC-1', '$2y$10$Ly84B3FW9cAb6MI5iPLYteVQ0CIdvnCPsh46QsYOBdVuPh7p1.0e2', 'Administrateur', 'admin', NULL, 1, '2026-05-09 21:36:03'),
(10, 4, 'Simon', '$2y$10$IWuQe1zqC5iiRm/VymCK..f9kcvbRICyOLOPhQEXWVgOo.8gk2kye', 'Simon', 'vendeur', 3, 1, '2026-07-20 21:26:44'),
(12, 4, 'JASON', '$2y$10$P92YnEqg8QFSxFLphdxNWe4EvguJv8CxuueHESb.x8i4Th73yQzKe', 'JASON', 'vendeur', 6, 1, '2026-07-20 22:07:18'),
(13, 4, 'mamie', '$2y$10$fbiTV1v7Pyr9DR0Y9rhVseDJO6/oZBLv5swfz/t8NHrcLbTCsvRXS', 'MAMIE', 'vendeur', 6, 1, '2026-07-21 23:20:56'),
(14, 4, 'MICHEE', '$2y$10$EesWqTzpaLz/4eY/SRr4Au41k/kiB4moXwBhQBQ4f.N5Q8zcsYFZq', 'MICHEE', 'vendeur', 3, 1, '2026-09-30 08:40:48'),
(15, 4, 'Centre-ville', '$2y$10$q4E9ja9ZTcS3vi2t9zPbY.EnmSX4REje5mqIOmWa8oP7CjfFuggxK', 'Joasine', 'vendeur', 7, 1, '2026-09-30 15:40:58'),
(16, 6, 'FRERE PAULIN', '$2y$10$u3lrevKaMOqRtVSmBD3oU.h0NyrHHdrpu8/Hlt0Z5lCTJuvn2jAHK', 'Administrateur', 'admin', NULL, 1, '2026-10-07 11:20:22'),
(18, 6, 'DAN', '$2y$10$Zw0nrOFJuy94WeZisEohbODFReS/CHRbJBEOj7tXeceeqLLuvlIba', 'DAN', 'vendeur', 8, 1, '2026-10-15 17:52:42');

-- --------------------------------------------------------

--
-- Structure de la table `ventes`
--

CREATE TABLE `ventes` (
  `id` int(10) UNSIGNED NOT NULL,
  `boutique_id` int(10) UNSIGNED NOT NULL,
  `date_vente` datetime NOT NULL,
  `numero_facture` varchar(40) DEFAULT NULL,
  `point_vente_id` int(10) UNSIGNED NOT NULL,
  `client_id` int(10) UNSIGNED DEFAULT NULL,
  `client_nom` varchar(200) NOT NULL DEFAULT '',
  `devise` varchar(8) NOT NULL DEFAULT 'CDF',
  `mode_paiement` enum('Cash','Crédit') NOT NULL,
  `montant_total` decimal(12,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `ventes`
--

INSERT INTO `ventes` (`id`, `boutique_id`, `date_vente`, `numero_facture`, `point_vente_id`, `client_id`, `client_nom`, `devise`, `mode_paiement`, `montant_total`) VALUES
(1, 1, '2026-05-06 12:01:53', 'FAC-K01-000001', 2, NULL, 'SIMON', 'CDF', 'Cash', 40.00),
(2, 1, '2026-05-06 12:06:45', 'FAC-K01-000002', 2, 1, 'YAV', 'CDF', 'Cash', 50.00),
(3, 1, '2026-05-06 12:11:10', 'FAC-K01-000003', 2, 1, 'YAV', 'CDF', 'Crédit', 50.00),
(4, 1, '2026-05-09 16:13:58', 'FAC-K01-000004', 2, NULL, '', 'CDF', 'Cash', 85000.00),
(7, 4, '2026-05-12 23:39:05', 'FAC-M1-000007', 3, NULL, 'SERGE · 0974410115', 'CDF', 'Cash', 736000.00),
(8, 4, '2026-05-12 23:51:27', 'FAC-M1-000008', 3, NULL, '', 'CDF', 'Cash', 115000.00),
(9, 4, '2026-05-12 23:57:45', 'FAC-M1-000009', 3, NULL, '', 'USD', 'Cash', 350.00),
(10, 4, '2026-05-13 00:00:47', 'FAC-M1-000010', 3, NULL, '', 'USD', 'Cash', 50.00),
(11, 4, '2026-05-13 00:02:28', 'FAC-M1-000011', 3, NULL, '', 'CDF', 'Cash', 80000.00),
(12, 4, '2026-05-13 13:02:07', 'FAC-M1-000012', 3, NULL, 'CHANCELLE · 0979899100', 'CDF', 'Cash', 720000.00),
(13, 4, '2026-05-13 20:47:21', 'FAC-M1-000013', 3, NULL, '', 'CDF', 'Cash', 115000.00),
(14, 4, '2026-07-21 21:47:19', 'FAC-M1-000014', 3, NULL, '', 'CDF', 'Cash', 165000.00),
(15, 4, '2026-07-21 22:15:56', 'FAC-M1-000015', 3, 3, 'Simon', 'CDF', 'Cash', 310000.00),
(16, 4, '2026-07-21 23:16:05', 'FAC-M1-000016', 3, 3, 'Simon', 'USD', 'Cash', 169.57),
(17, 4, '2026-07-29 20:30:10', 'FAC-MWA-000017', 6, 5, 'SIMON', 'CDF', 'Cash', 475000.00),
(18, 4, '2026-07-29 20:31:35', 'FAC-MWA-000018', 6, NULL, '', 'USD', 'Cash', 350.00),
(19, 4, '2026-07-29 20:32:31', 'FAC-MWA-000019', 6, 5, 'SIMON', 'USD', 'Crédit', 350.00),
(20, 4, '2026-07-29 20:39:14', 'FAC-MWA-000020', 6, 6, 'MADAME VIVIANE', 'USD', 'Crédit', 176.09),
(21, 4, '2026-07-30 16:25:45', 'FAC-MWA-000021', 6, 6, 'MADAME VIVIANE', 'CDF', 'Cash', 360000.00),
(22, 4, '2026-07-31 21:21:23', 'FAC-MWA-000022', 6, NULL, '', 'USD', 'Cash', 108.70),
(23, 4, '2026-08-01 21:39:24', 'FAC-MWA-000023', 6, NULL, '', 'USD', 'Cash', 159.57),
(24, 4, '2026-08-27 20:31:31', 'FAC-MWA-000024', 6, NULL, '', 'USD', 'Cash', 373.70),
(25, 4, '2026-09-10 17:09:12', 'FAC-MWA-000025', 6, NULL, '', 'CDF', 'Cash', 20000.00),
(26, 4, '2026-09-10 17:10:51', 'FAC-MWA-000026', 6, 6, 'MADAME VIVIANE', 'USD', 'Cash', 52.17),
(27, 4, '2026-09-28 10:46:55', 'FAC-MWA-000027', 6, 5, 'SIMON', 'USD', 'Cash', 40.00),
(28, 4, '2026-09-28 10:48:51', 'FAC-MWA-000028', 6, NULL, '', 'CDF', 'Cash', 120000.00),
(29, 4, '2026-09-28 10:50:54', 'FAC-MWA-000029', 6, 7, 'MICHEE', 'CDF', 'Crédit', 120000.00),
(30, 4, '2026-09-30 08:30:05', 'FAC-MWA-000030', 6, NULL, 'MUKALAY · 0903140824', 'CDF', 'Cash', 120000.00),
(31, 4, '2026-09-30 08:45:08', 'FAC-MWA-000031', 6, NULL, 'SARAH · 0903140824', 'CDF', 'Cash', 50000.00),
(32, 4, '2026-09-30 08:47:46', 'FAC-MWA-000032', 6, NULL, '', 'CDF', 'Cash', 90000.00),
(33, 4, '2026-09-30 08:49:03', 'FAC-MWA-000033', 6, NULL, 'SARAH', 'CDF', 'Cash', 145000.00),
(34, 4, '2026-09-30 13:11:07', 'FAC-MWA-000034', 6, NULL, '', 'CDF', 'Cash', 45000.00),
(35, 4, '2026-09-30 13:17:25', 'FAC-MWA-000035', 6, 5, 'SIMON', 'CDF', 'Cash', 35000.00),
(36, 4, '2026-09-30 13:46:35', 'FAC-MWA-000036', 6, NULL, '', 'USD', 'Cash', 52.17),
(37, 4, '2026-09-30 14:04:25', 'FAC-MWA-000037', 6, NULL, '', 'CDF', 'Cash', 173500.00),
(38, 4, '2026-09-30 14:09:57', 'FAC-MWA-000038', 6, NULL, '', 'CDF', 'Cash', 10000.00),
(39, 4, '2026-09-30 14:26:19', 'FAC-MWA-000039', 6, NULL, '', 'CDF', 'Cash', 120000.00),
(40, 4, '2026-09-30 14:28:57', 'FAC-MWA-000040', 6, 5, 'SIMON', 'CDF', 'Cash', 90000.00),
(41, 4, '2026-09-30 14:32:50', 'FAC-MWA-000041', 6, 5, 'SIMON', 'USD', 'Crédit', 45.00),
(42, 4, '2026-09-30 14:46:35', 'FAC-MWA-000042', 6, NULL, '', 'CDF', 'Cash', 1215000.00),
(43, 4, '2026-09-30 14:51:02', 'FAC-MWA-000043', 6, 5, 'SIMON', 'USD', 'Cash', 327.62),
(44, 4, '2026-09-30 15:10:55', 'FAC-M1-000044', 3, NULL, '', 'CDF', 'Cash', 120000.00),
(45, 4, '2026-09-30 15:48:13', 'FAC-VILLE-000045', 7, NULL, '', 'CDF', 'Cash', 10.00),
(46, 4, '2026-09-30 15:49:59', 'FAC-VILLE-000046', 7, NULL, '', 'USD', 'Cash', 65.22),
(47, 4, '2026-09-30 18:23:53', 'FAC-MWA-000047', 6, NULL, '', 'USD', 'Cash', 434.78),
(48, 4, '2026-09-30 18:28:10', 'FAC-MWA-000048', 6, 5, 'SIMON', 'USD', 'Cash', 350.00),
(49, 4, '2026-09-30 20:14:19', 'FAC-MWA-000049', 6, NULL, 'DELPHIN', 'USD', 'Cash', 350.00),
(50, 4, '2026-09-30 20:34:38', 'FAC-MWA-000050', 6, NULL, '', 'USD', 'Cash', 55739.58),
(51, 4, '2026-09-30 20:36:44', 'FAC-MWA-000051', 6, NULL, '', 'CDF', 'Cash', 45000.00),
(52, 4, '2026-09-30 20:39:40', 'FAC-MWA-000052', 6, NULL, 'CHANCELLE', 'CDF', 'Cash', 25000.00),
(53, 4, '2026-09-30 20:45:13', 'FAC-MWA-000053', 6, NULL, 'JEANNE', 'CDF', 'Cash', 175000.00),
(54, 4, '2026-09-30 21:28:04', 'FAC-VILLE-000054', 7, NULL, 'PAPA JHON · 0985552020', 'CDF', 'Cash', 50010.00),
(55, 4, '2026-09-30 21:28:54', 'FAC-MWA-000055', 6, 5, 'SIMON', 'USD', 'Cash', 180.00),
(56, 4, '2026-10-01 16:28:34', 'FAC-MWA-000056', 6, 5, 'SIMON', 'CDF', 'Cash', 165000.00),
(57, 4, '2026-10-01 16:35:05', 'FAC-MWA-000057', 6, NULL, '', 'CDF', 'Cash', 45000.00),
(58, 4, '2026-10-01 20:24:50', 'FAC-MWA-000058', 6, NULL, '', 'USD', 'Cash', 50.00),
(59, 4, '2026-10-01 21:20:10', 'FAC-MWA-000059', 6, NULL, '', 'CDF', 'Cash', 785000.00),
(60, 4, '2026-10-01 22:53:29', 'FAC-MWA-000060', 6, NULL, '', 'CDF', 'Cash', 75000.00),
(61, 4, '2026-10-02 12:49:10', 'FAC-MWA-000061', 6, 7, 'MICHEE', 'CDF', 'Cash', 65000.00),
(62, 4, '2026-10-03 09:03:30', 'FAC-MWA-000062', 6, 7, 'MICHEE', 'CDF', 'Cash', 75000.00),
(63, 4, '2026-10-03 09:24:24', 'FAC-MWA-000063', 6, NULL, '', 'USD', 'Cash', 100.00),
(64, 4, '2026-10-03 09:26:24', 'FAC-MWA-000064', 6, NULL, '', 'USD', 'Cash', 135.00),
(65, 4, '2026-10-03 14:25:00', 'FAC-MWA-000065', 6, NULL, '', 'USD', 'Cash', 350.00),
(66, 4, '2026-10-03 18:21:33', 'FAC-MWA-000066', 6, NULL, '0974410115', 'CDF', 'Cash', 65000.00),
(67, 4, '2026-10-05 16:54:53', 'FAC-MWA-000067', 6, NULL, '', 'CDF', 'Cash', 75000.00),
(68, 4, '2026-10-05 17:55:37', 'FAC-MWA-000068', 6, 5, 'SIMON', 'CDF', 'Crédit', 30000.00),
(69, 6, '2026-10-07 11:26:13', 'FAC-KOL-000069', 8, NULL, '', 'CDF', 'Cash', 20.00),
(70, 6, '2026-10-07 11:34:33', 'FAC-KOL-000070', 8, NULL, '', 'CDF', 'Cash', 20.00),
(71, 6, '2026-10-07 11:38:01', 'FAC-KOL-000071', 8, NULL, '', 'CDF', 'Cash', 20.00),
(72, 6, '2026-10-07 11:39:30', 'FAC-KOL-000072', 8, NULL, '', 'CDF', 'Cash', 20000.00),
(73, 4, '2026-10-13 14:57:50', 'FAC-MWA-000073', 6, 5, 'SIMON', 'CDF', 'Cash', 75000.00),
(74, 4, '2026-10-13 15:02:45', 'FAC-MWA-000074', 6, 5, 'SIMON', 'CDF', 'Crédit', 511250.00),
(75, 4, '2026-10-13 17:18:35', 'FAC-MWA-000075', 6, NULL, '', 'CDF', 'Cash', 75000.00),
(76, 4, '2026-10-15 13:25:36', 'FAC-MWA-000076', 6, NULL, '', 'CDF', 'Cash', 75000.00),
(77, 4, '2026-10-15 13:29:14', 'FAC-MWA-000077', 6, 5, 'SIMON', 'USD', 'Crédit', 63.33),
(78, 4, '2026-10-15 14:31:47', 'FAC-MWA-000078', 6, NULL, '0974410115', 'USD', 'Cash', 146.67),
(79, 6, '2026-10-15 17:57:22', 'FAC-KOL-000079', 8, NULL, '0905553054', 'USD', 'Cash', 5.26),
(80, 6, '2026-10-15 17:58:50', 'FAC-KOL-000080', 8, 10, 'Simon', 'CDF', 'Crédit', 20000.00),
(81, 4, '2026-10-17 17:23:39', 'FAC-M1-000081', 3, 3, 'Simon', 'USD', 'Cash', 100.00),
(82, 4, '2026-10-17 17:25:27', 'FAC-M1-000082', 3, 3, 'Simon', 'CDF', 'Crédit', 5000.00),
(83, 4, '2026-10-17 18:02:52', 'FAC-M1-000083', 3, NULL, '', 'CDF', 'Cash', 5000.00),
(84, 4, '2026-10-19 14:30:22', 'FAC-M1-000084', 3, NULL, '', 'CDF', 'Cash', 120000.00);

-- --------------------------------------------------------

--
-- Structure de la table `vente_lignes`
--

CREATE TABLE `vente_lignes` (
  `id` int(10) UNSIGNED NOT NULL,
  `vente_id` int(10) UNSIGNED NOT NULL,
  `produit_id` int(10) UNSIGNED DEFAULT NULL,
  `designation` text NOT NULL,
  `quantite` int(11) NOT NULL,
  `prix_unitaire` decimal(12,2) NOT NULL,
  `sous_total` decimal(12,2) NOT NULL,
  `devise` varchar(8) NOT NULL DEFAULT 'CDF'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `vente_lignes`
--

INSERT INTO `vente_lignes` (`id`, `vente_id`, `produit_id`, `designation`, `quantite`, `prix_unitaire`, `sous_total`, `devise`) VALUES
(1, 1, 1, 'CHEMISE (XXL, NOIR)', 2, 20.00, 40.00, 'CDF'),
(2, 2, 1, 'CHEMISE (XXL, NOIR)', 1, 50.00, 50.00, 'CDF'),
(3, 3, 1, 'CHEMISE (XXL, NOIR)', 1, 50.00, 50.00, 'CDF'),
(4, 4, 2, 'CHAUSSURE HOMMES (40, NOIR)', 1, 85000.00, 85000.00, 'CDF'),
(8, 7, 12, 'VESTE FERNANDO (54, NOIR)', 1, 320.00, 320.00, 'USD'),
(9, 8, 13, 'CHAUSSURES HOMME DOUBLE SEMELLES (40, CAFE)', 1, 50.00, 50.00, 'USD'),
(10, 9, 12, 'VESTE FERNANDO (54, NOIR)', 1, 350.00, 350.00, 'USD'),
(11, 10, 13, 'CHAUSSURES HOMME DOUBLE SEMELLES (40, CAFE)', 1, 50.00, 50.00, 'USD'),
(12, 11, 11, 'ENSEMBLE DAME (XXL, BEIGE)', 1, 80000.00, 80000.00, 'CDF'),
(13, 12, 10, 'ENSEMBLE GARCON (8-24, BLEU)', 1, 95000.00, 95000.00, 'CDF'),
(14, 12, 10, 'ENSEMBLE GARCON (8-24, BLEU)', 2, 100000.00, 200000.00, 'CDF'),
(15, 12, 8, 'robe enfants (8, BEIGE)', 3, 115000.00, 345000.00, 'CDF'),
(16, 12, 11, 'ENSEMBLE DAME (XXL, BEIGE)', 1, 80000.00, 80000.00, 'CDF'),
(17, 13, 13, 'CHAUSSURES HOMME DOUBLE SEMELLES (40, CAFE)', 1, 50.00, 50.00, 'USD'),
(18, 14, 11, 'ENSEMBLE DAME (XXL, BEIGE)', 2, 80000.00, 160000.00, 'CDF'),
(19, 14, 15, 'COUCHES BEBE (, BLANCHE)', 1, 5000.00, 5000.00, 'CDF'),
(20, 15, 11, 'ENSEMBLE DAME (XXL, BEIGE)', 1, 80000.00, 80000.00, 'CDF'),
(21, 15, 14, 'ENSEMBLE HOMME (XXL, BLEU DE NUIT)', 1, 100.00, 100.00, 'USD'),
(22, 16, 11, 'ENSEMBLE DAME (XXL, BEIGE)', 2, 80000.00, 160000.00, 'CDF'),
(23, 16, 14, 'ENSEMBLE HOMME (XXL, BLEU DE NUIT)', 1, 100.00, 100.00, 'USD'),
(24, 17, 9, 'robe enfants (10, BEIGE)', 3, 120000.00, 360000.00, 'CDF'),
(25, 17, 8, 'robe enfants (8, BEIGE)', 1, 115000.00, 115000.00, 'CDF'),
(26, 18, 12, 'VESTE FERNANDO (54, NOIR)', 1, 350.00, 350.00, 'USD'),
(27, 19, 12, 'VESTE FERNANDO (54, NOIR)', 1, 350.00, 350.00, 'USD'),
(28, 20, 11, 'ENSEMBLE DAME (XXL, BEIGE)', 2, 80000.00, 160000.00, 'CDF'),
(29, 20, 15, 'COUCHES BEBE (, BLANCHE)', 3, 5000.00, 15000.00, 'CDF'),
(30, 20, 13, 'CHAUSSURES HOMME DOUBLE SEMELLES (40, CAFE)', 2, 50.00, 100.00, 'USD'),
(31, 21, 9, 'robe enfants (10, BEIGE)', 3, 120000.00, 360000.00, 'CDF'),
(32, 22, 8, 'robe enfants (8, BEIGE)', 2, 120000.00, 240000.00, 'CDF'),
(33, 22, 15, 'COUCHES BEBE (, BLANCHE)', 2, 5000.00, 10000.00, 'CDF'),
(34, 23, 13, 'CHAUSSURES HOMME DOUBLE SEMELLES (40, CAFE)', 2, 50.00, 100.00, 'USD'),
(35, 23, 15, 'COUCHES BEBE (, BLANCHE)', 2, 5000.00, 10000.00, 'CDF'),
(36, 23, 18, 'POLO FEMME', 1, 35000.00, 35000.00, 'CDF'),
(37, 23, 16, 'CHEMISE HOMME (3XL, BLEU CLAIR)', 1, 40.00, 40.00, 'USD'),
(38, 24, 12, 'VESTE FERNANDO (54, NOIR)', 1, 320.00, 320.00, 'USD'),
(39, 24, 13, 'CHAUSSURES HOMME DOUBLE SEMELLES (40, CAFE)', 1, 45.00, 45.00, 'USD'),
(40, 24, 17, 'CHAUSETTES', 2, 10000.00, 20000.00, 'CDF'),
(41, 25, 17, 'CHAUSETTES', 2, 10000.00, 20000.00, 'CDF'),
(42, 26, 8, 'robe enfants (8, BEIGE)', 1, 120000.00, 120000.00, 'CDF'),
(43, 27, 16, 'CHEMISE HOMME (3XL, BLEU CLAIR)', 1, 40.00, 40.00, 'USD'),
(44, 28, 8, 'robe enfants (8, BEIGE)', 1, 120000.00, 120000.00, 'CDF'),
(45, 29, 8, 'robe enfants (8, BEIGE)', 1, 120000.00, 120000.00, 'CDF'),
(46, 30, 8, 'robe enfants (8, BEIGE)', 1, 120000.00, 120000.00, 'CDF'),
(47, 31, 19, 'CHAUSSURES BEBE (12, NOIR)', 1, 45000.00, 45000.00, 'CDF'),
(48, 31, 15, 'COUCHES BEBE (, BLANCHE)', 1, 5000.00, 5000.00, 'CDF'),
(49, 32, 19, 'CHAUSSURES BEBE (12, NOIR)', 2, 45000.00, 90000.00, 'CDF'),
(50, 33, 19, 'CHAUSSURES BEBE (12, NOIR)', 3, 45000.00, 135000.00, 'CDF'),
(51, 33, 17, 'CHAUSETTES', 1, 10000.00, 10000.00, 'CDF'),
(52, 34, 19, 'CHAUSSURES BEBE (12, NOIR)', 1, 45000.00, 45000.00, 'CDF'),
(53, 35, 18, 'POLO FEMME', 1, 35000.00, 35000.00, 'CDF'),
(54, 36, 9, 'robe enfants (10, BEIGE)', 1, 120000.00, 120000.00, 'CDF'),
(55, 37, 17, 'CHAUSETTES', 2, 10000.00, 20000.00, 'CDF'),
(56, 37, 19, 'CHAUSSURES BEBE (12, NOIR)', 1, 45000.00, 45000.00, 'CDF'),
(57, 37, 16, 'CHEMISE HOMME (3XL, BLEU CLAIR)', 1, 45.00, 45.00, 'USD'),
(58, 37, 15, 'COUCHES BEBE (, BLANCHE)', 1, 5000.00, 5000.00, 'CDF'),
(59, 38, 17, 'CHAUSETTES', 1, 10000.00, 10000.00, 'CDF'),
(60, 39, 9, 'robe enfants (10, BEIGE)', 1, 120000.00, 120000.00, 'CDF'),
(61, 40, 19, 'CHAUSSURES BEBE (12, NOIR)', 2, 45000.00, 90000.00, 'CDF'),
(62, 41, 16, 'CHEMISE HOMME (3XL, BLEU CLAIR)', 1, 45.00, 45.00, 'USD'),
(63, 42, 11, 'ENSEMBLE DAME (XXL, BEIGE)', 1, 80000.00, 80000.00, 'CDF'),
(64, 42, 10, 'ENSEMBLE GARCON (8-24, BLEU)', 1, 100000.00, 100000.00, 'CDF'),
(65, 42, 14, 'ENSEMBLE HOMME (XXL, BLEU DE NUIT)', 1, 100.00, 100.00, 'USD'),
(66, 42, 12, 'VESTE FERNANDO (54, NOIR)', 1, 350.00, 350.00, 'USD'),
(67, 43, 11, 'ENSEMBLE DAME (XXL, BEIGE)', 2, 80000.00, 160000.00, 'CDF'),
(68, 43, 10, 'ENSEMBLE GARCON (8-24, BLEU)', 2, 100000.00, 200000.00, 'CDF'),
(69, 43, 14, 'ENSEMBLE HOMME (XXL, BLEU DE NUIT)', 1, 100.00, 100.00, 'USD'),
(70, 43, 19, 'CHAUSSURES BEBE (12, NOIR)', 1, 45000.00, 45000.00, 'CDF'),
(71, 43, 17, 'CHAUSETTES', 1, 10000.00, 10000.00, 'CDF'),
(72, 43, 15, 'COUCHES BEBE (, BLANCHE)', 1, 5000.00, 5000.00, 'CDF'),
(73, 43, 16, 'CHEMISE HOMME (3XL, BLEU CLAIR)', 1, 45.00, 45.00, 'USD'),
(74, 44, 8, 'robe enfants (8, BEIGE)', 1, 120000.00, 120000.00, 'CDF'),
(75, 45, 25, 'JUPE FILLE', 1, 10.00, 10.00, 'CDF'),
(76, 46, 25, 'JUPE FILLE', 3, 50000.00, 150000.00, 'CDF'),
(77, 47, 21, 'PENTALON HOMME', 2, 35000.00, 70000.00, 'CDF'),
(78, 47, 18, 'POLO FEMME', 2, 35000.00, 70000.00, 'CDF'),
(79, 47, 17, 'CHAUSETTES', 1, 10000.00, 10000.00, 'CDF'),
(80, 47, 19, 'CHAUSSURES BEBE (12, NOIR)', 1, 45000.00, 45000.00, 'CDF'),
(81, 47, 12, 'VESTE FERNANDO (54, NOIR)', 1, 350.00, 350.00, 'USD'),
(82, 48, 12, 'VESTE FERNANDO (54, NOIR)', 1, 350.00, 350.00, 'USD'),
(83, 49, 12, 'VESTE FERNANDO (54, NOIR)', 1, 350.00, 350.00, 'USD'),
(84, 50, 17, 'CHAUSETTES', 1, 8500.00, 8500.00, 'CDF'),
(85, 50, 28, 'CHAUSSURES SCOLAIRE KIDS G (, NOIR)', 1, 45.00, 45.00, 'USD'),
(86, 50, 19, 'CHAUSSURES BEBE (12, NOIR)', 1, 45000.00, 45000.00, 'CDF'),
(87, 50, 33, 'CHAUSSURES FERMEES DAME (, MELIA)', 1, 55000.00, 55000.00, 'USD'),
(88, 50, 26, 'CHEMISE UNIFORME LM (, BLANCHE)', 1, 45000.00, 45000.00, 'CDF'),
(89, 50, 29, 'CHAUSSURES SCOLAIRE KIDS F (, NOIR)', 1, 50.00, 50.00, 'USD'),
(90, 50, 31, 'DZ SINGLET HOMME (, BLANCHE)', 1, 30000.00, 30000.00, 'CDF'),
(91, 50, 21, 'PENTALON HOMME', 1, 35000.00, 35000.00, 'CDF'),
(92, 50, 30, 'ENSEMBLE JEANS DAME (, BLEU)', 1, 180.00, 180.00, 'USD'),
(93, 50, 27, 'PENTALON UNIFORME (, BLEU DE NUIT)', 1, 65000.00, 65000.00, 'CDF'),
(94, 50, 18, 'POLO FEMME', 1, 35000.00, 35000.00, 'CDF'),
(95, 50, 12, 'VESTE FERNANDO (54, NOIR)', 1, 350.00, 350.00, 'USD'),
(96, 51, 18, 'POLO FEMME', 1, 35000.00, 35000.00, 'CDF'),
(97, 51, 17, 'CHAUSETTES', 1, 10000.00, 10000.00, 'CDF'),
(98, 52, 31, 'DZ SINGLET HOMME (, BLANCHE)', 1, 25000.00, 25000.00, 'CDF'),
(99, 53, 32, 'JUPE PLISSEE DAME', 1, 65000.00, 65000.00, 'CDF'),
(100, 53, 33, 'CHAUSSURES FERMEES DAME (, MELIA)', 2, 55000.00, 110000.00, 'CDF'),
(101, 54, 25, 'JUPE FILLE', 1, 50000.00, 50000.00, 'CDF'),
(102, 54, 24, 'POLO SLIM', 1, 10.00, 10.00, 'CDF'),
(103, 55, 30, 'ENSEMBLE JEANS DAME (, BLEU)', 1, 180.00, 180.00, 'USD'),
(104, 56, 32, 'JUPE PLISSEE DAME', 1, 75000.00, 75000.00, 'CDF'),
(105, 56, 18, 'POLO FEMME', 1, 35000.00, 35000.00, 'CDF'),
(106, 56, 33, 'CHAUSSURES FERMEES DAME (, MELIA)', 1, 55000.00, 55000.00, 'CDF'),
(107, 57, 19, 'CHAUSSURES BEBE (12, NOIR)', 1, 45000.00, 45000.00, 'CDF'),
(108, 58, 28, 'CHAUSSURES SCOLAIRE KIDS G (, NOIR)', 1, 50.00, 50.00, 'USD'),
(109, 59, 28, 'CHAUSSURES SCOLAIRE KIDS G (, NOIR)', 2, 50.00, 100.00, 'USD'),
(110, 59, 33, 'CHAUSSURES FERMEES DAME (, MELIA)', 2, 55000.00, 110000.00, 'CDF'),
(111, 59, 26, 'CHEMISE UNIFORME LM (, BLANCHE)', 1, 45000.00, 45000.00, 'CDF'),
(112, 59, 31, 'DZ SINGLET HOMME (, BLANCHE)', 1, 30000.00, 30000.00, 'CDF'),
(113, 59, 17, 'CHAUSETTES', 1, 10000.00, 10000.00, 'CDF'),
(114, 59, 29, 'CHAUSSURES SCOLAIRE KIDS F (, NOIR)', 1, 50.00, 50.00, 'USD'),
(115, 59, 19, 'CHAUSSURES BEBE (12, NOIR)', 1, 45000.00, 45000.00, 'CDF'),
(116, 59, 27, 'PENTALON UNIFORME (, BLEU DE NUIT)', 2, 65000.00, 130000.00, 'CDF'),
(117, 59, 21, 'PENTALON HOMME', 2, 35000.00, 70000.00, 'CDF'),
(118, 60, 32, 'JUPE PLISSEE DAME', 1, 75000.00, 75000.00, 'CDF'),
(119, 61, 19, 'CHAUSSURES BEBE (12, NOIR)', 1, 45000.00, 45000.00, 'CDF'),
(120, 61, 17, 'CHAUSETTES', 2, 10000.00, 20000.00, 'CDF'),
(121, 62, 33, 'CHAUSSURES FERMEES DAME (, MELIA)', 1, 55000.00, 55000.00, 'CDF'),
(122, 62, 17, 'CHAUSETTES', 2, 10000.00, 20000.00, 'CDF'),
(123, 63, 29, 'CHAUSSURES SCOLAIRE KIDS F (, NOIR)', 2, 50.00, 100.00, 'USD'),
(124, 64, 16, 'CHEMISE HOMME (3XL, BLEU CLAIR)', 3, 45.00, 135.00, 'USD'),
(125, 65, 12, 'VESTE FERNANDO (54, NOIR)', 1, 350.00, 350.00, 'USD'),
(126, 66, 17, 'CHAUSETTES', 1, 10000.00, 10000.00, 'CDF'),
(127, 66, 33, 'CHAUSSURES FERMEES DAME (, MELIA)', 1, 55000.00, 55000.00, 'CDF'),
(128, 67, 32, 'JUPE PLISSEE DAME', 1, 75000.00, 75000.00, 'CDF'),
(129, 68, 18, 'POLO FEMME', 1, 30000.00, 30000.00, 'CDF'),
(130, 69, 34, 'POLO HOMME', 1, 20.00, 20.00, 'CDF'),
(131, 70, 34, 'POLO HOMME', 1, 20.00, 20.00, 'CDF'),
(132, 71, 34, 'POLO HOMME', 1, 20.00, 20.00, 'CDF'),
(133, 72, 34, 'POLO HOMME', 1, 20000.00, 20000.00, 'CDF'),
(134, 73, 32, 'JUPE PLISSEE DAME', 1, 75000.00, 75000.00, 'CDF'),
(135, 74, 17, 'CHAUSETTES', 1, 10000.00, 10000.00, 'CDF'),
(136, 74, 29, 'CHAUSSURES SCOLAIRE KIDS F (, NOIR)', 1, 50.00, 50.00, 'USD'),
(137, 74, 31, 'DZ SINGLET HOMME (, BLANCHE)', 1, 30000.00, 30000.00, 'CDF'),
(138, 74, 28, 'CHAUSSURES SCOLAIRE KIDS G (, NOIR)', 1, 50.00, 50.00, 'USD'),
(139, 74, 16, 'CHEMISE HOMME (3XL, BLEU CLAIR)', 1, 45.00, 45.00, 'USD'),
(140, 74, 26, 'CHEMISE UNIFORME LM (, BLANCHE)', 1, 45000.00, 45000.00, 'CDF'),
(141, 74, 19, 'CHAUSSURES BEBE (12, NOIR)', 1, 45000.00, 45000.00, 'CDF'),
(142, 74, 33, 'CHAUSSURES FERMEES DAME (, MELIA)', 1, 55000.00, 55000.00, 'CDF'),
(143, 75, 32, 'JUPE PLISSEE DAME', 1, 75000.00, 75000.00, 'CDF'),
(144, 76, 32, 'JUPE PLISSEE DAME', 1, 75000.00, 75000.00, 'CDF'),
(145, 77, 29, 'CHAUSSURES SCOLAIRE KIDS F (, NOIR)', 1, 50.00, 50.00, 'USD'),
(146, 77, 31, 'DZ SINGLET HOMME (, BLANCHE)', 1, 30000.00, 30000.00, 'CDF'),
(147, 78, 36, 'ROUGE A LEVRE (, ROUGE)', 3, 5000.00, 15000.00, 'CDF'),
(148, 78, 26, 'CHEMISE UNIFORME LM (, BLANCHE)', 2, 45000.00, 90000.00, 'CDF'),
(149, 78, 29, 'CHAUSSURES SCOLAIRE KIDS F (, NOIR)', 2, 50.00, 100.00, 'USD'),
(150, 79, 34, 'POLO HOMME', 1, 15000.00, 15000.00, 'CDF'),
(151, 80, 34, 'POLO HOMME', 1, 20000.00, 20000.00, 'CDF'),
(152, 81, 13, 'CHAUSSURES HOMME DOUBLE SEMELLES (40, CAFE)', 2, 50.00, 100.00, 'USD'),
(153, 82, 15, 'COUCHES BEBE (, BLANCHE)', 1, 5000.00, 5000.00, 'CDF'),
(154, 83, 15, 'COUCHES BEBE (, BLANCHE)', 1, 5000.00, 5000.00, 'CDF'),
(155, 84, 8, 'robe enfants (8, BEIGE)', 1, 120000.00, 120000.00, 'CDF');

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `app_settings`
--
ALTER TABLE `app_settings`
  ADD PRIMARY KEY (`boutique_id`,`setting_key`);

--
-- Index pour la table `boutiques`
--
ALTER TABLE `boutiques`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_boutiques_code` (`code`);

--
-- Index pour la table `clients`
--
ALTER TABLE `clients`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_clients_boutique_code` (`boutique_id`,`code`),
  ADD KEY `ix_clients_point_vente_id` (`point_vente_id`);

--
-- Index pour la table `clotures_journalieres`
--
ALTER TABLE `clotures_journalieres`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_cloture_btq_date_point` (`boutique_id`,`date_jour`,`point_vente_id`),
  ADD KEY `ix_cloture_point` (`point_vente_id`),
  ADD KEY `ix_cloture_user` (`cloture_par_user_id`);

--
-- Index pour la table `creances`
--
ALTER TABLE `creances`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_vente` (`vente_id`),
  ADD KEY `client_id` (`client_id`);

--
-- Index pour la table `creance_reglements`
--
ALTER TABLE `creance_reglements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ix_cr_creance` (`creance_id`),
  ADD KEY `ix_cr_date` (`date_heure`),
  ADD KEY `fk_cr_user` (`utilisateur_id`);

--
-- Index pour la table `depenses_jour`
--
ALTER TABLE `depenses_jour`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ix_dep_date_pv` (`date_jour`,`point_vente_id`),
  ADD KEY `fk_dep_pv` (`point_vente_id`),
  ADD KEY `fk_dep_user` (`utilisateur_id`);

--
-- Index pour la table `mouvements`
--
ALTER TABLE `mouvements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `produit_id` (`produit_id`),
  ADD KEY `point_vente_id` (`point_vente_id`),
  ADD KEY `ix_mouv_user` (`utilisateur_id`);

--
-- Index pour la table `notifications_admin`
--
ALTER TABLE `notifications_admin`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ix_notif_btq_lu` (`boutique_id`,`lu`,`created_at`),
  ADD KEY `ix_notif_created` (`created_at`);

--
-- Index pour la table `points_vente`
--
ALTER TABLE `points_vente`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_pv_boutique_code` (`boutique_id`,`code`);

--
-- Index pour la table `points_vente_machines`
--
ALTER TABLE `points_vente_machines`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_pvm_boutique_machine` (`boutique_id`,`machine_key`),
  ADD KEY `ix_pvm_point` (`point_vente_id`);

--
-- Index pour la table `points_vente_stock`
--
ALTER TABLE `points_vente_stock`
  ADD PRIMARY KEY (`point_vente_id`,`produit_id`),
  ADD KEY `fk_pvs_prod` (`produit_id`);

--
-- Index pour la table `produits`
--
ALTER TABLE `produits`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_prod_boutique_code` (`boutique_id`,`code`),
  ADD UNIQUE KEY `uq_prod_boutique_pv_code` (`boutique_id`,`point_vente_id`,`code`),
  ADD KEY `ix_produits_point_vente_id` (`point_vente_id`);

--
-- Index pour la table `utilisateurs`
--
ALTER TABLE `utilisateurs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_util_boutique_login` (`boutique_id`,`login`),
  ADD KEY `ix_util_point` (`point_vente_id`);

--
-- Index pour la table `ventes`
--
ALTER TABLE `ventes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_ventes_boutique_facture` (`boutique_id`,`numero_facture`),
  ADD KEY `client_id` (`client_id`),
  ADD KEY `point_vente_id` (`point_vente_id`);

--
-- Index pour la table `vente_lignes`
--
ALTER TABLE `vente_lignes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `vente_id` (`vente_id`),
  ADD KEY `produit_id` (`produit_id`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `boutiques`
--
ALTER TABLE `boutiques`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT pour la table `clients`
--
ALTER TABLE `clients`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT pour la table `clotures_journalieres`
--
ALTER TABLE `clotures_journalieres`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT pour la table `creances`
--
ALTER TABLE `creances`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT pour la table `creance_reglements`
--
ALTER TABLE `creance_reglements`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT pour la table `depenses_jour`
--
ALTER TABLE `depenses_jour`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT pour la table `mouvements`
--
ALTER TABLE `mouvements`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=194;

--
-- AUTO_INCREMENT pour la table `notifications_admin`
--
ALTER TABLE `notifications_admin`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT pour la table `points_vente`
--
ALTER TABLE `points_vente`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT pour la table `points_vente_machines`
--
ALTER TABLE `points_vente_machines`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT pour la table `produits`
--
ALTER TABLE `produits`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=37;

--
-- AUTO_INCREMENT pour la table `utilisateurs`
--
ALTER TABLE `utilisateurs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT pour la table `ventes`
--
ALTER TABLE `ventes`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=85;

--
-- AUTO_INCREMENT pour la table `vente_lignes`
--
ALTER TABLE `vente_lignes`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=156;

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `app_settings`
--
ALTER TABLE `app_settings`
  ADD CONSTRAINT `fk_app_settings_boutique` FOREIGN KEY (`boutique_id`) REFERENCES `boutiques` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `clients`
--
ALTER TABLE `clients`
  ADD CONSTRAINT `fk_clients_boutique_ensure` FOREIGN KEY (`boutique_id`) REFERENCES `boutiques` (`id`);

--
-- Contraintes pour la table `clotures_journalieres`
--
ALTER TABLE `clotures_journalieres`
  ADD CONSTRAINT `fk_cloture_point` FOREIGN KEY (`point_vente_id`) REFERENCES `points_vente` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_cloture_user` FOREIGN KEY (`cloture_par_user_id`) REFERENCES `utilisateurs` (`id`) ON DELETE SET NULL;

--
-- Contraintes pour la table `creances`
--
ALTER TABLE `creances`
  ADD CONSTRAINT `creances_ibfk_1` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `creances_ibfk_2` FOREIGN KEY (`vente_id`) REFERENCES `ventes` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `creance_reglements`
--
ALTER TABLE `creance_reglements`
  ADD CONSTRAINT `fk_cr_creance` FOREIGN KEY (`creance_id`) REFERENCES `creances` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_cr_user` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateurs` (`id`) ON DELETE SET NULL;

--
-- Contraintes pour la table `depenses_jour`
--
ALTER TABLE `depenses_jour`
  ADD CONSTRAINT `fk_dep_pv` FOREIGN KEY (`point_vente_id`) REFERENCES `points_vente` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_dep_user` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateurs` (`id`) ON DELETE SET NULL;

--
-- Contraintes pour la table `mouvements`
--
ALTER TABLE `mouvements`
  ADD CONSTRAINT `fk_mouv_utilisateur` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateurs` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `mouvements_ibfk_1` FOREIGN KEY (`produit_id`) REFERENCES `produits` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `mouvements_ibfk_2` FOREIGN KEY (`point_vente_id`) REFERENCES `points_vente` (`id`);

--
-- Contraintes pour la table `points_vente`
--
ALTER TABLE `points_vente`
  ADD CONSTRAINT `fk_points_vente_boutique_ensure` FOREIGN KEY (`boutique_id`) REFERENCES `boutiques` (`id`);

--
-- Contraintes pour la table `points_vente_machines`
--
ALTER TABLE `points_vente_machines`
  ADD CONSTRAINT `fk_pvm_point` FOREIGN KEY (`point_vente_id`) REFERENCES `points_vente` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `points_vente_stock`
--
ALTER TABLE `points_vente_stock`
  ADD CONSTRAINT `fk_pvs_prod` FOREIGN KEY (`produit_id`) REFERENCES `produits` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_pvs_pv` FOREIGN KEY (`point_vente_id`) REFERENCES `points_vente` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `produits`
--
ALTER TABLE `produits`
  ADD CONSTRAINT `fk_produits_boutique_ensure` FOREIGN KEY (`boutique_id`) REFERENCES `boutiques` (`id`);

--
-- Contraintes pour la table `utilisateurs`
--
ALTER TABLE `utilisateurs`
  ADD CONSTRAINT `fk_util_boutique_ensure` FOREIGN KEY (`boutique_id`) REFERENCES `boutiques` (`id`),
  ADD CONSTRAINT `fk_util_pv_ensure` FOREIGN KEY (`point_vente_id`) REFERENCES `points_vente` (`id`) ON DELETE SET NULL;

--
-- Contraintes pour la table `ventes`
--
ALTER TABLE `ventes`
  ADD CONSTRAINT `ventes_ibfk_1` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `ventes_ibfk_2` FOREIGN KEY (`point_vente_id`) REFERENCES `points_vente` (`id`);

--
-- Contraintes pour la table `vente_lignes`
--
ALTER TABLE `vente_lignes`
  ADD CONSTRAINT `vente_lignes_ibfk_1` FOREIGN KEY (`vente_id`) REFERENCES `ventes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `vente_lignes_ibfk_2` FOREIGN KEY (`produit_id`) REFERENCES `produits` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
