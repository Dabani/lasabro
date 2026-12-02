<?php

return [
    /*
    | The edition this installation runs. Editions share the kit and differ by the plugins they require.
    */
    'edition' => [
        'id' => env('LASABRO_EDITION', 'enterprise'),
        'name' => env('LASABRO_EDITION_NAME', 'LASABRO Enterprise'),
    ],

    /*
    | Default theme preset served to frontends (lasabro, cops-classic). The organization setting appearance.preset overrides it.
    */
    'theme' => [
        'preset' => env('LASABRO_THEME_PRESET', 'lasabro'),
    ],

    /*
    | Plugins the host application still provides itself (id => version), until their code is extracted into real plugins.
    | Plugins may require them; they count as installed and active. Remove an entry when its plugin is extracted.
    */
    'provided' => [],

    /*
    | Register the providers of EVERY installed plugin instead of only the active ones (set LASABRO_BOOT_ALL=true in phpunit.xml and
    | for local development, so tests do not depend on the activation state stored in a database).
    */
    'boot_all' => env('LASABRO_BOOT_ALL', false),

    /*
    | Package management (composer for the API, npm for the web app), used by `lasabro:package:*`, `lasabro:plugin:require` / `remove` and the Plugin Manager.
    |   mode: disabled = nothing runs; cli = operators on the command line only; web = the Plugin Manager screen may run it too.
    | Running composer from a web request is an attack surface: keep `cli` in production unless you have a deployment pipeline that justifies `web`.
    */
    'packages' => [
        'mode' => env('LASABRO_PACKAGE_MANAGER', 'cli'),
        'composer_binary' => env('LASABRO_COMPOSER_BIN', 'composer'),
        'npm_binary' => env('LASABRO_NPM_BIN', 'npm'),
        'web_path' => env('LASABRO_WEB_PATH'),           // folder of the web application (package.json); null = no npm operations
        'allowed_vendors' => ['lasabro', '@lasabro'],
        'allow_third_party' => (bool) env('LASABRO_PACKAGE_THIRD_PARTY', false),
        'timeout' => 900,
    ],

    /*
    | Composer package type that marks a package as a LASABRO plugin (composer.json "type").
    */
    'package_type' => 'lasabro-plugin',

    /*
    | Extra folders whose sub-folders are plugins (each with a composer.json containing extra.lasabro).
    | Useful in a monorepo checkout or while writing a plugin; installed packages are found without it.
    */
    'plugin_paths' => [],

    /*
    | Where the compiled list of active plugins is written. null = bootstrap/cache/lasabro.php
    */
    'cache_path' => null,

    /*
    | How plugin route files are mounted. routes/api.php of a plugin is authenticated and tenant-scoped,
    | routes/public.php is open (declare throttling inside the file).
    */
    'routes' => [
        'prefix' => 'api/v1',
        'public_middleware' => ['api'],
        'auth_middleware' => ['api', 'auth:sanctum', 'org.context'],
    ],
];
