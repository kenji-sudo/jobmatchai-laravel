<?php $__env->startSection('title', 'Reset password'); ?>
<?php
    $email = old('email', old('Email', ''));
    $verificationId = old('VerificationId', '');
    $codeSent = trim((string) $verificationId) !== '';
?>
<?php $__env->startSection('content'); ?>
<section class="campus-split jm-auth-next">
<div class="campus-photo jm-auth-hero">
    <div class="jm54-auth-art" aria-hidden="true"><?php echo $__env->make('partials.career-guide-mascot', ['mood' => 'workspace'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div>
<div class="jm-auth-brand"><strong>WCC JobMatch<span>AI</span></strong><p>Your next opportunity starts here.</p><i aria-hidden="true"></i></div>
</div>
<div class="campus-content auth-content">
<section class="card auth-card">
<span class="auth-school-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="3"/><path d="m3 8 9 6 9-6"/></svg></span>
<h1>Reset your password</h1>
<?php echo $__env->make('partials.validation-summary', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php if(! $codeSent): ?>
    <p>Enter the email address you use to sign in. If it belongs to a student, alumni or employer account, we'll send a six-digit code.</p>
    <form method="post" action="/forgot-password/code" class="auth-form"><?php echo csrf_field(); ?>
        <label for="reset-email">Email address</label>
        <span class="jm-auth-field jm-auth-email"><input id="reset-email" name="email" type="email" value="<?php echo e($email); ?>" required autocomplete="username" maxlength="255" placeholder="Enter your email address"></span>
        <button class="button stretch">Send code</button>
    </form>
<?php else: ?>
    <div class="jm-verify-banner"><span class="jm-verify-icon" aria-hidden="true"><?php echo e(jm_icon('certificate')); ?></span><div><strong>Secure password reset</strong><p>Use the latest six-digit code for <strong><?php echo e($email); ?></strong>. Codes expire after 10 minutes.</p></div></div>
    <?php if(session('CodeSentNow')): ?><p class="csharp-alert success" role="status">If this email has an account, a code is on its way. A successful resend invalidates earlier codes.</p><?php endif; ?>
    <p class="post-sub">Wait 60 seconds between requests. If a resend fails, you may still use the previous unexpired code. Check Spam if necessary.</p>
    <form method="post" action="/forgot-password" class="auth-form"><?php echo csrf_field(); ?>
        <input type="hidden" name="Email" value="<?php echo e($email); ?>">
        <input type="hidden" name="VerificationId" value="<?php echo e($verificationId); ?>">
        <label for="VerificationCode">Six-digit code</label>
        <input id="VerificationCode" name="VerificationCode" class="jm-otp-input" inputmode="numeric" pattern="\d{6}" maxlength="6" autocomplete="one-time-code" required>
        <label for="NewPassword">New password</label>
        <span class="password-row jm-auth-lock">
            <input id="NewPassword" name="NewPassword" type="password" required minlength="8" maxlength="100" autocomplete="new-password">
            <button type="button" data-password aria-label="Show password">Show</button>
        </span>
        <label for="ConfirmPassword">Confirm new password</label>
        <input id="ConfirmPassword" name="ConfirmPassword" type="password" required autocomplete="new-password">
        <button class="button stretch">Change password</button>
    </form>
    <form method="post" action="/forgot-password/code"><?php echo csrf_field(); ?><input type="hidden" name="email" value="<?php echo e($email); ?>"><input type="hidden" name="verificationId" value="<?php echo e($verificationId); ?>"><button class="link-button">Didn't get it? Send a new code</button></form>
<?php endif; ?>
<p class="jm-auth-guide"><a href="/login">Back to sign in</a></p>
<p class="post-sub">Placement Office and admin accounts are reset by an administrator.</p>
</section>
</div>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/user/gh-jobmatchai-laravel/resources/views/account/forgot-password.blade.php ENDPATH**/ ?>