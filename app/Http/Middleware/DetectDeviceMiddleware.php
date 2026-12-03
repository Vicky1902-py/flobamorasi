<?php

namespace App\Http\Middleware;

use App\Services\DeviceDetector;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class DetectDeviceMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $isMobile = DeviceDetector::isMobile($request);

        $finder = View::getFinder();
        if (method_exists($finder, 'flush')) {
            $finder->flush();
        }

        $mobilePath = realpath(resource_path('views/mobile')) ?: resource_path('views/mobile');
        $basePaths = array_values(array_filter(
            $finder->getPaths(),
            fn ($path) => $path !== $mobilePath
        ));

        if ($isMobile && is_dir($mobilePath)) {
            $finder->setPaths(array_merge([$mobilePath], $basePaths));
        } else {
            $finder->setPaths($basePaths);
        }

        View::share('is_mobile_device', $isMobile);

        return $next($request);
    }
}
