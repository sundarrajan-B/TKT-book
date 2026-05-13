<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: index.php'); exit; }

$movie_id = (int)$_POST['movie_id'];
$rating   = (int)$_POST['rating'];
$text     = trim($_POST['review_text'] ?? '');
$uid      = $_SESSION['user_id'];

if ($movie_id && $rating >= 1 && $rating <= 5) {
    // upsert
    $check = db()->prepare("SELECT id FROM reviews WHERE user_id=? AND movie_id=?");
    $check->execute([$uid, $movie_id]);
    if ($check->fetch()) {
        $upd = db()->prepare("UPDATE reviews SET rating=?, review_text=? WHERE user_id=? AND movie_id=?");
        $upd->execute([$rating, $text, $uid, $movie_id]);
    } else {
        $ins = db()->prepare("INSERT INTO reviews (user_id,movie_id,rating,review_text) VALUES(?,?,?,?)");
        $ins->execute([$uid, $movie_id, $rating, $text]);
    }
    // update avg rating
    $avg = db()->prepare("SELECT AVG(rating)*2 FROM reviews WHERE movie_id=?");
    $avg->execute([$movie_id]);
    $new_rating = round((float)$avg->fetchColumn(), 1);
    db()->prepare("UPDATE movies SET rating=? WHERE id=?")->execute([$new_rating, $movie_id]);
}
header('Location: movie.php?id=' . $movie_id . '#reviews');
exit;
?>
