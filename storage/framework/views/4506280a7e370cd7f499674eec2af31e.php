
<?php if(count($examples) > 0): ?>
    <section class="remote-section" aria-label="Career examples" style="margin-block:2rem">
        <div class="remote-head"><div><p class="eyebrow">Career exploration</p><h2>Explore career opportunities (<?php echo e(count($examples)); ?>)</h2><p>Illustrative job postings for career planning. These are not active vacancies or offers from employers.</p></div></div>
        <div class="remote-grid">
        <?php $__currentLoopData = $examples; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <article class="job-item external" style="align-items:flex-start">
                <span class="job-logo" aria-hidden="true"><?php echo e(jm_icon('briefcase')); ?></span>
                <div class="job-item-body">
                    <p class="eyebrow">Career example · Not hiring</p>
                    <h3><?php echo e($item['title']); ?></h3>
                    <p class="job-company"><?php echo e(\App\Support\AcademicPrograms::label($item['program'])); ?></p>
                    <p class="job-meta"><?php echo e($item['location']); ?> · <?php echo e(\App\Support\Labels::type($item['type'])); ?></p>
                    <details><summary>Role details and skills</summary>
                        <p>Explore typical responsibilities and develop the following skills for this career path.</p>
                        <ul class="skill-tags"><?php $__currentLoopData = $item['skills']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $skill): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><li><?php echo e($skill); ?></li><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></ul>
                        <?php if($item['type'] === 'Internship'): ?><p>School endorsement, an approved training agreement and supervision are required for actual OJT.</p><?php endif; ?>
                        <p>Check real employer requirements, including any required professional license, before applying elsewhere.</p>
                    </details>
                    <a class="button outline" href="/jobs?program=<?php echo e($item['program']); ?>&amp;type=<?php echo e($item['type']); ?>&amp;q=<?php echo e(rawurlencode($item['title'])); ?>">Search verified jobs for this role</a>
                    <a href="/jobs?program=all&amp;q=<?php echo e(rawurlencode($item['title'])); ?>#remote-title">Search external openings</a>
                </div>
            </article>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    </section>
<?php endif; ?>
<?php /**PATH /home/user/gh-jobmatchai-laravel/resources/views/partials/career-examples.blade.php ENDPATH**/ ?>