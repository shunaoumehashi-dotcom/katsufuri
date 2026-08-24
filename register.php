<?php
/**
 * 会員登録ページ
 *
 * 【このページの役割】
 * 1. 入力内容のバリデーション（必須チェック・メール重複チェックなど）
 * 2. パスワードをハッシュ化してusersテーブルへ保存
 * 3. 新規登録者は自動的に role = '部員' として登録される
 *    （幹部への変更は、管理者がphpMyAdminなどから直接roleを更新する想定）
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

// 既にログイン済みならダッシュボードへ
if (is_logged_in()) {
    header('Location: dashboard.php');
    exit;
}

$errors = [];
$name = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';

    // ---- バリデーション ----
    if ($name === '') {
        $errors[] = '名前を入力してください。';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = '正しいメールアドレスを入力してください。';
    }
    if (mb_strlen($password) < 8) {
        $errors[] = 'パスワードは8文字以上で入力してください。';
    }
    if ($password !== $password_confirm) {
        $errors[] = 'パスワードが一致しません。';
    }

    if (empty($errors)) {
        $pdo = get_pdo();

        // メールアドレスの重複チェック
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = :email');
        $stmt->execute(['email' => $email]);

        if ($stmt->fetch()) {
            $errors[] = 'このメールアドレスは既に登録されています。';
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO users (name, email, password, role) VALUES (:name, :email, :password, :role)'
            );
            $stmt->execute([
                'name' => $name,
                'email' => $email,
                // password_hash()はPHP標準のハッシュ化関数。自前でハッシュ関数を実装しない。
                'password' => password_hash($password, PASSWORD_DEFAULT),
                'role' => '部員', // 新規登録は自動的に「部員」。幹部への変更は別途対応
            ]);

            // 登録完了後はログインページへ誘導
            header('Location: login.php?registered=1');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>会員登録 | カツフリ</title>
</head>
<body>
    <h1>会員登録</h1>

    <?php if (!empty($errors)): ?>
        <ul style="color: red;">
            <?php foreach ($errors as $error): ?>
                <li><?= h($error) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <form method="post" action="register.php">
        <p>
            <label>名前<br>
                <input type="text" name="name" value="<?= h($name) ?>" required>
            </label>
        </p>
        <p>
            <label>メールアドレス<br>
                <input type="email" name="email" value="<?= h($email) ?>" required>
            </label>
        </p>
        <p>
            <label>パスワード（8文字以上）<br>
                <input type="password" name="password" required>
            </label>
        </p>
        <p>
            <label>パスワード（確認用）<br>
                <input type="password" name="password_confirm" required>
            </label>
        </p>
        <button type="submit">登録する</button>
    </form>

    <p><a href="login.php">すでにアカウントをお持ちの方はこちら</a></p>
</body>
</html>
