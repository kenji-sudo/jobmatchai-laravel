<?php $__env->startSection('title', 'Home'); ?>
<?php $__env->startSection('content'); ?>

<div class="home34">
    <section class="stitch-hero jm-home-hero">
        <aside class="jm-home-campus" aria-label="World Citi Colleges Quezon City Campus">
            <img class="jm-home-photo" src="/images/jobmatch/current/campus.jpg" alt="World Citi Colleges campus building" fetchpriority="high">
            <div class="jm-home-shade" aria-hidden="true"></div>
            <div class="jm-home-campus-heading"><strong>WCC JobMatch<span>AI</span></strong><p>Career opportunities for the WCC community</p></div>
            <div class="jm-home-campus-bottom">
                <div class="jm-home-benefits">
                    <span><?php echo e(jm_icon('briefcase')); ?> Discover opportunities</span>
                    <span><?php echo e(jm_icon('chart')); ?> Build your career path</span>
                    <span><?php echo e(jm_icon('team')); ?> Connect with employers</span>
                </div>
                <div class="jm-hero-jay jm-home-jay" data-registration-mood="happy"><p>Ready for your next chapter?</p><?php echo e(jm_robot()); ?></div>
            </div>
        </aside>
        <div class="hero-copy">
            <span class="overline">WCC JOBMATCHAI · CAREER PORTAL</span>
            <?php if(config('jobmatch.demo_banner')): ?><p class="jm-home-demo-note" role="status">Defense preview · Fictional vacancies. Do not upload real personal documents.</p><?php endif; ?>
            <h1>
                Your future starts
                <br>
                <span>with the right opportunity.</span>
            </h1>
            <p>Discover opportunities aligned with your course, skills and goals. Connect with employers and get career-ready with Jay-Jay, your AI career assistant.</p>
            <form method="get" action="/jobs" class="search-bar">
<label class="sr-only" for="hero-q">Search jobs</label>
<input id="hero-q" name="q" placeholder="Job title, skill or company">
<label class="sr-only" for="hero-type">Employment type</label>
<select id="hero-type" name="type">
<option value="">All employment types</option>
<?php $__currentLoopData = \App\Support\Labels::TYPES; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $type => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($type); ?>"><?php echo e($label); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</select>
<button class="button">Find Jobs</button>
</form>
            <div class="hero-quick-links">
                <span>Explore:</span>
                <a href="/jobs?type=FullTime">Full-time jobs</a>
                <a href="/jobs?type=PartTime">Part-time jobs</a>
                <a href="/jobs?type=Internship">Internship / OJT</a>
                <a href="/skills">Browse skills</a>
                <a href="/assistant">Ask Jay-Jay</a>
            </div>
        </div>
    </section>
    <section class="stitch-section jm-home-paths" aria-label="Career pathways">
    <div class="jm-action-grid">
        <a href="/jobs"><?php echo e(jm_icon('briefcase')); ?><strong>Discover opportunities</strong><span>Browse approved vacancies and external listings.</span></a>
        <a href="/skills"><?php echo e(jm_icon('skills')); ?><strong>Build your skills</strong><span>Explore competencies across WCC programs.</span></a>
        <a href="/employers"><?php echo e(jm_icon('team')); ?><strong>Meet employers</strong><span>Explore company profiles and hiring opportunities.</span></a>
        <a href="/getting-started"><?php echo e(jm_icon('info')); ?><strong>Get career-ready</strong><span>Learn how to use the portal and apply safely.</span></a>
    </div>
</section>
    <div class="page-container home34-listings">
        <?php if($m->external !== null): ?>
            <?php echo $__env->make('partials.external-jobs', ['m' => $m, 'limit' => 6], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <?php else: ?>
            <section class="remote-section"><h2>Remote openings from other sites</h2><p>External listings are currently unavailable. <a href="/jobs?program=all&amp;where=Remote">Browse remote jobs</a>.</p></section>
        <?php endif; ?>
        <?php echo $__env->make('partials.career-examples', ['examples' => $examples], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <div class="home34-more"><a class="button outline" href="/jobs?program=all">Explore all career opportunities →</a></div>
    </div>
    <?php if($m->board->isNotEmpty()): ?>
        <section class="stitch-section">
            <div class="section-heading"><div><span class="overline">WCC JOB BOARD</span><h2>Verified WCC vacancies</h2><p>Approved employer listings.</p></div><a class="button outline" href="/jobs?program=all">View all jobs</a></div>
            <div class="featured-jobs">
                <?php $__currentLoopData = $m->board; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php echo $__env->make('partials.job-card', ['item' => $item, 'mySkills' => $m->mySkills, 'selected' => false, 'href' => '/jobs/'.$item['job']->id, 'panelHref' => null, 'score' => $m->scoreFor($item['job']->id)], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
        </section>
    <?php endif; ?>
    <?php if($m->error): ?><p class="csharp-alert" role="alert"><?php echo e($m->error); ?></p><?php endif; ?>
    <section class="stitch-section home34-roadmap" aria-labelledby="home34-roadmap-title">
        <div class="home34-roadmap-head">
            <div><span class="overline">YOUR NEXT CHAPTER</span><h2 id="home34-roadmap-title">A clearer path to your career</h2><p>Three simple steps to get career-ready with WCC JobMatchAI.</p></div>
            <div class="home34-roadmap-mascot" data-registration-mood="happy"><?php echo e(jm_robot()); ?></div>
        </div>
        <div class="home34-steps">
            <a href="/getting-started"><span class="home34-step-number">01</span><h3>Get career-ready</h3><p>Learn how to create your profile and prepare your resume.</p><strong>Getting started →</strong></a>
            <a href="/jobs"><span class="home34-step-number">02</span><h3>Find your opportunity</h3><p>Explore full-time, part-time and internship roles.</p><strong>Find jobs →</strong></a>
            <a href="/assistant"><span class="home34-step-number">03</span><h3>Prepare with Jay-Jay</h3><p>Practice interviews and plan your next career step.</p><strong>Ask Jay-Jay →</strong></a>
        </div>
    </section>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/user/gh-jobmatchai-laravel/resources/views/home/index.blade.php ENDPATH**/ ?>