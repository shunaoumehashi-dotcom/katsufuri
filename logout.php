<?php
/**
 * ログアウト処理
 *
 * セッション変数をすべて破棄し、セッションCookieも無効化してからログインページへ戻す。
 */

require_once __DIR__ . '/includes/auth.php';

// セッション変数をすべて空にする
$_SESSION = [];

// セッションCookie自体も破棄する（ブラウザに残らないようにする）
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

// セッション自体を破棄
session_destroy();

header('Location: login.php');
exit;
