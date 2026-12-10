<?php if($errors->any()): ?>
<div class="csharp-alert validation-summary-errors" role="alert"><ul><?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $message): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><li><?php echo e($message); ?></li><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></ul></div>
<?php endif; ?>
<?php /**PATH /home/user/gh-jobmatchai-laravel/resources/views/partials/validation-summary.blade.php ENDPATH**/ ?>