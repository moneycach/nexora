<link rel="stylesheet" href="{{ asset('css/vendor.css?v='.$asset_v) }}">

@if( in_array(session()->get('user.language', config('app.locale')), config('constants.langs_rtl')) )
<link rel="stylesheet" href="{{ asset('css/rtl.css?v='.$asset_v) }}">
@endif

@yield('css')

@php
    $theme_css = \App\Helpers\ThemeHelper::getThemeCss() . \App\Helpers\ThemeHelper::getLoginBackgroundCss();
@endphp
{!! !empty($theme_css) ? '<style type="text/css">' . $theme_css . '</style>' : '' !!}

<!-- app css -->
<link rel="stylesheet" href="{{ asset('css/app.css?v='.$asset_v) }}">

@if(isset($pos_layout) && $pos_layout)
<style type="text/css">
	.content{
		padding-bottom: 0px !important;
	}
</style>
@endif

@if(!empty($__system_settings['additional_css']))
    @php echo '<style type="text/css">' . e($__system_settings['additional_css']) . '</style>'; @endphp
@endif
