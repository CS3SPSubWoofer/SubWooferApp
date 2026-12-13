-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 30, 2026 at 05:00 PM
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
-- Database: `subwoofer`
--

-- --------------------------------------------------------

--
-- Table structure for table `playlist`
--

CREATE TABLE `playlist` (
  `listid` int(11) NOT NULL,
  `uid` int(11) NOT NULL,
  `listname` varchar(256) NOT NULL,
  `songamount` int(11) NOT NULL DEFAULT 0,
  `description` longtext NOT NULL,
  `img` varchar(255) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `playlist`
--

INSERT INTO `playlist` (`listid`, `uid`, `listname`, `songamount`, `description`, `img`) VALUES
(1, 1, 'six seven', 1, 'adwadwadwadada', '1796054306.'),
(2, 1, 'gvygyvy', 1, 'gvygvygv', '1796054372.');

-- --------------------------------------------------------

--
-- Table structure for table `songs`
--

CREATE TABLE `songs` (
  `songname` text NOT NULL,
  `songlink` longtext NOT NULL,
  `listid` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `songs`
--

INSERT INTO `songs` (`songname`, `songlink`, `listid`) VALUES
('meow', 'adadwadadda', 1),
('ygv yyv', 'h yvygv', 2);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `uid` int(11) NOT NULL,
  `username` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` text NOT NULL,
  `is_admin` tinyint(1) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`uid`, `username`, `email`, `password`, `is_admin`) VALUES
(1, 'Lucky', 'lucky@gmail.com', '$2y$10$hdlTUb1QhFBLPlFdwmXp5OwFHFjXR3inn1D1NeugrIR9DHX0jPNYq', 1);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `playlist`
--
ALTER TABLE `playlist`
  ADD PRIMARY KEY (`listid`),
  ADD KEY `fk_uid` (`uid`);

--
-- Indexes for table `songs`
--
ALTER TABLE `songs`
  ADD KEY `fk_listid` (`listid`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`uid`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `playlist`
--
ALTER TABLE `playlist`
  MODIFY `listid` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `uid` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `playlist`
--
ALTER TABLE `playlist`
  ADD CONSTRAINT `fk_uid` FOREIGN KEY (`uid`) REFERENCES `users` (`uid`);

--
-- Constraints for table `songs`
--
ALTER TABLE `songs`
  ADD CONSTRAINT `fk_listid` FOREIGN KEY (`listid`) REFERENCES `playlist` (`listid`);

--
-- Table structure for table `playlist_comments`
--

CREATE TABLE `playlist_comments` (
  `comment_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `listid` int(11) NOT NULL,
  `uid` int(11) NOT NULL,
  `comment_text` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`comment_id`),
  KEY `idx_playlist_comments_listid_created` (`listid`,`created_at`),
  KEY `idx_playlist_comments_uid` (`uid`),
  CONSTRAINT `fk_playlist_comments_playlist` FOREIGN KEY (`listid`) REFERENCES `playlist` (`listid`) ON DELETE CASCADE,
  CONSTRAINT `fk_playlist_comments_user` FOREIGN KEY (`uid`) REFERENCES `users` (`uid`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Table structure for table `playlist_likes`
--

CREATE TABLE `playlist_likes` (
  `listid` int(11) NOT NULL,
  `uid` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`listid`,`uid`),
  KEY `idx_playlist_likes_uid` (`uid`),
  CONSTRAINT `fk_playlist_likes_playlist` FOREIGN KEY (`listid`) REFERENCES `playlist` (`listid`) ON DELETE CASCADE,
  CONSTRAINT `fk_playlist_likes_user` FOREIGN KEY (`uid`) REFERENCES `users` (`uid`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Table structure for table `user_notifications`
--

CREATE TABLE `user_notifications` (
  `notification_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `recipient_uid` int(11) NOT NULL,
  `actor_uid` int(11) NOT NULL,
  `listid` int(11) NOT NULL,
  `event_type` enum('share','comment','like') NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`notification_id`),
  KEY `idx_user_notifications_recipient_read_created` (`recipient_uid`,`is_read`,`created_at`),
  KEY `idx_user_notifications_actor` (`actor_uid`),
  KEY `idx_user_notifications_playlist` (`listid`),
  CONSTRAINT `fk_user_notifications_recipient` FOREIGN KEY (`recipient_uid`) REFERENCES `users` (`uid`) ON DELETE CASCADE,
  CONSTRAINT `fk_user_notifications_actor` FOREIGN KEY (`actor_uid`) REFERENCES `users` (`uid`) ON DELETE CASCADE,
  CONSTRAINT `fk_user_notifications_playlist` FOREIGN KEY (`listid`) REFERENCES `playlist` (`listid`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
