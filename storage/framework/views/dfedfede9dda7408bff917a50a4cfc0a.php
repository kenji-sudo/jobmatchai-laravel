
<?php
    $u = auth()->user();
    $signedIn = $u !== null;
    $student = $u?->role === 'Student';
    $alumni = $u?->role === 'Alumni';
    $employer = $u?->role === 'Employer';
    $admin = $u?->role === 'Admin';
    $staff = $admin || $u?->role === 'PlacementOfficer';
    $groups = [];
    if ($student) {
        $groups[] = ['My career', [['/dashboard', 'Workspace', 'chart'], ['/feed', 'Feed', 'feed'], ['/portal/profile', 'Profile', 'person'], ['/portal/resume', 'Resume', 'certificate'], ['/portal/skills', 'Skills & certifications', 'skills'], ['/portal/portfolio', 'Portfolio', 'certificate'], ['/portal/recommendations', 'Job matches', 'target']]];
    } elseif ($alumni) {
        $groups[] = ['My career', [['/dashboard', 'Workspace', 'chart'], ['/feed', 'Feed', 'feed'], ['/portal/profile', 'Profile', 'person'], ['/portal/alumni-resume', 'Resume', 'certificate'], ['/portal/employment', 'Employment history', 'briefcase'], ['/portal/portfolio', 'Portfolio', 'certificate'], ['/portal/recommendations', 'Job matches', 'target']]];
    } elseif ($employer) {
        $groups[] = ['Hiring', [['/dashboard', 'Workspace', 'chart'], ['/feed', 'Feed', 'feed'], ['/portal/company', 'Company profile', 'team'], ['/portal/manage-jobs', 'Vacancies', 'briefcase'], ['/portal/applications', 'Applicants', 'person'], ['/portal/placements', 'Hiring outcomes', 'pin']]];
    } elseif ($staff) {
        $ops = [['/staff', 'Staff workspace', 'chart'], ['/staff/encode', 'Encode companies & vacancies', 'briefcase'], ['/feed', 'Feed', 'feed'], ['/staff/feed', 'Feed reports', 'flag'], ['/portal/applications', 'Applications', 'briefcase'], ['/staff/skills', 'Skills catalog', 'skills'], ['/staff/academic-records', 'Academic records', 'school'], ['/staff/reports', 'Recruitment reports', 'chart'], ['/portal/placements', 'Hiring outcomes', 'pin'], ['/staff/activity', 'Recent activity', 'eye']];
        if (config('jobmatch.sample_data_page')) {
            $ops[] = ['/staff/sample-data', 'Sample data', 'download'];
        }
        if ($admin) {
            $ops[] = ['/staff/users', 'Accounts', 'person'];
            $ops[] = ['/staff/alumni', 'Alumni records', 'team'];
        }
        $groups[] = [$admin ? 'Administration' : 'Placement office', $ops];
    }
    if ($student || $alumni) {
        $groups[] = ['Activity', array_merge([['/portal/applications', 'Applications', 'briefcase'], ['/portal/inbox', 'Inbox', 'chat']], $student ? [['/portal/placements', 'Placements', 'pin']] : [])];
    } elseif ($signedIn) {
        $groups[] = ['Messages', [['/portal/inbox', 'Inbox', 'chat']]];
    }
    $groups[] = ['Explore', [['/jobs', 'Jobs', 'briefcase'], ['/skills', 'Skills', 'skills'], ['/employers', 'Employers', 'team'], ['/assistant', 'AI assistant', 'chat']]];
    if ($sidebarOnly) {
        if (($student || $alumni) && count($groups) > 0) {
            $groups[0][1][] = ['/getting-started', 'Getting started', 'certificate'];
        } else {
            $groups[] = ['Help & support', [['/getting-started', 'Getting started', 'certificate']]];
        }
        $groups[] = ['Campus information', [['/about', 'About us', 'info']]];
    } else {
        $groups[] = ['Help', array_merge($signedIn ? [] : [['/', 'Home', 'school']], [['/getting-started', 'Getting started', 'eye'], ['/about', 'About us', 'info']])];
        if ($signedIn) {
            $groups[] = ['Account', array_merge([['/portal/account', 'Account settings', 'person']], ($student || $alumni || $employer) ? [['/portal/profile-photo', 'Profile photo', 'person']] : [])];
        }
    }
    $path = '/'.trim(request()->path(), '/');
    if ($path === '/portal/assistant') { $path = '/assistant'; }
    if ($alumni && $path === '/portal/alumni') { $path = '/portal/profile'; }
    $current = collect($groups)->flatMap(fn ($g) => $g[1])->pluck(0)
        ->filter(fn ($p) => $p === $path || ($p !== '/' && str_starts_with(strtolower($path), strtolower($p).'/')))
        ->sortByDesc(fn ($p) => strlen($p))->first();
?>
<?php $__currentLoopData = $groups; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$title, $links]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
    <div class="nav-group">
        <p class="nav-group-title"><?php echo e($title); ?></p>
        <?php $__currentLoopData = $links; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$href, $name, $icon]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <a href="<?php echo e($href); ?>" <?php if($href === $current): ?> aria-current="page" <?php endif; ?>>
                <span class="menu-icon"><?php echo e(jm_icon($icon)); ?></span>
                <span><?php echo e($name); ?></span>
            </a>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        <?php if($title === 'Campus information' || $title === 'Help'): ?>
            <a href="/about#campus-location">
                <span class="menu-icon"><?php echo e(jm_icon('pin')); ?></span>
                <span>Campus location</span>
            </a>
        <?php endif; ?>
    </div>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
<?php /**PATH /home/user/gh-jobmatchai-laravel/resources/views/partials/navigation.blade.php ENDPATH**/ ?>