# SubWooferApp

## Playlist feedback, sharing, and notifications

Existing databases need the additive schema in `playlist_feedback_migration.sql`.
Fresh database imports already include the schema in `subwoofer.sql`. Signed-in
users can post comments, heart/un-heart playlists, and share view-only playlist
links with another username. The notification bell tracks shares, comments, and
new likes; users can open alerts from their notifications page.