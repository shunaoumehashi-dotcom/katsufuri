<?php
/**
 * ログインページ
 *
 * 【このページの役割】
 * 1. メールアドレス・パスワードを受け取り、DBの情報と照合する
 * 2. password_verify()でハッシュ化されたパスワードと比較する
 *    （パスワードは平文で保存しないため、単純な文字列比較はしない）
 * 3. 認証成功時はセッションにuser_idを保存する
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

// 既にログイン済みならダッシュボードへ
if (is_logged_in()) {
    header('Location: dashboard.php');
    exit;
}

$errors = [];
$email = '';
$registered = isset($_GET['registered']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $errors[] = 'メールアドレスとパスワードを入力してください。';
    } else {
        $pdo = get_pdo();

        $stmt = $pdo->prepare('SELECT id, name, role, password FROM users WHERE email = :email');
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        // 【重要】「メールが存在しない」と「パスワードが違う」を区別してエラー表示しない。
        // 区別してしまうと「このメールは登録されているか」を第三者に探られてしまう（列挙攻撃対策）。
        if (!$user || !password_verify($password, $user['password'])) {
            $errors[] = 'メールアドレスまたはパスワードが正しくありません。';
        } else {
            // セッション固定攻撃対策：ログイン成功時にセッションIDを再発行する
            session_regenerate_id(true);

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_role'] = $user['role'];

            header('Location: dashboard.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>ログイン | カツフリ</title>
</head>
<body>
    <h1>ログイン</h1>

    <?php if ($registered): ?>
        <p style="color: green;">登録が完了しました。ログインしてください。</p>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <ul style="color: red;">
            <?php foreach ($errors as $error): ?>
                <li><?= h($error) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <form method="post" action="login.php">
        <p>
            <label>メールアドレス<br>
                <input type="email" name="email" value="<?= h($email) ?>" required>
            </label>
        </p>
        <p>
            <label>パスワード<br>
                <input type="password" name="password" required>
            </label>
        </p>
        <button type="submit">ログイン</button>
    </form>

    <p><a href="register.php">新規登録はこちら</a></p>
</body>
</html>
