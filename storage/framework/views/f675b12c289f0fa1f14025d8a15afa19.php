<?php $__env->startSection('title', 'Login'); ?>
<?php $__env->startSection('content'); ?>
<section class="campus-split jm-auth-next">
<div class="campus-photo jm-auth-hero">
    <div class="jm54-auth-art" aria-hidden="true"><?php echo $__env->make('partials.career-guide-mascot', ['mood' => 'workspace'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div>
<div class="jm-auth-brand"><strong>WCC JobMatch<span>AI</span></strong><p>Your next opportunity starts here.</p><i aria-hidden="true"></i></div>
</div>
<div class="campus-content auth-content">
<section class="card auth-card">
<span class="auth-school-icon"><?php echo e(jm_icon('briefcase')); ?></span>
<h1>Sign in to JobMatchAI</h1>
<p class="jm-auth-intro">Access career opportunities, manage your applications and connect with the WCC community.</p>
<?php echo $__env->make('partials.validation-summary', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<form method="post" action="/login" class="auth-form"><?php echo csrf_field(); ?>
<?php ($back = request()->query('ReturnUrl', old('ReturnUrl'))); ?>
<?php if(is_string($back) && str_starts_with($back, '/') && ! str_starts_with($back, '//')): ?><input type="hidden" name="ReturnUrl" value="<?php echo e($back); ?>"><?php endif; ?>
<label for="Email">Email address</label>
<span class="jm-auth-field jm-auth-email"><input id="Email" name="Email" value="<?php echo e(old('Email')); ?>" type="email" required autocomplete="username" placeholder="Enter your email address"></span>
<span class="label-row"><label for="Password">Password</label><a href="/forgot-password">Forgot password?</a></span>
<span class="password-row jm-auth-lock">
<input id="Password" name="Password" type="password" required autocomplete="current-password" placeholder="Enter your password">
<button type="button" data-password aria-label="Show password">Show</button>
</span>
<button class="button stretch">Sign in</button>
</form>
<p>New here? <a href="/register">Create an account</a></p>
<a class="jm-auth-guide" href="/getting-started">Read the getting started guide</a>
</section>
</div>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/user/gh-jobmatchai-laravel/resources/views/account/login.blade.php ENDPATH**/ ?>