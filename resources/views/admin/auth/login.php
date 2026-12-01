<?php /** @var array $old @var array $errors */ ?>
<div class="auth-head">
    <span class="eyebrow">Secure sign in</span>
    <h2>Welcome back</h2>
    <p>Sign in with your administrator account to manage the website.</p>
</div>
<?php if (!empty($errors)): ?>
    <div class="alert alert--error"><?= icon('lock') ?><span><?= e($errors[0]) ?></span></div>
<?php endif; ?>
<form method="post" action="<?= e(url('admin/login')) ?>" class="auth-form" autocomplete="on">
    <?= csrf_field() ?>
    <div class="form-field">
        <label for="email">Email address</label>
        <input class="input" type="email" id="email" name="email" value="<?= e($old['email'] ?? '') ?>" required autofocus autocomplete="username" placeholder="you@example.com">
    </div>
    <div class="form-field">
        <label for="password">Password</label>
        <input class="input" type="password" id="password" name="password" required autocomplete="current-password" placeholder="••••••••••">
    </div>
    <label class="checkline">
        <input type="checkbox" name="remember" value="1">
        <span>Keep me signed in for 30 days</span>
    </label>
    <button class="btn btn--primary btn--lg" type="submit" style="width:100%">Sign in <?= icon('arrow-right') ?></button>
</form>
<p class="auth-hint"><?= icon('shield') ?> Login attempts are rate limited and recorded.</p>
