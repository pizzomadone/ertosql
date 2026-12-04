<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Auth;
use App\Csrf;
use App\I18n;

final class AccountController
{
    public function show(): void
    {
        Auth::requireLogin();
        page('account', [
            'title' => t('account.title'),
            'user' => Auth::user(),
            'languages' => I18n::available(),
            'noindex' => true,
        ]);
    }

    public function updateProfile(): void
    {
        Auth::requireLogin();
        Csrf::check();
        $user = (array) Auth::user();
        $name = trim((string) ($_POST['name'] ?? ''));
        $surname = trim((string) ($_POST['surname'] ?? ''));
        $nationality = strtoupper(trim((string) ($_POST['nationality'] ?? '')));
        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        $lang = (string) ($_POST['lang'] ?? I18n::lang());

        if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
            flash('error', t('auth.err_name'));
            redirect('/account');
        }
        if ($surname === '' || mb_strlen($surname) > 100) {
            flash('error', t('auth.err_surname'));
            redirect('/account');
        }
        if (!isset(countries()[$nationality])) {
            flash('error', t('auth.err_nationality'));
            redirect('/account');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('error', t('auth.err_email'));
            redirect('/account');
        }
        if ($email !== $user['email'] && db()->value('SELECT id FROM users WHERE email = ? AND id <> ?', [$email, (int) $user['id']])) {
            flash('error', t('auth.err_email_taken'));
            redirect('/account');
        }
        if (!isset(I18n::available()[$lang])) {
            $lang = I18n::lang();
        }
        db()->update('users', ['name' => $name, 'surname' => $surname, 'nationality' => $nationality, 'email' => $email, 'lang' => $lang], 'id = :id', ['id' => (int) $user['id']]);
        flash('success', t('account.saved'));
        redirect('/account');
    }

    public function updatePassword(): void
    {
        Auth::requireLogin();
        Csrf::check();
        $user = (array) Auth::user();
        $row = db()->one('SELECT password_hash FROM users WHERE id = ?', [(int) $user['id']]);
        if (!$row || !password_verify((string) ($_POST['current'] ?? ''), (string) $row['password_hash'])) {
            flash('error', t('account.err_current_password'));
            redirect('/account');
        }
        $new = (string) ($_POST['password'] ?? '');
        if (mb_strlen($new) < 8) {
            flash('error', t('auth.err_password_short'));
            redirect('/account');
        }
        if ($new !== (string) ($_POST['password_confirm'] ?? '')) {
            flash('error', t('auth.err_password_match'));
            redirect('/account');
        }
        db()->update('users', ['password_hash' => Auth::hashPassword($new)], 'id = :id', ['id' => (int) $user['id']]);
        db()->run('DELETE FROM auth_tokens WHERE user_id = ?', [(int) $user['id']]);
        flash('success', t('account.password_changed'));
        redirect('/account');
    }

    public function delete(): void
    {
        Auth::requireLogin();
        Csrf::check();
        $user = (array) Auth::user();
        $row = db()->one('SELECT password_hash, role FROM users WHERE id = ?', [(int) $user['id']]);
        if (!$row || !password_verify((string) ($_POST['password'] ?? ''), (string) $row['password_hash'])) {
            flash('error', t('account.err_current_password'));
            redirect('/account');
        }
        if ($row['role'] === 'admin' && (int) db()->value("SELECT COUNT(*) FROM users WHERE role = 'admin'") <= 1) {
            flash('error', t('account.err_last_admin'));
            redirect('/account');
        }
        db()->run('DELETE FROM projects WHERE user_id = ?', [(int) $user['id']]);
        db()->run('DELETE FROM users WHERE id = ?', [(int) $user['id']]);
        Auth::logout();
        flash('success', t('account.deleted'));
        redirect('/');
    }
}
