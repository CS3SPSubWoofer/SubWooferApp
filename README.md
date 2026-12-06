# SubWooferApp

## Playlist comments and likes

Existing databases need the additive schema in `playlist_feedback_migration.sql`.
Fresh database imports already include these tables in `subwoofer.sql`. Signed-in
users can post comments and heart/un-heart playlists; visitors can read feedback
but must log in to interact.