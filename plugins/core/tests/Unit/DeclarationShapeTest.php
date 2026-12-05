<?php

namespace Tests\Unit;

use Lasabro\Core\Support\Lasabro\DeclarationShape;
use Lasabro\Framework\Plugin\PluginException;
use PHPUnit\Framework\TestCase;

/** A plugin's declaration files are checked before anything is written. */
class DeclarationShapeTest extends TestCase
{
    public function test_well_formed_permissions_and_lookups_pass(): void
    {
        DeclarationShape::permissions('Lasabro.Demo', [['demo.view', 'cases', 'View demo']]);
        DeclarationShape::lookups('Lasabro.Demo', [['demo_status', 'Demo status', [['open', 'blue', null, 'Open', 'Ouvert', 'Gufunguye', 'Wazi'], ['shut', 'gray', 'IconX', 'Shut', 'Fermé', 'Gufunze', 'Imefungwa', 3]]]]);
        DeclarationShape::permissions('Lasabro.Demo', []);
        $this->assertTrue(true);
    }

    public function test_a_permission_written_with_named_keys_is_refused_with_the_plugin_and_entry(): void
    {
        $this->expectException(PluginException::class);
        $this->expectExceptionMessage('Lasabro.Demo: entry 2 of resources/permissions.php');
        DeclarationShape::permissions('Lasabro.Demo', [['a.view', 'cases', 'A'], ['code' => 'demo.view', 'name' => 'View demo']]);
    }

    public function test_a_permission_that_is_not_a_list_of_texts_is_refused(): void
    {
        $this->expectException(PluginException::class);
        DeclarationShape::permissions('Lasabro.Demo', ['demo.view']);
    }

    public function test_a_lookup_row_with_too_few_labels_is_refused_with_its_type(): void
    {
        $this->expectException(PluginException::class);
        $this->expectExceptionMessage('row 1 of lookup type "demo_status"');
        DeclarationShape::lookups('Lasabro.Demo', [['demo_status', 'Demo status', [['open', 'blue', null, 'Open']]]]);
    }

    public function test_a_lookup_type_without_rows_is_refused(): void
    {
        $this->expectException(PluginException::class);
        DeclarationShape::lookups('Lasabro.Demo', [['demo_status', 'Demo status']]);
    }
}
