-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: Oct 14, 2025 at 08:16 AM
-- Server version: 9.1.0
-- PHP Version: 8.3.14

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `projetbts`
--

-- --------------------------------------------------------

--
-- Table structure for table `consommations`
--

DROP TABLE IF EXISTS `consommations`;
CREATE TABLE IF NOT EXISTS `consommations` (
  `id` int NOT NULL AUTO_INCREMENT,
  `machine_id` int NOT NULL,
  `type_consommation` enum('electricite','eau','gaz','autre') NOT NULL,
  `quantite_consommee` decimal(10,2) NOT NULL,
  `unite` varchar(20) NOT NULL,
  `date_consommation` date NOT NULL,
  PRIMARY KEY (`id`),
  KEY `machine_id` (`machine_id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `employes`
--

DROP TABLE IF EXISTS `employes`;
CREATE TABLE IF NOT EXISTS `employes` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nom` varchar(50) NOT NULL,
  `prenom` varchar(50) NOT NULL,
  `poste` varchar(100) DEFAULT NULL,
  `usine_id` int DEFAULT NULL,
  `salaire` decimal(10,2) DEFAULT NULL,
  `date_embauche` date DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `usine_id` (`usine_id`)
) ENGINE=MyISAM AUTO_INCREMENT=135 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `employes`
--

INSERT INTO `employes` (`id`, `nom`, `prenom`, `poste`, `usine_id`, `salaire`, `date_embauche`) VALUES
(101, 'Dupont', 'Jean', 'Ouvrier', 1, 2000.00, '2023-01-10'),
(102, 'Martin', 'Sophie', 'Technicienne', 2, 2200.00, '2023-02-15'),
(103, 'Durand', 'Paul', 'Chef d\'équipe', 1, 2500.00, '2022-11-20'),
(104, 'Bernard', 'Claire', 'RH', 3, 2300.00, '2023-03-01'),
(105, 'Petit', 'Luc', 'Ouvrier', 2, 2000.00, '2023-01-18'),
(106, 'Robert', 'Julie', 'Comptable', 1, 2100.00, '2022-12-05'),
(107, 'Richard', 'Pierre', 'Technicien', 3, 2200.00, '2023-01-25'),
(108, 'Garcia', 'Laura', 'Ouvrière', 2, 2000.00, '2023-02-10'),
(109, 'Smith', 'Matt', 'Ingénieur', 1, 2700.00, '2022-10-12'),
(110, 'Obama', 'Barack', 'Consultant', 3, 3500.00, '2023-01-30'),
(111, 'Curie', 'Marie', 'Scientifique', 1, 4000.00, '2023-03-05'),
(112, 'Einstein', 'Albert', 'Chercheur', 3, 4200.00, '2023-01-12'),
(113, 'Zidane', 'Zinedine', 'Coach', 2, 3200.00, '2023-02-25'),
(114, 'Mbappé', 'Kylian', 'Ambassadeur', 1, 3100.00, '2023-03-10'),
(115, 'Mercier', 'Camille', 'Ouvrière', 2, 2000.00, '2023-01-22'),
(116, 'Faure', 'Nicolas', 'Technicien', 3, 2200.00, '2023-02-18'),
(117, 'Lefevre', 'Emma', 'RH', 1, 2300.00, '2023-03-15'),
(118, 'Moreau', 'Lucas', 'Ouvrier', 2, 2000.00, '2023-01-28'),
(119, 'Girard', 'Chloé', 'Comptable', 3, 2100.00, '2023-02-12'),
(120, 'Roux', 'Hugo', 'Ouvrier', 1, 2000.00, '2023-03-20'),
(121, 'Blanc', 'Alice', 'Technicienne', 2, 2200.00, '2023-01-30'),
(122, 'Henry', 'Thierry', 'Chef d\'équipe', 3, 2500.00, '2023-02-22'),
(123, 'Parker', 'Tony', 'Ambassadeur', 1, 3100.00, '2023-03-25'),
(124, 'Bardot', 'Brigitte', 'Communication', 2, 2600.00, '2023-01-15'),
(125, 'Delon', 'Alain', 'Consultant', 3, 3500.00, '2023-02-28'),
(126, 'Besson', 'Luc', 'Innovation', 1, 5000.00, '2023-03-30'),
(127, 'Hallyday', 'Johnny', 'Ambiance', 2, 2800.00, '2023-01-12'),
(128, 'Gainsbourg', 'Serge', 'Créatif', 3, 2700.00, '2023-02-05'),
(129, 'Bourdon', 'Didier', 'Ouvrier', 1, 2000.00, '2023-03-12'),
(130, 'Lamy', 'Alexandra', 'Technicienne', 2, 2200.00, '2023-01-18'),
(131, 'Sy', 'Omar', 'RH', 3, 2300.00, '2023-02-15'),
(132, 'Cotillard', 'Marion', 'Comptable', 1, 2100.00, '2023-03-18'),
(133, 'Deneuve', 'Catherine', 'Communication', 3, 2600.00, '2023-02-20'),
(134, 'Benzema', 'Karim', 'Ambassadeur', 1, 3100.00, '2023-03-28');

-- --------------------------------------------------------

--
-- Table structure for table `machines`
--

DROP TABLE IF EXISTS `machines`;
CREATE TABLE IF NOT EXISTS `machines` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nom` varchar(100) NOT NULL,
  `type` varchar(50) DEFAULT NULL,
  `usine_id` int NOT NULL,
  `produit` varchar(100) NOT NULL,
  `type_consommation` enum('electricite','eau','gaz','autre') NOT NULL,
  `quantite_consommee_heure` decimal(10,2) NOT NULL,
  `unite_consommee` varchar(20) NOT NULL,
  `quantite_produite_heure` decimal(10,2) NOT NULL,
  `unite_produite` varchar(20) NOT NULL,
  `statut` enum('active','maintenance','arret') DEFAULT 'active',
  `date_installation` date DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `usine_id` (`usine_id`)
) ENGINE=MyISAM AUTO_INCREMENT=34 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `machines`
--

INSERT INTO `machines` (`id`, `nom`, `type`, `usine_id`, `produit`, `type_consommation`, `quantite_consommee_heure`, `unite_consommee`, `quantite_produite_heure`, `unite_produite`, `statut`, `date_installation`) VALUES
(1, 'Découpeur de saumons', 'Découpe des saumons entier en tranches de saumons', 1, 'Saumons découpés', '', 50.00, 'Saumons', 1000.00, 'saumons découpés', 'active', '2025-09-15'),
(2, 'Mise en paquet des saumons découpés', 'une Machine qui selle sous vide les saumons découp', 1, 'Saumon en paquet', '', 1000.00, 'saumon découpés', 1000.00, 'paquet', 'arret', '2025-09-15'),
(3, 'découpeur d\'arbres', 'découpeurs', 2, 'Papier', '', 10.00, 'Arbres', 100.00, 'Feuilles', 'maintenance', '2025-09-16'),
(4, 'Laveuse de filets', 'Lavage industriel', 1, 'Filets lavés', 'eau', 0.80, 'm3', 800.00, 'filets', 'active', '2025-09-05'),
(5, 'Sécheuse industrielle S-200', 'Sécheuse', 2, 'Filets séchés', 'electricite', 25.00, 'kWh', 750.00, 'filets', 'active', '2025-09-06'),
(6, 'Soudeuse automatique SA-7', 'Soudure', 1, 'Coutures soudées', 'electricite', 12.50, 'kWh', 1200.00, 'unités', 'active', '2025-09-08'),
(7, 'Étiqueteuse E-45', 'Étiquetage', 2, 'Paquets étiquetés', 'electricite', 3.50, 'kWh', 2000.00, 'paquets', 'active', '2025-09-10'),
(8, 'Convoyeur principal C-1', 'Convoyeur', 1, 'Transport interne', 'electricite', 8.00, 'kWh', 3000.00, 'pièces', 'active', '2025-09-03'),
(9, 'Robot d\'assemblage A1', 'Robotique', 2, 'Assemblages', 'electricite', 30.00, 'kWh', 600.00, 'ensembles', 'maintenance', '2025-09-12'),
(10, 'Presse hydraulique 200T', 'Presse', 1, 'Pièces formées', 'autre', 45.00, 'L/h', 150.00, 'pièces', 'active', '2025-09-02'),
(11, 'Four de cuisson F-300', 'Four industriel', 2, 'Produits cuits', 'gaz', 60.00, 'm3', 400.00, 'lots', 'active', '2025-09-07'),
(12, 'Trieuse optique T-9', 'Contrôle qualité', 1, 'Pièces triées', 'electricite', 5.00, 'kWh', 1800.00, 'unités', 'active', '2025-09-11'),
(13, 'Station de palettisation P-2', 'Palettisation', 2, 'Palettes prêtes', 'electricite', 10.00, 'kWh', 120.00, 'palettes', 'active', '2025-09-09'),
(14, 'Laveuse de filets', 'Lavage industriel', 1, 'Filets lavés', 'eau', 0.80, 'm3', 800.00, 'filets', 'active', '2025-09-05'),
(15, 'Sécheuse industrielle S-200', 'Sécheuse', 2, 'Filets séchés', 'electricite', 25.00, 'kWh', 750.00, 'filets', 'active', '2025-09-06'),
(16, 'Soudeuse automatique SA-7', 'Soudure', 1, 'Coutures soudées', 'electricite', 12.50, 'kWh', 1200.00, 'unités', 'active', '2025-09-08'),
(17, 'Étiqueteuse E-45', 'Étiquetage', 2, 'Paquets étiquetés', 'electricite', 3.50, 'kWh', 2000.00, 'paquets', 'active', '2025-09-10'),
(18, 'Convoyeur principal C-1', 'Convoyeur', 1, 'Transport interne', 'electricite', 8.00, 'kWh', 3000.00, 'pièces', 'active', '2025-09-03'),
(19, 'Robot d\'assemblage A1', 'Robotique', 2, 'Assemblages', 'electricite', 30.00, 'kWh', 600.00, 'ensembles', 'maintenance', '2025-09-12'),
(20, 'Presse hydraulique 200T', 'Presse', 1, 'Pièces formées', 'autre', 45.00, 'L/h', 150.00, 'pièces', 'active', '2025-09-02'),
(21, 'Four de cuisson F-300', 'Four industriel', 2, 'Produits cuits', 'gaz', 60.00, 'm3', 400.00, 'lots', 'active', '2025-09-07'),
(22, 'Trieuse optique T-9', 'Contrôle qualité', 1, 'Pièces triées', 'electricite', 5.00, 'kWh', 1800.00, 'unités', 'active', '2025-09-11'),
(23, 'Station de palettisation P-2', 'Palettisation', 2, 'Palettes prêtes', 'electricite', 10.00, 'kWh', 120.00, 'palettes', 'active', '2025-09-09'),
(24, 'Laveuse de filets', 'Lavage industriel', 1, 'Filets lavés', 'eau', 0.80, 'm3', 800.00, 'filets', 'active', '2025-09-05'),
(25, 'Sécheuse industrielle S-200', 'Sécheuse', 2, 'Filets séchés', 'electricite', 25.00, 'kWh', 750.00, 'filets', 'active', '2025-09-06'),
(26, 'Soudeuse automatique SA-7', 'Soudure', 1, 'Coutures soudées', 'electricite', 12.50, 'kWh', 1200.00, 'unités', 'active', '2025-09-08'),
(27, 'Étiqueteuse E-45', 'Étiquetage', 2, 'Paquets étiquetés', 'electricite', 3.50, 'kWh', 2000.00, 'paquets', 'active', '2025-09-10'),
(28, 'Convoyeur principal C-1', 'Convoyeur', 1, 'Transport interne', 'electricite', 8.00, 'kWh', 3000.00, 'pièces', 'active', '2025-09-03'),
(29, 'Robot d\'assemblage A1', 'Robotique', 2, 'Assemblages', 'electricite', 30.00, 'kWh', 600.00, 'ensembles', 'maintenance', '2025-09-12'),
(30, 'Presse hydraulique 200T', 'Presse', 1, 'Pièces formées', 'autre', 45.00, 'L/h', 150.00, 'pièces', 'active', '2025-09-02'),
(31, 'Four de cuisson F-300', 'Four industriel', 2, 'Produits cuits', 'gaz', 60.00, 'm3', 400.00, 'lots', 'active', '2025-09-07'),
(32, 'Trieuse optique T-9', 'Contrôle qualité', 1, 'Pièces triées', 'electricite', 5.00, 'kWh', 1800.00, 'unités', 'active', '2025-09-11'),
(33, 'Station de palettisation P-2', 'Palettisation', 2, 'Palettes prêtes', 'electricite', 10.00, 'kWh', 120.00, 'palettes', 'active', '2025-09-09');

-- --------------------------------------------------------

--
-- Table structure for table `productions`
--

DROP TABLE IF EXISTS `productions`;
CREATE TABLE IF NOT EXISTS `productions` (
  `id` int NOT NULL AUTO_INCREMENT,
  `machine_id` int NOT NULL,
  `quantite_produite` int NOT NULL,
  `unite` varchar(20) DEFAULT 'unités',
  `date_production` date NOT NULL,
  PRIMARY KEY (`id`),
  KEY `machine_id` (`machine_id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `usines`
--

DROP TABLE IF EXISTS `usines`;
CREATE TABLE IF NOT EXISTS `usines` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nom` varchar(100) NOT NULL,
  `adresse` text,
  `ville` varchar(50) DEFAULT NULL,
  `pays` varchar(50) DEFAULT NULL,
  `date_creation` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `usines`
--

INSERT INTO `usines` (`id`, `nom`, `adresse`, `ville`, `pays`, `date_creation`) VALUES
(1, 'Monet', '9 rue Gabriel Peri', 'Argenteuil', 'France', '2025-09-04 13:25:33'),
(2, 'St Laurent', '36 rue du Général Leclerc', 'Rambouillet', 'France', '2025-09-04 13:26:47'),
(3, 'Davinci', '123 rue du fleuve', 'Florence', 'Italie', '2025-09-16 09:13:08');

-- --------------------------------------------------------

--
-- Table structure for table `utilisateurs`
--

DROP TABLE IF EXISTS `utilisateurs`;
CREATE TABLE IF NOT EXISTS `utilisateurs` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nom` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `mot_de_passe` varchar(255) NOT NULL,
  `niveau_acces` enum('admin','manager','operateur') DEFAULT 'operateur',
  `date_creation` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=MyISAM AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `utilisateurs`
--

INSERT INTO `utilisateurs` (`id`, `nom`, `email`, `mot_de_passe`, `niveau_acces`, `date_creation`) VALUES
(1, 'Admin', 'admin@usine.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', '2025-09-04 13:16:42'),
(2, 'Manager', 'manager@usine.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'manager', '2025-09-04 13:16:42'),
(3, 'Operateur', 'operateur@usine.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'operateur', '2025-09-04 13:16:42');
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
