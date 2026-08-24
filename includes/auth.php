<?php
/**
 * 認証まわりの共通関数
 *
 * 【初心者向けメモ】
 * 「ログインしているかどうか」を毎回のページで判定するための処理を
 * 1ファイルにまとめておくと、各ページ側は require するだけで済み、
 * 同じコードを何度も書かずに済む（DRY原則）。
 */

// このファイルを読み込んだページでは必ずセッションを開始する
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * ログイン中かどうかを判定する
 */
function is_logged_in(): bool
{
    return isset($_SESSION['user_id']);
}

/**
 * ログインしていなければログインページへ強制的に飛ばす
 * 例：dashboard.phpの先頭で require_login(); と書くだけで保護できる
 */
function require_login(): void
{
    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

/**
 * 現在ログイン中のユーザーIDを取得する
 */
function current_user_id(): ?int
{
    return $_SESSION['user_id'] ?? null;
}

/**
 * HTML出力時のXSS対策用ヘルパー
 * ユーザーが入力した文字列を画面に表示する際は必ずこれを通す
 */
function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
