<link rel="stylesheet" href="<?php echo e(asset('css/vendor.css?v='.$asset_v), false); ?>">

<?php if( in_array(session()->get('user.language', config('app.locale')), config('constants.langs_rtl')) ): ?>
<link rel="stylesheet" href="<?php echo e(asset('css/rtl.css?v='.$asset_v), false); ?>">
<?php endif; ?>

<?php echo $__env->yieldContent('css'); ?>

<?php
    $theme_css = \App\Helpers\ThemeHelper::getThemeCss() . \App\Helpers\ThemeHelper::getLoginBackgroundCss();
?>
<?php echo !empty($theme_css) ? '<style type="text/css">' . $theme_css . '</style>' : ''; ?>


<!-- app css -->
<link rel="stylesheet" href="<?php echo e(asset('css/app.css?v='.$asset_v), false); ?>">

<?php if(isset($pos_layout) && $pos_layout): ?>
<style type="text/css">
	.content{
		padding-bottom: 0px !important;
	}
</style>
<?php endif; ?>

<?php if(!empty($__system_settings['additional_css'])): ?>
    <?php echo '<style type="text/css">' . e($__system_settings['additional_css']) . '</style>'; ?>
<?php endif; ?>
<?php /**PATH C:\Users\Administrator\Desktop\Nova pasta\Nexora-new-erro 500\Nexora\resources\views/layouts/partials/css.blade.php ENDPATH**/ ?>