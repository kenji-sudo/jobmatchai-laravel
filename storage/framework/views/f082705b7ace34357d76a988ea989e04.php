<?php
    $user = auth()->user();
    $portal = trim($__env->yieldContent('portal')) === '1';
    $chat = request()->is('portal/assistant');
    $sidebar = $user !== null;
    $activeRole = $user?->role;
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#173f75">
<meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
<title><?php echo $__env->yieldContent('title', 'JobMatchAI'); ?> | WCC JobMatchAI</title>
<link rel="icon" type="image/x-icon" href="/favicon.ico">
<link rel="manifest" href="/manifest.webmanifest">
<?php $__currentLoopData = ['jobmatch-fonts', 'jobmatch-current', 'jobmatch-stitch', 'jobmatch-navigation', 'jobmatch-assistant', 'jobmatch-robot', 'jobmatch-onboarding', 'jobmatch-controls']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $sheet): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
<link rel="stylesheet" href="<?php echo e(jm_asset('/css/'.$sheet.'.css')); ?>">
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
<link rel="stylesheet" href="/vendor/flatpickr/flatpickr.min.css">
<link rel="stylesheet" href="<?php echo e(jm_asset('/css/csharp-portal.css')); ?>">
<?php if($chat): ?><link rel="stylesheet" href="<?php echo e(jm_asset('/css/jobmatch-chat-room.css')); ?>"><?php endif; ?>
<link rel="stylesheet" href="<?php echo e(jm_asset('/css/jobmatch-responsive.css')); ?>">
<link rel="stylesheet" href="<?php echo e(jm_asset('/css/jobmatch-system.css')); ?>">
<?php if (! ($chat)): ?><link rel="stylesheet" href="<?php echo e(jm_asset('/css/jobmatch-catchat.css')); ?>"><?php endif; ?>
<?php $__currentLoopData = ['jobmatch-polish', 'jobmatch-future', 'jobmatch-premium', 'jobmatch-adaptive', 'jobmatch-home-next', 'jobmatch-auth-next']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $sheet): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
<link rel="stylesheet" href="<?php echo e(jm_asset('/css/'.$sheet.'.css')); ?>">
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
<?php if($user?->isStaff()): ?>
<link rel="stylesheet" href="<?php echo e(jm_asset('/css/jobmatch-staff-next.css')); ?>">
<script src="<?php echo e(jm_asset('/js/jobmatch-staff-next.js')); ?>" defer></script>
<?php endif; ?>
<?php $__currentLoopData = ['jobmatch-career-premium', 'jobmatch-portal-refined', 'jobmatch-workspace-54', 'jobmatch-panel-revisions']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $sheet): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
<link rel="stylesheet" href="<?php echo e(jm_asset('/css/'.$sheet.'.css')); ?>">
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
<?php echo $__env->yieldPushContent('head'); ?>
<link rel="apple-touch-icon" href="/images/jobmatch/current/app-icon-192.png">
</head>
<body id="page-top" class="stitch-ui <?php echo e($portal ? 'portal-page' : 'public-page'); ?> <?php echo e($sidebar ? 'has-sidebar' : ''); ?> <?php echo e($activeRole ? 'jm-workspace-'.strtolower($activeRole) : ''); ?>">
<a class="skip-link" href="#main-content">Skip to content</a>
<header class="site-header <?php echo e($user ? 'has-account' : ''); ?>">
<a class="brand" href="/" aria-label="WCC JobMatchAI home">
<img src="/images/jobmatch/current/wcc-logo.png" alt="World Citi Colleges Quezon City" width="345" height="64">
<span class="jm-wordmark">JobMatch<span>AI</span></span>
</a>
<?php if(! $sidebar && request()->is('register')): ?>
    <div class="jm-public-role-badges" aria-label="Available account types">
        <span class="jm-role-badge jm-role-student"><?php echo e(jm_icon('graduation')); ?><span>Student</span></span>
        <span class="jm-role-badge jm-role-alumni"><?php echo e(jm_icon('certificate')); ?><span>Alumni</span></span>
        <span class="jm-role-badge jm-role-employer"><?php echo e(jm_icon('briefcase')); ?><span>Employer</span></span>
    </div>
