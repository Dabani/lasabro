<?php

namespace Lasabro\Core\Database\Seeders;

/**
 * Writes only the menu rows of Lasabro.Core, early in a fresh seeding: right after the permissions exist and before the seeders of
 * the other plugins run. Those still create rows under the Core groups (admin.system, ...) and need them to be there. The full
 * NavigationDeclarationSeeder runs again at the end and leaves these rows as they are.
 */
class CoreNavigationSeeder extends NavigationDeclarationSeeder
{
    protected function only(): ?array
    {
        return ['Lasabro.Core'];
    }
}
