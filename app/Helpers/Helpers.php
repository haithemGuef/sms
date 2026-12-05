<?php

namespace App\Helpers;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Str;

class Helpers
{
    public static function appClasses(): array
    {
        $data = array_merge([
            'myLayout' => 'vertical',
            'myTheme' => 'theme-default',
            'myStyle' => 'light',
            'myRTLSupport' => true,
            'myRTLMode' => false,
            'hasCustomizer' => true,
            'showDropdownOnHover' => true,
            'displayCustomizer' => false,
            'contentLayout' => 'compact',
            'headerType' => 'fixed',
            'navbarType' => 'fixed',
            'menuFixed' => true,
            'menuCollapsed' => false,
            'footerFixed' => false,
            'customizerControls' => [
                'rtl',
                'style',
                'headerType',
                'contentLayout',
                'layoutCollapsed',
                'showDropdownOnHover',
                'layoutNavbarOptions',
                'themes',
            ],
        ], config('custom.custom', []));

        $styleVal = $data['myStyle'] === 'dark' ? 'dark' : 'light';
        $styleUpdatedVal = $data['myStyle'] === 'dark' ? 'dark' : $data['myStyle'];
        $isAdmin = ! Str::contains($data['myLayout'], 'front');
        $modeCookieName = $isAdmin ? 'admin-mode' : 'front-mode';
        $colorPrefCookieName = $isAdmin ? 'admin-colorPref' : 'front-colorPref';

        if ($data['myLayout'] !== 'blank' && isset($_COOKIE[$modeCookieName])) {
            $styleVal = $_COOKIE[$modeCookieName];
            if ($styleVal === 'system') {
                $styleVal = $_COOKIE[$colorPrefCookieName] ?? 'light';
            }
            $styleUpdatedVal = $_COOKIE[$modeCookieName];
        }

        $themeVal = $_COOKIE['theme'] ?? $data['myTheme'];
        $directionVal = isset($_COOKIE['direction']) && $_COOKIE['direction'] === 'true' ? 'rtl' : 'ltr';

        $layoutClasses = [
            'layout' => $data['myLayout'],
            'theme' => $themeVal,
            'themeOpt' => $data['myTheme'],
            'style' => $styleVal,
            'styleOpt' => $data['myStyle'],
            'styleOptVal' => $styleUpdatedVal,
            'rtlSupport' => '/rtl',
            'rtlMode' => 'ltr',
            'textDirection' => $directionVal,
            'menuCollapsed' => $data['menuCollapsed'] ? 'layout-menu-collapsed' : '',
            'hasCustomizer' => (bool) $data['hasCustomizer'],
            'showDropdownOnHover' => (bool) $data['showDropdownOnHover'],
            'displayCustomizer' => (bool) $data['displayCustomizer'],
            'contentLayout' => $data['contentLayout'],
            'headerType' => $data['headerType'] === 'fixed' ? 'layout-menu-fixed' : '',
            'navbarType' => match ($data['navbarType']) {
                'static' => '',
                'hidden' => 'layout-navbar-hidden',
                default => 'layout-navbar-fixed',
            },
            'menuFixed' => $data['menuFixed'] ? 'layout-menu-fixed' : '',
            'footerFixed' => $data['footerFixed'] ? 'layout-footer-fixed' : '',
            'customizerControls' => $data['customizerControls'],
        ];

        $layoutClasses['rtlSupport'] = $data['myRTLSupport'] && $directionVal === 'rtl' ? '/rtl' : '';

        return $layoutClasses;
    }

    public static function updatePageConfig(array $pageConfigs): void
    {
        foreach ($pageConfigs as $config => $val) {
            Config::set('custom.custom.'.$config, $val);
        }
    }

    public static function badge(string $value): ?string
    {
        $text = strtolower(trim($value));
        if ($text === '' || $text === '—' || strlen($text) > 32) {
            return null;
        }

        foreach (['disabled', 'reject', 'absent', 'fail', 'inactive', 'hold', 'blocked'] as $word) {
            if (str_contains($text, $word)) {
                return 'bg-label-danger';
            }
        }
        foreach (['pending', 'draft', 'late', 'partial', 'waiting', 'planned', 'sample'] as $word) {
            if (str_contains($text, $word)) {
                return 'bg-label-warning';
            }
        }
        foreach (['published', 'released', 'approved', 'present', 'passed', 'finalized', 'available', 'active', 'complete', 'verified'] as $word) {
            if (str_contains($text, $word)) {
                return 'bg-label-success';
            }
        }
        foreach (['recorded', 'submitted', 'open', 'current', 'manual'] as $word) {
            if ($text === $word || str_starts_with($text, $word.' ')) {
                return 'bg-label-info';
            }
        }

        return null;
    }
}
