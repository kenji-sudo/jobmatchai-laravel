
<?php
    $feed = $m->external;
    $limit = $limit ?? null;
    $jobs = $limit ? array_slice($feed['jobs'], 0, $limit) : $feed['jobs'];
    $typeLabel = fn ($t) => ['FullTime' => 'Full-time', 'PartTime' => 'Part-time'][$t] ?? $t;
?>
<section class="remote-section" aria-labelledby="remote-title">
    <div class="remote-head">
        <div>
            <h2 id="remote-title">Remote openings from other sites</h2>
            <p>Listed by <a href="https://remotive.com/remote-jobs" target="_blank" rel="noopener noreferrer">Remotive</a>, not reviewed by the Placement Office. <?php echo e($m->showAllRemote ? 'Showing every location.' : 'Showing roles open to applicants in the Philippines or worldwide.'); ?> Checked <?php echo e(\Illuminate\Support\Carbon::createFromTimestamp($feed['checked_at'], 'Asia/Manila')->format('M j, g:i A')); ?> PHT.</p>
        </div>
        <?php if($limit === null && ($m->hiddenRemote > 0 || $m->showAllRemote)): ?>
            <a class="button outline" href="<?php echo e($m->jobsUrl(null, ! $m->showAllRemote)); ?>"><?php echo e($m->showAllRemote ? 'Only roles open to the Philippines' : 'Show all locations (+'.$m->hiddenRemote.')'); ?></a>
        <?php elseif($limit !== null): ?>
            <a class="button outline" href="/jobs?program=all#remote-title">See all remote openings</a>
        <?php endif; ?>
    </div>
    <?php if($feed['error']): ?><p role="status"><?php echo e($feed['error']); ?></p><?php endif; ?>
    <?php if(count($jobs) === 0 && ! $feed['error']): ?><p>No remote openings match right now.</p><?php endif; ?>
    <div class="remote-grid">
        <?php $__currentLoopData = $jobs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $job): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <article class="job-item external">
                <?php echo $__env->make('partials.job-company-logo', ['company' => $job['company']], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                <div class="job-item-body">
                    <h3><a class="job-item-link" href="<?php echo e($job['url']); ?>" target="_blank" rel="noopener noreferrer"><?php echo e($job['title']); ?><span class="sr-only"> (opens Remotive in a new tab)</span></a></h3>
                    <p class="job-company"><?php echo e($job['company']); ?></p>
                    <p class="job-meta"><?php echo e(trim($job['location']) === '' ? 'Location not stated' : $job['location']); ?> · <?php echo e($typeLabel($job['type'])); ?><?php echo e(trim($job['salary']) === '' ? '' : ' · '.$job['salary']); ?></p>
                    <p class="job-foot"><span>Published <?php echo e(date('M j, Y', $job['published'])); ?></span><span class="external-tag">External ↗</span></p>
                    <a class="button outline j29-external-action" href="<?php echo e($job['url']); ?>" target="_blank" rel="noopener noreferrer">View original listing ↗</a>
                </div>
            </article>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>
</section>
<?php /**PATH /home/user/gh-jobmatchai-laravel/resources/views/partials/external-jobs.blade.php ENDPATH**/ ?>