<?php

namespace Lasabro\PluginManager;

use Lasabro\Framework\PluginServiceProvider;

/**
 * Plugin Manager: routes, migrations (none), translations and the menu entry are loaded by the base class from this plugin's folders.
 * It manages the installation, so it can never be deactivated or uninstalled from its own screen.
 */
class PluginManagerServiceProvider extends PluginServiceProvider
{
}
