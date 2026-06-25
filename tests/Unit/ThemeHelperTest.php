<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Helpers\ThemeHelper;
use Illuminate\Support\Facades\Session;

class ThemeHelperTest extends TestCase
{
    /**
     * Test theme CSS generation with default settings.
     *
     * @return void
     */
    public function test_get_theme_css_default()
    {
        // Ensure session is clean
        Session::forget('business.theme_color');
        
        $css = ThemeHelper::getThemeCss();
        
        // Default is blue-light (#3c8dbc)
        $this->assertStringContainsString('.skin-blue-light', $css);
        $this->assertStringContainsString('#3c8dbc', $css);
        $this->assertStringContainsString('.list-group-item.active', $css);
    }

    /**
     * Test theme CSS generation with specific theme.
     *
     * @return void
     */
    public function test_get_theme_css_specific()
    {
        Session::put('business.theme_color', 'red');
        
        $css = ThemeHelper::getThemeCss();
        
        $this->assertStringContainsString('.skin-red', $css);
        $this->assertStringContainsString('#dd4b39', $css);
        $this->assertStringContainsString('.list-group-item.active', $css);
    }
    
    /**
     * Test theme CSS generation with invalid theme (security check).
     *
     * @return void
     */
    public function test_get_theme_css_invalid()
    {
        Session::put('business.theme_color', 'hacker-theme');
        
        $css = ThemeHelper::getThemeCss();
        
        // Should return empty string due to validation check
        $this->assertEquals('', $css);
    }

    /**
     * Test login background CSS.
     *
     * @return void
     */
    public function test_get_login_background_css()
    {
        $css = ThemeHelper::getLoginBackgroundCss();
        
        $this->assertStringContainsString('.left-col', $css);
        $this->assertStringContainsString('background: linear-gradient', $css);
        // Check for one of the images
        $this->assertMatchesRegularExpression('/home-bg(1|2|3)?\.(jpg|png)/', $css);
    }
}
