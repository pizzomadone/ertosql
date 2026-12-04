<?php /** @var array $users @var string $q @var string $nat @var array $nationalities */ ?>
<header class="page-head wrap">
    <h1><?= e(t('admin.users_title')) ?></h1>
</header>
<div class="wrap">
    <?php include __DIR__ . '/nav.php'; ?>
    <form method="get" action="<?= e(url('/admin/users')) ?>" class="range-pick">
        <label class="visually-hidden" for="q"><?= e(t('admin.search')) ?></label>
        <input class="input" style="max-width:320px" type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="<?= e(t('admin.search_users')) ?>">
        <?php if ($nat !== ''): ?><input type="hidden" name="nat" value="<?= e($nat) ?>"><?php endif; ?>
        <button class="btn btn-ghost btn-small" type="submit"><?= e(t('admin.search')) ?></button>
    </form>
    <?php if ($nationalities): ?>
        <div class="nat-summary">
            <span class="nat-summary-title"><?= e(t('admin.users_by_nationality')) ?></span>
            <?php if ($nat !== ''): ?>
                <a class="chip" href="<?= e(url('/admin/users', $q !== '' ? ['q' => $q] : [])) ?>"><?= e(t('admin.all_nationalities')) ?></a>
            <?php endif; ?>
            <?php foreach ($nationalities as $row): ?>
                <?php $code = $row['nationality'] !== null && $row['nationality'] !== '' ? (string) $row['nationality'] : 'NONE'; ?>
                <a class="chip<?= $code === $nat ? ' is-on' : '' ?>" href="<?= e(url('/admin/users', array_filter(['q' => $q, 'nat' => $code]))) ?>">
                    <?= e($code === 'NONE' ? t('admin.nationality_none') : country_label($code)) ?> <strong><?= (int) $row['n'] ?></strong></a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <div class="table-scroll">
        <table class="data-table">
            <thead><tr>
                <th><?= e(t('auth.name')) ?></th><th><?= e(t('auth.email')) ?></th><th><?= e(t('auth.nationality')) ?></th><th><?= e(t('admin.role')) ?></th>
                <th class="num"><?= e(t('admin.tab_projects')) ?></th><th><?= e(t('admin.registered')) ?></th><th><?= e(t('admin.last_login')) ?></th><th></th>
            </tr></thead>
            <tbody>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td><?= e(full_name($u)) ?></td>
                    <td><?= e($u['email']) ?><?php if (\App\EmailVerification::pending($u)): ?> <span class="chip"><?= e(t('admin.unverified')) ?></span><?php endif; ?></td>
                    <td><?= e(!empty($u['nationality']) ? country_name((string) $u['nationality']) : '—') ?></td>
                    <td><?= e($u['role'] === 'admin' ? t('admin.role_admin') : t('admin.role_user')) ?></td>
                    <td class="num"><?= (int) $u['projects'] ?></td>
                    <td><?= e(format_date((string) $u['created_at'])) ?></td>
                    <td><?= e($u['last_login_at'] ? format_date((string) $u['last_login_at'], true) : '—') ?></td>
                    <td>
                        <?php if (\App\EmailVerification::pending($u)): ?>
                        <form method="post" action="<?= e(url('/admin/users/' . (int) $u['id'] . '/verify')) ?>">
                            <?= csrf_field() ?>
                            <button class="linkish" type="submit"><?= e(t('admin.verify_user')) ?></button>
                        </form>
                        <?php endif; ?>
                        <?php if ((int) $u['id'] !== \App\Auth::id()): ?>
                        <form method="post" action="<?= e(url('/admin/users/' . (int) $u['id'] . '/role')) ?>">
                            <?= csrf_field() ?>
                            <button class="linkish" type="submit"><?= e($u['role'] === 'admin' ? t('admin.make_user') : t('admin.make_admin')) ?></button>
                        </form>

                        <form method="post" action="<?= e(url('/admin/users/' . (int) $u['id'] . '/delete')) ?>" data-confirm="<?= e(t('admin.delete_user_confirm', ['name' => full_name($u)])) ?>">
                            <?= csrf_field() ?>
                            <button class="linkish" type="submit"><?= e(t('common.delete')) ?></button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
