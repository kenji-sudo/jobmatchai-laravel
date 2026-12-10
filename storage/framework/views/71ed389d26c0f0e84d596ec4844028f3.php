<?php $__env->startSection('title', 'Jobs'); ?>
<?php
    use App\Support\Labels;
    use App\Support\AcademicPrograms;
    $filtered = trim($m->query) !== '' || trim($m->where) !== '' || ! empty($m->filter) || $m->programFilter !== null;
    $quickTypes = ['FullTime', 'PartTime', 'Internship'];
    $count = $m->board->count();
?>
<?php $__env->startSection('content'); ?>
<section class="page-container jobs-page jobs28 jobs29">
    <header class="jobs-head j28-head">
        <div class="j28-hero jm54-banner"><div class="jm54-copy"><div class="j28-intro"><p class="j28-kicker">WCC · JOBMATCHAI · JOBS</p><h1>Discover your next opportunity.</h1><p>Browse WCC vacancies, external openings and career paths that fit your skills and academic program.</p><div class="j29-actions"><a href="#j28-search" class="j28-cta">Find jobs</a><a href="/portal/recommendations" class="j29-outline">Explore job matches</a></div></div></div><div class="jm54-art" aria-hidden="true"><div class="jm54-robot"><?php echo $__env->make('partials.career-guide-mascot', ['mood' => 'workspace'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div><div class="jm54-greeting"><strong>Hi, I’m Jay-Jay!</strong><p>I’m here to help you take your next step.</p></div></div></div>
        <div class="j28-summary" aria-label="Opportunity overview">
            <div><span class="j29-stat-icon"><?php echo e(jm_icon('briefcase')); ?></span><strong><?php echo e($m->error === null ? $count : '—'); ?></strong><small>WCC vacancies</small></div>
            <div><span class="j29-stat-icon"><?php echo e(jm_icon('briefcase')); ?></span><strong><?php echo e(count($examples)); ?></strong><small>Career examples</small></div>
            <div><span class="j29-stat-icon"><?php echo e(jm_icon('briefcase')); ?></span><strong><?php echo e(count(array_filter($examples, fn ($x) => $x['type'] === 'Internship'))); ?></strong><small>OJT career examples</small></div>
            <div><span class="j29-stat-icon"><?php echo e(jm_icon('briefcase')); ?></span><strong><?php echo e($m->programFilter === null && $m->external !== null && $m->external['error'] === null ? count($m->external['jobs']) : '—'); ?></strong><small>External openings</small></div>
        </div>
        <div class="j28-searchbox" id="j28-search"><p class="j28-kicker">PERSONALIZE YOUR SEARCH</p><h2>Find jobs that fit you</h2><p>Browse WCC-reviewed vacancies, external listings and clearly labeled career examples.</p>
        <?php if($m->programFilter !== null): ?>
            <p>Showing opportunities for <?php echo e(AcademicPrograms::label($m->programFilter)); ?>. <a href="/jobs?program=all">Explore all programs</a> to see cross-course vacancies and match scores.</p>
        <?php endif; ?>
        <form class="jobs-search j28-form" role="search" method="get" action="/jobs">
            <label><span>What</span><input name="q" value="<?php echo e($m->query); ?>" placeholder="Job title, skill or company" autocomplete="off"></label>
            <label><span>Where</span><input name="where" value="<?php echo e($m->where); ?>" placeholder="City or Remote" autocomplete="off"></label>
            <label><span>Job type</span><select name="type"><option value="">Any type</option><?php $__currentLoopData = Labels::TYPES; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $type => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($type); ?>" <?php if($m->filter === $type): echo 'selected'; endif; ?>><?php echo e($label); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></label>
            <label><span>Accepted course</span><select name="program"><option value="all" <?php if($m->programFilter === null): echo 'selected'; endif; ?>>All programs</option><?php $__currentLoopData = AcademicPrograms::ALL; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $code => $name): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($code); ?>" <?php if($m->programFilter === $code): echo 'selected'; endif; ?>><?php echo e($name); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></label>
            <?php if($m->sort !== 'newest'): ?><input type="hidden" name="sort" value="<?php echo e($m->sort); ?>"><?php endif; ?>
            <button class="button">Search</button>
        </form>
        <nav class="filter-chips" aria-label="Quick filters">
            <?php $__currentLoopData = $quickTypes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $type): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php ($active = $m->filter === $type); ?>
                <a href="/jobs?type=<?php echo e($active ? '' : $type); ?><?php echo e(trim($m->query) === '' ? '' : '&q='.rawurlencode($m->query)); ?>&program=<?php echo e(rawurlencode($m->programFilter ?? 'all')); ?>&where=<?php echo e(rawurlencode($m->where)); ?>&sort=<?php echo e(rawurlencode($m->sort)); ?>" aria-pressed="<?php echo e($active ? 'true' : 'false'); ?>"><?php echo e(Labels::type($type)); ?></a>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            <a href="/jobs?where=Remote&amp;program=<?php echo e($m->programFilter ?? 'all'); ?>&amp;q=<?php echo e(rawurlencode($m->query)); ?>&amp;type=<?php echo e(rawurlencode($m->filter ?? '')); ?>&amp;sort=<?php echo e(rawurlencode($m->sort)); ?>" aria-pressed="<?php echo e(strcasecmp($m->where, 'Remote') === 0 ? 'true' : 'false'); ?>">Remote</a>
        </nav>
    </div>
