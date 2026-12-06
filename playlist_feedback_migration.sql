CREATE TABLE IF NOT EXISTS `playlist_comments` (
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

CREATE TABLE IF NOT EXISTS `playlist_likes` (
  `listid` int(11) NOT NULL,
  `uid` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`listid`,`uid`),
  KEY `idx_playlist_likes_uid` (`uid`),
  CONSTRAINT `fk_playlist_likes_playlist` FOREIGN KEY (`listid`) REFERENCES `playlist` (`listid`) ON DELETE CASCADE,
  CONSTRAINT `fk_playlist_likes_user` FOREIGN KEY (`uid`) REFERENCES `users` (`uid`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `user_notifications` (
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
