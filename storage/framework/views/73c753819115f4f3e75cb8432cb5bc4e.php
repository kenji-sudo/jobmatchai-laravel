<?php $__env->startSection('title', 'Skills'); ?>
<?php
    $filtered = trim($m->query) !== '' || ! empty($m->filter);
    $order = array_flip(\App\Models\Skill::CATEGORIES);
    $groups = $m->skills->groupBy('category')->sortBy(fn ($g, $k) => $order[$k] ?? 99);
    $candidate = auth()->user()?->role === 'Student';
?>
<?php $__env->startSection('content'); ?>
<section class="page-container jobs-page skills30">
    <header class="s30-hero jm54-banner"><div class="jm54-copy"><div class="s30-intro">
            <p class="s30-kicker">WCC · CAREER DEVELOPMENT</p>
            <h1>Build skills.<br><span>Unlock your potential.</span></h1>
            <p>Explore the skills employers ask for, discover new strengths and prepare for your next career opportunity.</p>
            <div class="s30-actions"><a class="s30-gold" href="#s30-search">Explore skills</a><?php if($candidate): ?><a class="s30-outline" href="/portal/skills">My skills</a><?php else: ?><a class="s30-outline" href="/getting-started">Career guide</a><?php endif; ?></div>
        </div></div><div class="jm54-art" aria-hidden="true"><div class="jm54-robot"><?php echo $__env->make('partials.career-guide-mascot', ['mood' => 'workspace'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div><div class="jm54-greeting"><strong>Hi, I’m Jay-Jay!</strong><p>I’m here to help you take your next step.</p></div></div></header>
    <div class="s30-stats">
        <div><span class="s30-icon"><?php echo e(jm_icon('skills')); ?></span><strong><?php echo e($m->error === null ? $m->skills->count() : '—'); ?></strong><small><?php echo e($filtered ? 'Matching skills' : 'Skills in catalog'); ?></small></div>
        <div><span class="s30-icon"><?php echo e(jm_icon('briefcase')); ?></span><strong><?php echo e($m->error === null ? $groups->count() : '—'); ?></strong><small>Categories shown</small></div>
        <div><span class="s30-icon"><?php echo e(jm_icon('target')); ?></span><strong>All programs</strong><small>Explore across industries</small></div>
    </div>
    <section class="s30-panel" id="s30-search">
        <p class="s30-kicker">DISCOVER YOUR STRENGTHS</p><h2>Find a skill</h2>
        <form class="jobs-search skills-search s30-form" role="search" method="get" action="/skills">
            <label><span>Skill</span><input name="q" value="<?php echo e($m->query); ?>" placeholder="e.g. SQL, Customer Service" autocomplete="off"></label>
            <label><span>Category</span><select name="category"><option value="">All categories</option><?php $__currentLoopData = \App\Models\Skill::CATEGORIES; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $category): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option <?php if($m->filter === $category): echo 'selected'; endif; ?> value="<?php echo e($category); ?>"><?php echo e($category); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></label>
            <button class="button">Search</button>
        </form>
        <nav class="s30-filters" aria-label="Skill categories">
            <a href="/skills?q=<?php echo e(rawurlencode($m->query)); ?>" <?php if(empty($m->filter)): ?> aria-current="true" <?php endif; ?>>All categories</a>
            <?php $__currentLoopData = \App\Models\Skill::CATEGORIES; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $category): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <a href="/skills?q=<?php echo e(rawurlencode($m->query)); ?>&amp;category=<?php echo e($category); ?>" <?php if($m->filter === $category): ?> aria-current="true" <?php endif; ?>><?php echo e($category); ?></a>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </nav>
    </section>
    <?php if($m->error): ?><p class="csharp-alert" role="alert"><?php echo e($m->error); ?></p><?php endif; ?>
    <div class="s30-toolbar"><div><p class="s30-kicker">WCC SKILLS DIRECTORY</p><h2>Browse skills by category</h2><p role="status"><?php if($m->error === null): ?><strong><?php echo e($m->skills->count()); ?></strong> <?php echo e($m->skills->count() === 1 ? 'skill' : 'skills'); ?><?php echo e($filtered ? ' match' : ' in the catalog'); ?><?php else: ?> Catalog availability could not be checked.<?php endif; ?> <?php if($filtered): ?><a href="/skills">Clear filters</a><?php endif; ?></p></div>
        <?php if($candidate): ?><a class="button outline" href="/portal/skills">Add skills to my profile</a><?php endif; ?>
    </div>
    <?php if($m->skills->isEmpty() && $m->error === null): ?>
        <section class="s30-panel s30-empty"><div class="s30-empty-art"><?php echo $__env->make('partials.career-guide-mascot', ['mood' => 'empty'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div><div>
            <?php if(! $filtered): ?><h2>The skills catalog is empty</h2><p>The Placement Office has not added skills yet. Explore the career guide in the meantime.</p><a href="/getting-started">Getting started →</a>
            <?php else: ?><h2>No skills match this search</h2><p>Try another name or category.</p><a class="button outline" href="/skills">Clear filters</a><?php endif; ?>
        </div></section>
    <?php endif; ?>
    <?php $__currentLoopData = $groups; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $category => $group): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <details class="s30-panel s30-category" <?php if($groups->count() === 1 || $filtered || $loop->first): ?> open <?php endif; ?>>
            <summary><span class="s30-icon"><?php echo e(jm_icon('skills')); ?></span><span class="s30-category-name"><?php echo e($category); ?><small>Alphabetical directory · Select a skill to find jobs</small></span><span class="s30-count"><?php echo e($group->count()); ?> skills</span><span class="s30-chevron" aria-hidden="true">⌄</span></summary>
            <div class="s30-category-body">
                <ul class="s31-skill-grid" aria-label="Skills in this category">
                    <?php $__currentLoopData = $group->sortBy(fn ($s) => mb_strtolower($s->name)); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $skill): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <li class="s31-skill-card">
                            <a href="/jobs?q=<?php echo e(rawurlencode($skill->name)); ?>"><span class="s31-skill-name"><?php echo e($skill->name); ?></span><span class="s31-arrow" aria-hidden="true">↗</span></a>
                            <?php if(trim((string) $skill->description) !== ''): ?>
                                <details class="s30-description"><summary>Skill details</summary><p><?php echo e($skill->description); ?></p></details>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </ul>
            </div>
        </details>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    <aside class="s30-help"><div class="s30-help-art"><?php echo $__env->make('partials.career-guide-mascot', ['mood' => 'catalog'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div><div><p class="s30-kicker">A LITTLE HELP FROM JAY-JAY</p><h2>Not sure which skills to learn next?</h2><p>Explore career paths and identify skills that can help you prepare for your next opportunity.</p><a href="/assistant">Ask Jay-Jay →</a> <a href="/getting-started">Read the career guide →</a></div></aside>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/user/gh-jobmatchai-laravel/resources/views/home/skills.blade.php ENDPATH**/ ?>