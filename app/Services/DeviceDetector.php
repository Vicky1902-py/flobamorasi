<?php

namespace App\Services;

use Illuminate\Http\Request;

class DeviceDetector
{
    public const SESSION_KEY = 'flobamorasi_view_mode';

    /**
     * Determine whether the incoming request should render the mobile app view layer.
     */
    public static function isMobile(Request $request): bool
    {
        $requestedMode = strtolower((string) $request->query('view_mode', ''));

        if ($request->hasSession()) {
            if ($requestedMode === 'auto') {
                $request->session()->forget(self::SESSION_KEY);
            } elseif (in_array($requestedMode, ['mobile', 'desktop'], true)) {
                $request->session()->put(self::SESSION_KEY, $requestedMode);
            }

            $sessionMode = $request->session()->get(self::SESSION_KEY);
            if ($sessionMode === 'mobile') {
                return true;
            }
            if ($sessionMode === 'desktop') {
                return false;
            }
        } elseif (in_array($requestedMode, ['mobile', 'desktop'], true)) {
            return $requestedMode === 'mobile';
        }

        if ($request->header('Sec-CH-UA-Mobile') === '?1') {
            return true;
        }

        $ua = (string) $request->userAgent();
        if ($ua === '') {
            return false;
        }

        // Cocokkan perangkat ponsel (Android Mobile, iPhone, iPod, Opera Mini, dll.)
        return (bool) preg_match(
            '/android.*mobile|iphone|ipod|blackberry|iemobile|opera mini|opera mobi|windows phone|mobile safari|webos|fennec|maemo|symbian|ucbrowser|miuibrowser/i',
            $ua
        );
    }
}