</header>

    <?php if($m->error): ?><p class="csharp-alert" role="alert"><?php echo e($m->error); ?></p><?php endif; ?>

    <?php if($count === 0 && count($examples) > 0): ?>
        <p role="status"><strong><?php echo e(count($examples)); ?></strong> matching career examples · <?php echo e($m->error === null ? 'No matching verified WCC vacancies.' : 'WCC vacancy availability could not be checked.'); ?> <a href="/jobs?program=all">Clear filters</a></p>
        <?php echo $__env->make('partials.career-examples', ['examples' => $examples], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <?php endif; ?>
    <?php if($count > 0 || count($examples) === 0): ?>
    <div class="jobs-toolbar">
        <p role="status"><strong><?php echo e($count); ?></strong> WCC <?php echo e($count === 1 ? 'vacancy' : 'vacancies'); ?><?php echo e(trim($m->query) === '' ? '' : ' for “'.$m->query.'”'); ?><?php echo e(trim($m->where) === '' ? '' : ' in '.$m->where); ?>

            <?php if($filtered): ?><a href="/jobs?program=all">Clear filters</a><?php endif; ?></p>
        <?php if($count > 1): ?>
            <form method="get" action="/jobs" class="jobs-sort">
                <input type="hidden" name="program" value="<?php echo e($m->programFilter ?? 'all'); ?>"><input type="hidden" name="q" value="<?php echo e($m->query); ?>"><input type="hidden" name="where" value="<?php echo e($m->where); ?>"><input type="hidden" name="type" value="<?php echo e($m->filter); ?>">
                <label>Sort by
                    <select name="sort" data-autosubmit>
                        <option value="newest" <?php if($m->sort === 'newest'): echo 'selected'; endif; ?>>Newest</option>
                        <option value="closing" <?php if($m->sort === 'closing'): echo 'selected'; endif; ?>>Closing soon</option>
                        <?php if($m->mySkills !== null || $m->matchScores !== null): ?><option value="match" <?php if($m->sort === 'match'): echo 'selected'; endif; ?>>Best match</option><?php endif; ?>
                    </select>
                </label>
                <noscript><button class="button outline">Sort</button></noscript>
            </form>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php if($count > 0): ?>
        <div class="jobs-layout">
            <div class="jobs-list">
                <?php $__currentLoopData = $m->board; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php echo $__env->make('partials.job-card', ['item' => $item, 'mySkills' => $m->mySkills, 'selected' => $m->selected && $item['job']->id === $m->selected['job']->id, 'href' => '/jobs/'.$item['job']->id, 'panelHref' => $m->jobsUrl($item['job']->id), 'score' => $m->scoreFor($item['job']->id)], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
            <?php if($m->selected): ?>
                <aside class="jobs-panel card" aria-label="Selected job">
                    <?php echo $__env->make('partials.job-detail', ['job' => $m->selected['job'], 'company' => $m->selected['company'], 'industry' => $m->selected['industry'], 'skills' => $m->selected['skills'], 'mySkills' => $m->mySkills, 'panel' => true, 'score' => $m->scoreFor($m->selected['job']->id), 'published' => true], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                </aside>
            <?php endif; ?>
        </div>
    <?php elseif($m->error === null && count($examples) === 0 && ($m->external === null || count($m->external['jobs']) === 0)): ?>
        <div class="card empty jobs-empty j28-empty"><span class="j28-empty-icon" aria-hidden="true"><?php echo e(jm_icon('briefcase')); ?></span>
            <?php if($filtered): ?>
                <h2>No WCC vacancies match your search</h2>
                <p>Try fewer words, another location or any job type.</p>
                <a class="button outline" href="/jobs?program=all">Clear filters</a>
            <?php else: ?>
                <h2>No vacancies are published right now</h2>
                <p>New WCC vacancies appear after Placement Office approval. Try another search or explore career paths.</p>
            <?php endif; ?>
        <a class="button outline" href="/jobs?program=all">Browse all programs</a>
        </div>
    <?php endif; ?>

    <?php if($count > 0): ?> <?php echo $__env->make('partials.career-examples', ['examples' => $examples], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?> <?php endif; ?>
    <?php if($m->programFilter !== null): ?><p>External openings are not included in course-filtered results because their accepted programs are not verified. <a href="/jobs?program=all&amp;q=<?php echo e(rawurlencode($m->query)); ?>&amp;where=<?php echo e(rawurlencode($m->where)); ?>&amp;type=<?php echo e(rawurlencode($m->filter ?? '')); ?>#remote-title">Search external openings with these keywords</a>.</p><?php endif; ?>
    <?php if($m->external !== null && $m->programFilter === null): ?>
        <?php echo $__env->make('partials.external-jobs', ['m' => $m, 'limit' => null], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <?php endif; ?>
    <?php if($m->programFilter === null && $m->external !== null && $m->external['error'] === null && count($m->external['jobs']) > 0): ?>
        <section class="j29-companies" aria-label="Companies in external results">
            <div class="j29-section-head"><div><h2>Companies in external results</h2><p>Listed by Remotive · Not WCC verified.</p></div><a href="/employers">See employers →</a></div>
            <div class="j29-company-grid">
                <?php $__currentLoopData = collect($m->external['jobs'])->pluck('company')->unique(fn ($c) => mb_strtolower($c))->take(12); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $company): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <a href="/jobs?program=all&amp;q=<?php echo e(rawurlencode($company)); ?>#remote-title" class="j29-company"><?php echo $__env->make('partials.job-company-logo', ['company' => $company], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><strong><?php echo e($company); ?></strong></a>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
        </section>
    <?php endif; ?>
    <aside class="j28-help"><div><p class="j28-kicker">CAREER GUIDANCE</p><h2>Not sure where to start?</h2><p>Explore your options with Jay-Jay or learn how to prepare for your next application.</p></div><a class="button outline" href="/getting-started">Getting started</a></aside>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/user/gh-jobmatchai-laravel/resources/views/home/jobs.blade.php ENDPATH**/ ?>