<?php endif; ?>
<details class="compact-menu" data-navigation>
<summary aria-controls="jobmatch-menu-links" aria-label="Menu">
<span aria-hidden="true">☰</span>
<span class="menu-closed-label">Menu</span>
<span class="menu-open-label">Close menu</span>
</summary>
<div class="compact-menu-panel">
<div class="jm-menu-intro"><strong>Explore JobMatchAI</strong><small>Your career and recruitment navigation</small></div>
<nav id="jobmatch-menu-links" aria-label="Main navigation"><?php echo $__env->make('partials.navigation', ['sidebarOnly' => false], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></nav>
<button type="button" class="jm-install-menu" data-jm-install><?php echo e(jm_icon('download')); ?> Install JobMatchAI</button>
<div class="menu-footer">
<span>Built for your next chapter.</span>
<span class="menu-keyboard-hint"><kbd>Esc</kbd> to close</span>
</div>
</div>
</details>
<?php if($user): ?>
<a class="button outline inbox-shortcut" aria-label="Open inbox" href="/portal/inbox"><?php echo e(jm_icon('team')); ?><span>Inbox</span></a><details class="account-menu">
<summary>
<span class="profile-avatar"><?php if(app(\App\Services\PrivateFiles::class)->hasPhoto($user->id)): ?><img src="/portal/profile-photo/image" width="32" height="32" style="object-fit:cover;border-radius:50%;" alt=""><?php else: ?><?php echo e(mb_strtoupper(mb_substr($user->full_name, 0, 1)) ?: 'J'); ?><?php endif; ?></span>
<span class="account-name"><?php echo e($user->full_name); ?></span>
<span class="jm-role-badge jm-role-<?php echo e(strtolower($user->role)); ?>" title="<?php echo e($user->role); ?>" aria-label="<?php echo e($user->role); ?> account"><?php echo e(jm_icon(match ($user->role) { 'Student' => 'graduation', 'Alumni' => 'certificate', 'Employer' => 'briefcase', default => 'team' })); ?><span><?php echo e($user->roleLabel()); ?></span></span>
<span aria-hidden="true">⌄</span>
</summary>
<a href="/portal/profile">My profile</a>
<a href="/portal/account">Account settings</a>
<form method="post" action="/logout"><?php echo csrf_field(); ?><button type="submit">Log out</button>
</form>
</details>
<?php else: ?>
<div class="auth-nav">
<a class="button" href="/register">Register</a>
<a href="/login">Login</a>
</div>
<?php endif; ?>
</header>
<?php if($sidebar): ?><div class="app-shell"><aside class="app-sidebar" aria-label="Workspace"><nav aria-label="Workspace navigation"><?php echo $__env->make('partials.navigation', ['sidebarOnly' => true], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></nav></aside><?php endif; ?>
<main id="main-content" tabindex="-1" class="<?php echo e($portal ? 'portal-main' : 'public-main'); ?>">
<?php if(session('Success')): ?><div class="csharp-alert success" role="status"><?php echo e(session('Success')); ?></div><?php endif; ?>
<?php if(session('Error')): ?><div class="csharp-alert" role="alert"><?php echo e(session('Error')); ?></div><?php endif; ?>
<?php if(config('jobmatch.demo_banner') && ! request()->is('/')): ?><div role="status" class="jm-compact-demo">Defense preview · Fictional sample records. Do not upload real personal documents.</div><?php endif; ?>
<?php echo $__env->yieldContent('content'); ?></main>
<?php if($sidebar): ?></div><?php endif; ?>
<?php if (! ($chat)): ?>
    <?php echo $__env->make('partials.companion', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <?php echo $__env->make('partials.footer', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php endif; ?>
<script src="/js/jobmatch-navigation.js" defer></script>
<script src="<?php echo e(jm_asset('/js/jobmatch-companion.js')); ?>" defer></script>
<script src="/vendor/flatpickr/flatpickr.min.js" defer></script>
<script src="<?php echo e(jm_asset('/js/jobmatch-controls.js')); ?>" defer></script>
<script src="<?php echo e(jm_asset('/js/csharp-portal.js')); ?>" defer></script>
<script src="<?php echo e(jm_asset('/js/jobmatch-responsive.js')); ?>" defer></script>
<script src="<?php echo e(jm_asset('/js/jobmatch-polish.js')); ?>" defer></script>
<?php echo $__env->yieldPushContent('scripts'); ?>
<script src="<?php echo e(jm_asset('/js/jobmatch-registration.js')); ?>" defer></script>
<dialog id="jm-install-dialog" aria-labelledby="jm-install-title" class="jm-install-dialog">
    <form method="dialog"><button class="jm-dialog-close" aria-label="Close installation guide">×</button></form>
    <img src="/images/jobmatch/current/app-icon-192.png" width="64" height="64" alt="">
    <h2 id="jm-install-title">Install JobMatchAI</h2>
    <p data-jm-install-status role="status"></p>
    <div class="jm-install-steps"><p><strong>Android:</strong> Open Chrome, tap its menu, then Install app or Add to Home screen.</p><p><strong>iPhone / iPad:</strong> Open Safari, tap Share, then Add to Home Screen.</p><p><strong>Windows / Mac:</strong> Use the install option in a supported browser, such as Chrome or Edge.</p></div>
    <p>Installation requires a supported browser and a secure HTTPS address (or localhost for testing). Account features require a connection to the server.</p>
    <form method="dialog"><button class="button">Done</button></form>
</dialog>
<script src="<?php echo e(jm_asset('/js/jobmatch-install.js')); ?>" defer></script>
<script src="<?php echo e(jm_asset('/js/jobmatch-panel-revisions.js')); ?>" defer></script>
</body>
</html>
<?php /**PATH /home/user/gh-jobmatchai-laravel/resources/views/layouts/app.blade.php ENDPATH**/ ?>