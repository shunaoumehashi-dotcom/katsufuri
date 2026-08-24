<?php
/**
 * 振り返り投稿ページ
 *
 * 【このページの役割】
 * 1. 振り返り本文（テキスト）と画像（1枚まで・任意）を受け取る
 * 2. 画像は種類・サイズをチェックし、安全なファイル名に変換して保存する
 * 3. postsテーブルへ保存する
 *
 * 【初心者向けメモ：画像アップロードで気をつけること】
 * - ユーザーが送ってきた「元のファイル名」をそのまま使わない
 *   （悪意のあるファイル名でサーバーを攻撃されるのを防ぐため、uniqid()等で作り直す）
 * - 拡張子だけでなく、実際の画像かどうかをgetimagesize()で確認する
 *   （拡張子を.jpgに偽装した不正ファイルのアップロードを防ぐため）
 * - アップロード先フォルダ（uploads/）は.htaccessでPHPの実行を禁止しておく
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

require_login(); // 未ログインならlogin.phpへリダイレクト

$errors = [];
$content = '';

// アップロードを許可する拡張子とサイズの上限
const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif'];
const MAX_FILE_SIZE = 5 * 1024 * 1024; // 5MB
const UPLOAD_DIR = __DIR__ . '/uploads/';       // 保存先（サーバー上の実パス）
const UPLOAD_URL_PREFIX = 'uploads/';           // DBに保存する相対パス

// uploadsフォルダがまだ存在しない場合は、PHP自身に作らせる
// （FTP経由でのフォルダ作成が権限の都合でできない環境向けの対策）
if (!is_dir(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0755, true);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $content = trim($_POST['content'] ?? '');
    $image_path = null; // 画像がない場合はnullのままDBに保存

    if ($content === '') {
        $errors[] = '振り返り内容を入力してください。';
    }

    // ---- 画像アップロード処理（任意項目） ----
    if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $file = $_FILES['image'];

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = '画像のアップロードに失敗しました。';
        } elseif ($file['size'] > MAX_FILE_SIZE) {
            $errors[] = '画像サイズは5MB以内にしてください。';
        } else {
            $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

            if (!in_array($extension, ALLOWED_EXTENSIONS, true)) {
                $errors[] = '画像はjpg・jpeg・png・gifのいずれかにしてください。';
            } elseif (getimagesize($file['tmp_name']) === false) {
                // 拡張子は画像でも、中身が画像データでない場合を弾く
                $errors[] = '画像ファイルとして認識できませんでした。';
            } else {
                // 元のファイル名は使わず、安全なランダムなファイル名を生成する
                $new_filename = uniqid('post_', true) . '.' . $extension;
                $destination = UPLOAD_DIR . $new_filename;

                if (!move_uploaded_file($file['tmp_name'], $destination)) {
                    $errors[] = '画像の保存に失敗しました。';
                } else {
                    $image_path = UPLOAD_URL_PREFIX . $new_filename;
                }
            }
        }
    }

    if (empty($errors)) {
        $pdo = get_pdo();

        $stmt = $pdo->prepare(
            'INSERT INTO posts (user_id, content, image_path) VALUES (:user_id, :content, :image_path)'
        );
        $stmt->execute([
            'user_id' => current_user_id(),
            'content' => $content,
            'image_path' => $image_path,
        ]);

        header('Location: dashboard.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>振り返りを投稿 | カツフリ</title>
</head>
<body>
    <p><a href="dashboard.php">← 一覧へ戻る</a></p>
    <h1>振り返りを投稿</h1>

    <?php if (!empty($errors)): ?>
        <ul style="color: red;">
            <?php foreach ($errors as $error): ?>
                <li><?= h($error) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <!-- ファイルを送信するフォームには enctype="multipart/form-data" が必須 -->
    <form method="post" action="post_new.php" enctype="multipart/form-data">
        <p>
            <label>振り返り内容<br>
                <textarea name="content" rows="5" cols="40" required><?= h($content) ?></textarea>
            </label>
        </p>
        <p>
            <label>画像（任意・1枚まで／jpg・jpeg・png・gif／5MBまで）<br>
                <input type="file" name="image" accept=".jpg,.jpeg,.png,.gif">
            </label>
        </p>
        <button type="submit">投稿する</button>
    </form>
</body>
</html>
