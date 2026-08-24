<?php
/**
 * マイページ
 *
 * ログイン中ユーザー自身のプロフィールと、自分が投稿した振り返り一覧を表示する。
 * 一覧画面（dashboard.php）とほぼ同じ作りだが、WHERE user_id = :user_id で
 * 「自分の投稿だけ」に絞り込む点が異なる。
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

require_login(); // 未ログインならlogin.phpへリダイレクト

$pdo = get_pdo();

// ログイン中ユーザー自身の投稿だけを新着順で取得
$stmt = $pdo->prepare(
    'SELECT
        posts.id,
        posts.content,
        posts.image_path,
        posts.created_at,
        (SELECT COUNT(*) FROM comments WHERE comments.post_id = posts.id) AS comment_count
     FROM posts
     WHERE posts.user_id = :user_id
     ORDER BY posts.created_at DESC'
);
$stmt->execute(['user_id' => current_user_id()]);
$posts = $stmt->fetchAll();

$post_count = count($posts);
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>マイページ | カツフリ</title>
</head>
<body>
    <p><a href="dashboard.php">← 一覧へ戻る</a></p>
    <h1>マイページ</h1>

    <p>
        <strong><?= h($_SESSION['user_name']) ?></strong>
        （<?= h($_SESSION['user_role']) ?>）
    </p>
    <p>投稿数：<?= $post_count ?>件</p>

    <h2>自分の投稿一覧</h2>

    <?php if (empty($posts)): ?>
        <p>まだ投稿がありません。</p>
        <p><a href="post_new.php">＋ 振り返りを投稿する</a></p>
    <?php else: ?>
        <?php foreach ($posts as $post): ?>
            <div style="border: 1px solid #ccc; padding: 10px; margin-bottom: 12px;">
                <p><small><?= h($post['created_at']) ?></small></p>

                <?php if ($post['image_path']): ?>
                    <p><img src="<?= h($post['image_path']) ?>" alt="投稿画像" style="max-width: 200px;"></p>
                <?php endif; ?>

                <p><?= nl2br(h($post['content'])) ?></p>

                <p><a href="post_detail.php?id=<?= (int) $post['id'] ?>">コメント <?= (int) $post['comment_count'] ?>件</a></p>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>
