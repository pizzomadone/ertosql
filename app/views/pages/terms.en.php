<?php /** @var array $legal values from legal_vars() */ ?>
<header class="page-head wrap">
    <h1>Terms of use</h1>
    <p class="legal-meta"><?= e(t('legal.updated', ['date' => $legal['updated']])) ?></p>
</header>
<article class="wrap prose">
    <p>These terms govern the use of ERtoSQL.com (the “service”). By using the service you accept them; if you create an account, you accept them explicitly when you sign up.</p>
    <p class="field-hint">This is a translation of the Italian original. If the two versions differ, the <a href="<?= e(url('/terms', [], 'it')) ?>">Italian version</a> prevails.</p>

    <h2>1. Who provides the service</h2>
    <p>The service is run by the data controller named in the <a href="<?= e(url('/privacy')) ?>#controller">privacy notice</a>, where you’ll also find how to get in touch.</p>

    <h2>2. The service</h2>
    <p>ERtoSQL.com lets you draw entity-relationship diagrams and get the matching relational model and SQL code. The service is free. We may change it, add or remove features and suspend it for maintenance. If we decide to shut it down, we’ll announce it on the site with reasonable notice so you can download your projects.</p>

    <h2>3. Accounts</h2>
    <ul>
        <li>You can use the editor without an account; an account keeps your projects with no expiry date.</li>
        <li>To sign up you must be at least <?= e($legal['minAge']) ?> years old, or have the permission of a parent or legal guardian.</li>
        <li>You must give a valid email address and keep your password safe: you are responsible for what happens with your account.</li>
        <li>You can delete your account at any time from the <a href="<?= e(url('/account')) ?>">Account</a> page.</li>
    </ul>

    <h2>4. Your content</h2>
    <ul>
        <li>The diagrams you create remain yours. You only allow us to store them and show them as far as needed to provide the service, including through the share link when you turn it on.</li>
        <li>You are responsible for what you put in. Unlawful or offensive content, content that infringes other people’s rights, and other people’s personal data without a legal basis are not allowed.</li>
        <li>Projects created without an account are deleted after <?= e($legal['guestDays']) ?> days. Keep a copy of important projects on your computer (File menu, save to file).</li>
    </ul>

    <h2>5. Acceptable use</h2>
    <p>You may not use the service for unlawful purposes, try to access other people’s accounts or data, overload the service or get around its limits (including with automated programs), or upload malicious code. If these terms are broken we may remove content and suspend or close the account, letting you know whenever possible.</p>

    <h2>6. Results and liability</h2>
    <p>The relational model and the SQL code are generated automatically from your diagram: they are a tool for study and work, and you should check them before using them in a real database. The service is provided as is, with no guarantee that it will always be available or free of errors. To the extent permitted by law, we are not liable for damage arising from the use of the service or its results, except in cases of wilful misconduct or gross negligence. The rights that the law grants to consumers are not affected.</p>

    <h2>7. Changes to these terms</h2>
    <p>We may update these terms; the date at the top shows the latest version. If the changes are significant we announce them on the site. If you don’t accept them, you can stop using the service and delete your account.</p>

    <h2>8. Governing law and jurisdiction</h2>
    <p>These terms are governed by Italian law. If you are a consumer, disputes go to the court of the place where you live or are domiciled, if it is in Italy, and the mandatory consumer protection rules of the country where you live still apply.</p>

    <h2>9. Contact</h2>
    <p>For questions about the service, write to the email address shown in the <a href="<?= e(url('/privacy')) ?>#controller">privacy notice</a>.</p>
</article>
