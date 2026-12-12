# SubWooferApp

## Playlist feedback, sharing, and notifications

Existing databases need the additive schema in `playlist_feedback_migration.sql`.
Fresh database imports already include the schema in `subwoofer.sql`. Signed-in
users can post comments, heart/un-heart playlists, and share view-only playlist
links with another username. The notification bell tracks shares, comments, and
new likes; users can open alerts from their notifications page.

## Database runtime configuration

Set `SUBWOOFER_DB_USER` and `SUBWOOFER_DB_PASSWORD` in the PHP process environment.
`SUBWOOFER_DB_HOST` defaults to `127.0.0.1`, and `SUBWOOFER_DB_NAME` defaults to
`subwoofer`. The application rejects the `root` database username. Do not put
credentials in PHP files or publicly served configuration files. Use a dedicated
database account with only the `SELECT`, `INSERT`, `UPDATE`, and `DELETE`
privileges needed by the application; run schema imports and migrations
separately with an administrative account. For MariaDB/MySQL, provision the
account separately (replace the password placeholder with a strong secret):

```sql
CREATE USER 'subwoofer_app'@'127.0.0.1' IDENTIFIED BY '<strong-secret>';
GRANT SELECT, INSERT, UPDATE, DELETE ON subwoofer.* TO 'subwoofer_app'@'127.0.0.1';
```