<?php
/**
 * 投稿詳細画面
 *
 * 【このページの役割】
 * 1. URLパラメータ（?id=）で指定された投稿1件を表示する
 * 2. その投稿へのコメント一覧を表示する
 * 3. コメント投稿フォームを表示し、送信されたらcommentsテーブルへ保存する
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

require_login(); // 未ログインならlogin.phpへリダイレクト

$pdo = get_pdo();

// ---- URLパラメータのidを検証する ----
// intval()で確実に整数化する（不正な文字列をそのままSQLに渡さないため）
$post_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($post_id <= 0) {
    http_response_code(400);
    exit('不正なリクエストです。');
}

$errors = [];

// ---- コメント投稿処理 ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $comment_content = trim($_POST['comment_content'] ?? '');

    if ($comment_content === '') {
        $errors[] = 'コメント内容を入力してください。';
    } else {
        $stmt = $pdo->prepare(
            'INSERT INTO comments (post_id, user_id, content) VALUES (:post_id, :user_id, :content)'
        );
        $stmt->execute([
            'post_id' => $post_id,
            'user_id' => current_user_id(),
            'content' => $comment_content,
        ]);

        // 二重投稿防止のため、処理後は同じURLへリダイレクトする（PRGパターン）
        header('Location: post_detail.php?id=' . $post_id);
        exit;
    }
}

// ---- 投稿本体を取得 ----
$stmt = $pdo->prepare(
    'SELECT posts.id, posts.content, posts.image_path, posts.created_at, users.name AS author_name
     FROM posts
     JOIN users ON users.id = posts.user_id
     WHERE posts.id = :id'
);
$stmt->execute(['id' => $post_id]);
$post = $stmt->fetch();

if (!$post) {
    http_response_code(404);
    exit('投稿が見つかりませんでした。');
}

// ---- コメント一覧を取得（古い順）----
$stmt = $pdo->prepare(
    'SELECT comments.content, comments.created_at, users.name AS author_name
     FROM comments
     JOIN users ON users.id = comments.user_id
     WHERE comments.post_id = :post_id
     ORDER BY comments.created_at ASC'
);
$stmt->execute(['post_id' => $post_id]);
$comments = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>投稿詳細 | カツフリ</title>
</head>
<body>
    <p><a href="dashboard.php">← 一覧へ戻る</a></p>

    <h1>投稿詳細</h1>

    <div style="border: 1px solid #ccc; padding: 10px; margin-bottom: 16px;">
        <p>
            <strong><?= h($post['author_name']) ?></strong>
            <small><?= h($post['created_at']) ?></small>
        </p>

        <?php if ($post['image_path']): ?>
            <p><img src="<?= h($post['image_path']) ?>" alt="投稿画像" style="max-width: 400px;"></p>
        <?php endif; ?>

        <p><?= nl2br(h($post['content'])) ?></p>
    </div>

    <h2>コメント（<?= count($comments) ?>件）</h2>

    <?php if (empty($comments)): ?>
        <p>まだコメントはありません。</p>
    <?php else: ?>
        <?php foreach ($comments as $comment): ?>
            <div style="border-top: 1px solid #eee; padding: 8px 0;">
                <p>
                    <strong><?= h($comment['author_name']) ?></strong>
                    <small><?= h($comment['created_at']) ?></small>
                </p>
                <p><?= nl2br(h($comment['content'])) ?></p>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <ul style="color: red;">
            <?php foreach ($errors as $error): ?>
                <li><?= h($error) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <form method="post" action="post_detail.php?id=<?= (int) $post_id ?>">
        <p>
            <label>コメントする<br>
                <textarea name="comment_content" rows="3" cols="40" required></textarea>
            </label>
        </p>
        <button type="submit">送信</button>
    </form>
</body>
</html>
