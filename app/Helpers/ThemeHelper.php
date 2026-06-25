<?php

namespace App\Helpers;

class ThemeHelper
{
    /**
     * Generate dynamic CSS for the application theme.
     * 
     * @return string
     */
    public static function getThemeCss()
    {
        // Mapeamento de cores para garantir aplicação visual correta
        $business_theme_color = session('business.theme_color');
        $theme_skin_color = !empty($business_theme_color) ? $business_theme_color : 'blue-light';
        
        $theme_colors_map = [
            'blue' => '#3c8dbc',
            'blue-light' => '#3c8dbc',
            'purple' => '#605ca8',
            'purple-light' => '#605ca8',
            'green' => '#00a65a',
            'green-light' => '#00a65a',
            'red' => '#dd4b39',
            'red-light' => '#dd4b39',
            'yellow' => '#f39c12',
            'yellow-light' => '#f39c12',
            'black' => '#222d32',
            'black-light' => '#ffffff',
        ];
        
        // Return empty if color not found (security/validity check)
        if (!array_key_exists($theme_skin_color, $theme_colors_map)) {
            return '';
        }

        $active_color_code = $theme_colors_map[$theme_skin_color];
        
        // Define text color based on background luminance/theme (simplified)
        $sidebar_text_color = ($theme_skin_color == 'black-light') ? '#000000' : '#ffffff';
        // $sidebar_hover_bg = ($theme_skin_color == 'black-light') ? '#f4f4f5' : 'rgba(0,0,0,0.1)'; // Not used in CSS below but kept for reference

        // Build CSS string
        // We use heredoc or concatenation. Since this is PHP, no Blade/CSS linter issues.
        $css = "
        /* Navbar e Logo */
        .skin-{$theme_skin_color} .main-header .navbar {
            background-color: {$active_color_code} !important;
        }
        .skin-{$theme_skin_color} .main-header .logo {
            background-color: {$active_color_code} !important;
            color: #fff !important;
            border-bottom: 0 solid transparent !important;
        }
        .skin-{$theme_skin_color} .main-header .logo:hover {
            background-color: {$active_color_code} !important;
        }
        
        /* Sidebar Toggle */
        .skin-{$theme_skin_color} .main-header .navbar .sidebar-toggle {
            color: #fff !important;
            background-color: {$active_color_code} !important;
        }
        .skin-{$theme_skin_color} .main-header .navbar .sidebar-toggle:hover {
            background-color: rgba(0,0,0,0.1) !important;
        }

        /* Sidebar Background - Aplica a cor do tema em toda a sidebar */
        .skin-{$theme_skin_color} .main-sidebar, 
        .skin-{$theme_skin_color} .left-side,
        .skin-{$theme_skin_color} .wrapper {
            background-color: {$active_color_code} !important;
        }

        /* Sidebar Text Color */
        .skin-{$theme_skin_color} .sidebar-menu > li > a,
        .skin-{$theme_skin_color} .sidebar a {
            color: {$sidebar_text_color} !important;
        }
        
        /* Sidebar Header/Labels */
        .skin-{$theme_skin_color} .sidebar-menu > li.header {
            color: {$sidebar_text_color} !important;
            background-color: rgba(0,0,0,0.2) !important;
        }

        /* Sidebar Active Items Highlight - Unificado */
        .skin-{$theme_skin_color} .sidebar-menu > li.active > a,
        .skin-{$theme_skin_color} .sidebar-menu > li:hover > a,
        .skin-{$theme_skin_color} .sidebar-menu > li.menu-open > a {
            background-color: rgba(0,0,0,0.2) !important; /* Ligeiramente mais escuro para destaque */
            color: {$sidebar_text_color} !important;
            border-left-color: transparent !important;
        }
        
        /* Treeview Menu Background */
        .skin-{$theme_skin_color} .sidebar-menu > li > .treeview-menu {
            background-color: rgba(0,0,0,0.1) !important;
        }
        
        /* Submenu Items */
        .skin-{$theme_skin_color} .treeview-menu > li > a {
            color: {$sidebar_text_color} !important;
            opacity: 0.8;
        }
        .skin-{$theme_skin_color} .treeview-menu > li.active > a,
        .skin-{$theme_skin_color} .treeview-menu > li > a:hover {
            color: {$sidebar_text_color} !important;
            font-weight: bold;
            opacity: 1;
        }

        /* User Panel adjustments */
        .skin-{$theme_skin_color} .user-panel > .info, .skin-{$theme_skin_color} .user-panel > .info > a {
             color: {$sidebar_text_color} !important;
        }

        /* List Group Item Active - Aplica a cor do tema no item selecionado */
        .skin-{$theme_skin_color} .list-group-item.active {
            background-color: {$active_color_code} !important;
            border-color: {$active_color_code} !important;
            color: #fff !important;
        }
        .skin-{$theme_skin_color} .list-group-item.active:hover {
            background-color: {$active_color_code} !important;
            border-color: {$active_color_code} !important;
        }
        ";

        return $css;
    }

    /**
     * Generate dynamic CSS for login/home background.
     * 
     * @return string
     */
    public static function getLoginBackgroundCss()
    {
        $images = ["home-bg.jpg", "home-bg1.png", "home-bg2.png", "home-bg3.png"];
        $backHome = $images[rand(0, sizeof($images)-1)];
        
        return "
            .left-col {
                background: linear-gradient(0deg,rgba(0, 0, 0, 0.76),rgba(51, 51, 51, 0.32)),url(../img/{$backHome}); 
                text-align: center;
                background-size: cover;
                background-position: center;
            }
        ";
    }
}
