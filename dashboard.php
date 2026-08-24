<?php
/**
 * 振り返り一覧画面（トップ）
 *
 * 全員の投稿を新着順に一覧表示する。
 * コメント数はcommentsテーブルを件数集計（COUNT）して一緒に取得する。
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

require_login(); // 未ログインならlogin.phpへリダイレクト

$pdo = get_pdo();

// 投稿一覧を新着順に取得。LEFT JOINで投稿者名、サブクエリでコメント数を一緒に取得する。
$stmt = $pdo->query(
    'SELECT
        posts.id,
        posts.content,
        posts.image_path,
        posts.created_at,
        users.name AS author_name,
        (SELECT COUNT(*) FROM comments WHERE comments.post_id = posts.id) AS comment_count
     FROM posts
     JOIN users ON users.id = posts.user_id
     ORDER BY posts.created_at DESC'
);
$posts = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>振り返り一覧 | カツフリ</title>
</head>
<body>
    <h1>カツフリ</h1>
    <p><?= h($_SESSION['user_name']) ?>さん（<?= h($_SESSION['user_role']) ?>）</p>

    <p>
        <a href="post_new.php">＋ 振り返りを投稿する</a>
        ｜ <a href="mypage.php">マイページ</a>
    </p>

    <?php if (empty($posts)): ?>
        <p>まだ投稿がありません。最初の振り返りを投稿してみましょう。</p>
    <?php else: ?>
        <?php foreach ($posts as $post): ?>
            <div style="border: 1px solid #ccc; padding: 10px; margin-bottom: 12px;">
                <p>
                    <strong><?= h($post['author_name']) ?></strong>
                    <small><?= h($post['created_at']) ?></small>
                </p>

                <?php if ($post['image_path']): ?>
                    <p><img src="<?= h($post['image_path']) ?>" alt="投稿画像" style="max-width: 200px;"></p>
                <?php endif; ?>

                <p><?= nl2br(h($post['content'])) ?></p>

                <p><a href="post_detail.php?id=<?= (int) $post['id'] ?>">コメント <?= (int) $post['comment_count'] ?>件</a></p>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

    <form method="post" action="logout.php">
        <button type="submit">ログアウト</button>
    </form>
</body>
</html>
