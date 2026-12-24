<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | PWA Enabled
    |--------------------------------------------------------------------------
    |
    | When set to false, pwa:generate writes a self-unregistering service
    | worker that clears all caches and removes itself. By default the
    | PWA is disabled when APP_ENV is local, so the service worker can't
    | cache Vite dev server assets. Override this with PWA_ENABLED, for
    | example to disable it on staging or to test the PWA locally.
    |
    */

    'enabled' => (bool) env('PWA_ENABLED', env('APP_ENV') !== 'local'),

    /*
    |--------------------------------------------------------------------------
    | PWA Manifest Output Path
    |--------------------------------------------------------------------------
    |
    | This option defines the output path for the generated manifest.json file.
    | The path is relative to the public/ directory. By default, it will be
    | generated at public/manifest.json.
    |
    */

    'manifest_path' => (string) env('PWA_MANIFEST_PATH', 'manifest.json'),

    /*
    |--------------------------------------------------------------------------
    | PWA Service Worker Ignored Paths
    |--------------------------------------------------------------------------
    |
    | Define URL path prefixes that the service worker should never intercept
    | or cache. Any request whose pathname starts with one of these values
    | will be passed directly to the network, bypassing all SW logic.
    | PWA_IGNORE_PATHS takes a comma-separated list, e.g. "/api/,/admin/".
    |
    */

    'ignore_paths' => env('PWA_IGNORE_PATHS', [
        '/api/',
        '/livewire/',
        '/_inertia/',
        '/actions/',
    ]),

    /*
    |--------------------------------------------------------------------------
    | PWA Service Worker Cache Size
    |--------------------------------------------------------------------------
    |
    | The number of assets the service worker keeps in its cache. When there
    | are more, the oldest are removed first. Set to 0 for no limit.
    |
    */

    'max_cache_entries' => (int) env('PWA_MAX_CACHE_ENTRIES', 500),

    /*
    |--------------------------------------------------------------------------
    | PWA Service Worker Path
    |--------------------------------------------------------------------------
    |
    | This option defines the output path for the service worker file, relative
    | to the public/ directory. It must match the path registered in the body
    | component and the scope it is intended to control.
    |
    */

    'sw_path' => (string) env('PWA_SW_PATH', 'sw.js'),

    /*
    |--------------------------------------------------------------------------
    | PWA Manifest
    |--------------------------------------------------------------------------
    |
    | This section defines the settings for the Progressive Web Application
    | (PWA) manifest. The manifest provides metadata about the application,
    | such as its name, icons, and theme colors, which are used when the
    | application is installed on a user's device.
    |
    */

    'manifest' => [
        'id' => env('PWA_ID', '/'),
        'name' => env('APP_NAME', 'Stry'),
        'short_name' => env('PWA_SHORT_NAME', 'Stry'),
        'description' => env('PWA_DESCRIPTION', 'A streaming service for videos, movies and TV shows.'),
        'start_url' => env('PWA_START_URL', '/'),
        'scope' => env('PWA_SCOPE', '/'),
        'display_override' => ['standalone', 'minimal-ui'],
        'display' => env('PWA_DISPLAY', 'standalone'),
        'orientation' => env('PWA_ORIENTATION', 'any'),
        'background_color' => env('PWA_BACKGROUND_COLOR', '#18181B'),
        'theme_color' => env('PWA_THEME_COLOR', '#18181B'),
        'lang' => env('PWA_LANG', 'en'),
        'dir' => env('PWA_DIR', 'ltr'),
        'screenshots' => [
            [
                'src' => '/storage/images/screenshots/home.webp',
                'sizes' => '1920x1080',
                'type' => 'image/webp',
                'form_factor' => 'wide',
                'label' => 'Browse your videos',
            ],
            [
                'src' => '/storage/images/screenshots/videos-view.webp',
                'sizes' => '1920x1608',
                'type' => 'image/webp',
                'form_factor' => 'wide',
                'label' => 'Watch videos with chapters and captions',
            ],
            [
                'src' => '/storage/images/screenshots/collections.webp',
                'sizes' => '1920x1080',
                'type' => 'image/webp',
                'form_factor' => 'wide',
                'label' => 'Keep track of liked, saved and viewed videos',
            ],
            [
                'src' => '/storage/images/screenshots/reels.webp',
                'sizes' => '1079x1919',
                'type' => 'image/webp',
                'form_factor' => 'narrow',
                'label' => 'Swipe through reels',
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | PWA Icons
    |--------------------------------------------------------------------------
    |
    | Define the icons for your PWA manifest. Each icon entry supports a
    | "disk" key (any configured Laravel filesystem disk) and a "path"
    | relative to that disk's root. The URL is resolved at generation time
    | via Storage::disk()->url(). Set "disk" to null to fall back to a path.
    |
    */

    'icons' => [
        [
            'disk' => env('PWA_ICON_DISK', null),
            'path' => env('PWA_ICON_MOBILE_PATH', '/storage/images/icons/icon-192x192.png'),
            'sizes' => env('PWA_ICON_MOBILE_SIZES', '192x192'),
            'type' => env('PWA_ICON_MOBILE_TYPE', 'image/png'),
        ],
        [
            'disk' => env('PWA_ICON_DISK', null),
            'path' => env('PWA_ICON_DESKTOP_PATH', '/storage/images/icons/icon-512x512.png'),
            'sizes' => env('PWA_ICON_DESKTOP_SIZES', '512x512'),
            'type' => env('PWA_ICON_DESKTOP_TYPE', 'image/png'),
        ],
    ],

    /**
     * The Apple Touch Icon is used by iOS devices when a user adds the web application to their home screen.
     */
    'apple_touch_icon' => (string) env('PWA_APPLE_TOUCH_ICON', '/storage/images/icons/apple-touch-icon.png'),

    /*
    |--------------------------------------------------------------------------
    | PWA Service Worker Update Interval
    |--------------------------------------------------------------------------
    |
    | How often (in hours) the page should proactively call registration.update()
    | to check for a new service worker. Set to 0 or null to rely solely on the
    | browser's built-in per-navigation check.
    |
    */

    'update_interval' => env('PWA_UPDATE_INTERVAL', 24),

];
