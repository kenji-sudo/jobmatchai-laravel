<?php $__env->startSection('title', 'Register'); ?>
<?php
    use App\Rules\PersonName;
    $verificationId = old('VerificationId', '');
    $codeRequested = trim((string) $verificationId) !== '';
    $roleValue = (string) old('Role', '1');
    $roleValue = ['Student' => '1', 'Alumni' => '2', 'Employer' => '3'][$roleValue] ?? $roleValue;
?>
<?php $__env->startSection('content'); ?>
<section class="jm-future-registration <?php echo e($codeRequested ? 'jm-registration-details' : 'jm-registration-email'); ?>" data-jm-register>
    <aside class="jm-future-hero">
        <div class="jm-hero-sticky">
            <img class="jm-campus-photo" src="/images/jobmatch/current/campus.jpg" alt="World Citi Colleges Quezon City campus">
            <div class="jm-hero-shade"></div>
            <div class="jm-hero-heading"><strong>WCC JobMatch<span>AI</span></strong><p>Career opportunities for<br>the WCC community</p></div>
            <div class="jm-hero-bottom">
                <div class="jm-hero-benefits">
                    <span><?php echo e(jm_icon('briefcase')); ?> Discover opportunities</span>
                    <span><?php echo e(jm_icon('chart')); ?> Build your career path</span>
                    <span><?php echo e(jm_icon('team')); ?> Connect with industry partners</span>
                </div>
                <div class="jm-hero-jay" data-registration-mood="happy"><p data-jm-jay-text>Hi! I'm Jay-Jay, your career buddy at WCC!</p><?php echo e(jm_robot()); ?></div>
            </div>
        </div>
    </aside>
    <div class="jm-future-form">
        <ol class="jm-stepper" aria-label="Registration progress"><li data-step="1" class="<?php echo e($codeRequested ? 'done' : 'active'); ?>"><b>1</b> Account details</li><li data-step="2" class="<?php echo e($codeRequested ? 'active' : ''); ?>"><b>2</b> Verify account</li><li data-step="3"><b>3</b> Complete</li></ol>
        <h1>Create your account</h1><p class="jm-register-intro">Choose your account type, provide your information, and verify your email at the final step.</p>
        <?php echo $__env->make('partials.validation-summary', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <form method="post" action="/register" class="jm-new-register-form" data-code-url="/registration/code">
            <?php echo csrf_field(); ?>
            <fieldset class="jm-register-section"><legend>Account type</legend>
                <div class="jm-role-choices">
                <?php $__currentLoopData = [['1', 'Student', 'graduation', 'Currently enrolled at WCC'], ['2', 'Alumni', 'certificate', 'A WCC graduate'], ['3', 'Employer', 'briefcase', 'Company or hiring partner']]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$value, $name, $icon, $description]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <label class="jm-role-choice jm-choice-<?php echo e($value); ?>"><input type="radio" name="Role" value="<?php echo e($value); ?>" <?php if($roleValue === $value): echo 'checked'; endif; ?> required><span class="jm-choice-body"><?php echo e(jm_icon($icon)); ?><span><strong><?php echo e($name); ?></strong><small><?php echo e($description); ?></small></span></span></label>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
            </fieldset>
            <fieldset class="jm-register-section"><legend>Personal information</legend><div class="jm-fields-three">
                <label>First name<small class="jm-hint">Letters and single spaces only</small> <input id="FirstName" name="FirstName" value="<?php echo e(old('FirstName')); ?>" required maxlength="100" data-person-name pattern="<?php echo e(PersonName::HTML_PATTERN); ?>" title="Letters and single spaces only. Numbers and symbols are not allowed." autocomplete="given-name"><?php $__errorArgs = ['FirstName'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><span class="field-validation-error"><?php echo e($message); ?></span><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?></label>
                <label>Middle name (optional)<input id="MiddleName" name="MiddleName" value="<?php echo e(old('MiddleName')); ?>" maxlength="100" data-person-name pattern="<?php echo e(PersonName::HTML_PATTERN); ?>" title="Letters and single spaces only. Numbers and symbols are not allowed." autocomplete="additional-name"><?php $__errorArgs = ['MiddleName'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><span class="field-validation-error"><?php echo e($message); ?></span><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?></label>
                <label>Last name <input id="LastName" name="LastName" value="<?php echo e(old('LastName')); ?>" required maxlength="100" data-person-name pattern="<?php echo e(PersonName::HTML_PATTERN); ?>" title="Letters and single spaces only. Numbers and symbols are not allowed." autocomplete="family-name"><?php $__errorArgs = ['LastName'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><span class="field-validation-error"><?php echo e($message); ?></span><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?></label>
            </div></fieldset>
            <div class="jm-role-details" data-role-details="1"><strong>Student career details</strong><label>Course / Program (optional)<select id="Program" name="Program"><option value="">Choose your program later</option><?php $__currentLoopData = \App\Support\AcademicPrograms::ALL; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $code => $name): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($code); ?>" <?php if(old('Program') === $code): echo 'selected'; endif; ?>><?php echo e($name); ?> (<?php echo e($code); ?>)</option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></label><small>School records are verified separately by authorized staff.</small></div>
            <div class="jm-role-details" data-role-details="2" hidden><strong>Alumni career details</strong><p>Set up your graduate program and career information after registration.</p></div>
            <div class="jm-role-details" data-role-details="3" hidden><strong>Employer details</strong><p>Complete your company profile and employer verification after registration.</p></div>
            <fieldset class="jm-register-section"><legend>Account contact &amp; security</legend>
                <label>Email address<input id="Email" name="Email" value="<?php echo e(old('Email')); ?>" type="email" required maxlength="255" autocomplete="email"></label>
                <div class="jm-fields-two"><label>Password <span class="jm-password-wrap"><input id="Password" name="Password" type="password" minlength="8" maxlength="100" required autocomplete="new-password"><button type="button" data-show-password aria-label="Show password"><?php echo e(jm_icon('eye')); ?></button></span></label><label>Confirm password<input id="ConfirmPassword" name="ConfirmPassword" type="password" minlength="8" maxlength="100" required autocomplete="new-password"></label></div>
                <div class="jm-password-meter" aria-hidden="true"><span></span></div><small data-password-hint>Use at least eight characters.</small>
                <label class="jm-consent"><input name="PrivacyAccepted" type="checkbox" value="true" <?php if(old('PrivacyAccepted')): echo 'checked'; endif; ?> required> <span>I agree to the <a href="/privacy">Privacy Notice</a>.</span></label>
            </fieldset>
            <div class="jm-final-code"><strong><?php echo e(jm_icon('certificate')); ?> Verify your email</strong><p>Send a six-digit code to your email after completing your details. Codes expire in 10 minutes.</p>
                <input id="VerificationId" name="VerificationId" type="hidden" value="<?php echo e($verificationId); ?>">
                <div data-code-status role="status" aria-live="polite"><?php echo e($codeRequested ? 'Enter the latest code sent to your email.' : ''); ?></div>
                <small>Already have an account? <a href="/login">Sign in</a> or <a href="/forgot-password">reset your password</a>.</small>
                <label class="jm-code-label" data-code-entry <?php if(! $codeRequested): ?> hidden <?php endif; ?>>Email verification code<input id="VerificationCode" name="VerificationCode" class="jm-six-code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="<?php echo e($codeRequested ? 'one-time-code' : 'off'); ?>" <?php if(! $codeRequested): echo 'disabled'; endif; ?> required></label>
                <button type="button" class="button outline" data-send-code><?php echo e($codeRequested ? 'Resend code' : 'Send verification code'); ?></button>
                <small data-code-timer></small><noscript>Enable JavaScript to request your email verification code.</noscript>
                <p class="jm-security-note">Never share your code. A successful resend invalidates previous codes.</p>
            </div>
            <div class="jm-register-actions"><a href="/login">Back to Login</a><button type="submit" class="button" data-create-account <?php if(! $codeRequested): echo 'disabled'; endif; ?>>Create account →</button></div>
        </form>
        <a class="jm-register-help" href="/getting-started#register-guide">Registration guide</a>
    </div>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/user/gh-jobmatchai-laravel/resources/views/account/register.blade.php ENDPATH**/ ?>