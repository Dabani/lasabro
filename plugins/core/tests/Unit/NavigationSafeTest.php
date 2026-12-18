<?php

namespace Tests\Unit;

use Lasabro\Core\Support\Navigation\Limits;
use Lasabro\Core\Support\Navigation\Safe;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** T-05: what the navigation accepts from people and plugins, and what it refuses. */
class NavigationSafeTest extends TestCase
{
    public static function samples(): iterable
    {
        $samples = [
            'route' => [
                ['/', '/dashboard', '/hr/employees', '/me/employment', '/admin/navigation', '/a-b', '/a_b', '/a.b', '/a~b', '/apis', '/uploads', '/login-help', '/x/'.str_repeat('a', Limits::ROUTE_MAX - 3)],
                ['', 'dashboard', '//evil.com', '/api', '/api/x', '/storage/f', '/sanctum/csrf-cookie', '/broadcasting/auth', '/up', '/login', '/../x', '/a/..', '/a?b=1', '/a#b', '/a b', "/a\n", '/a\\b', 'https://a.b', '/'.str_repeat('a', Limits::ROUTE_MAX)],
            ],
            'externalUrl' => [
                ['https://a.b', 'https://example.com', 'https://example.com/', 'https://example.com/path', 'https://example.com/p?q=1', 'https://example.com/p#f', 'https://sub.example.co.rw', 'https://example.com:8443/x', 'https://127.0.0.1', 'https://example.com/a%20b', 'https://xn--bcher-kva.example', 'https://bücher.example/é'],
                ['', 'http://a.b', 'ftp://a.b', '//a.b', 'a.b', '/local', 'https://', 'https:///path', 'https://u:p@a.b', 'https://u@a.b', 'https://evil.com\\@good.com', 'javascript:alert(1)', 'data:text/html,<b>x</b>', 'mailto:a@b.c', 'tel:+250788000000', 'HTTPS://a.b', "https://a.b/\t", 'https://a.b/x y', "https://a.b/\0", "https://a.b/\xff", 'https://a.b/'.str_repeat('a', Limits::URL_MAX)],
            ],
            'icon' => [
                ['IconStar', 'IconA', 'Icon1', 'IconUsersGroup', 'IconReceipt2', 'IconClockHour4', 'IconX', 'IconFileText', 'IconWorld', 'IconLink', 'IconHome', 'Icon'.str_repeat('a', 56)],
                ['', 'Icon', 'icon', 'iconStar', 'Star', 'ICONStar', 'Icon-Star', 'Icon_Star', 'Icon Star', 'IconStar!', "IconStar\n", '<Icon>', 'Icon'.str_repeat('a', 57)],
            ],
            'label' => [
                ['A', 'Staff', 'Mon dossier', 'Élèves', 'Abakozi', 'Wafanyakazi', '  padded  ', 'R&D', '<b>shown as text</b>', '日本語', 'a.b/c', str_repeat('é', Limits::LABEL_MAX)],
                ['', ' ', '   ', "\n", str_repeat('a', Limits::LABEL_MAX + 1), str_repeat('é', 81), "a\0b", "a\u{0000}b", "a\nb", "a\tb", "a\u{200B}b", "a\u{202E}b", "a\xffb"],
            ],
            'code' => [
                ['a', 'dashboard', 'people.employees', 'admin.users', 'a.b.c', 'time_tracking', 'a1', 'a.b2', 'it.assets', 'custom.a01', 'procurement.rfqs', str_repeat('a', 80)],
                ['', 'A', 'People', '1a', '_a', '.a', 'a.', 'a..b', 'a.1', 'a-b', 'a b', 'a/b', "a\n", str_repeat('a', 81)],
            ],
        ];
        foreach ($samples as $function => [$accepted, $refused]) {
            foreach ($accepted as $i => $value) {
                yield "$function accepts #$i" => [$function, $value, true];
            }
            foreach ($refused as $i => $value) {
                yield "$function refuses #$i" => [$function, $value, false];
            }
        }
    }

    #[DataProvider('samples')]
    public function test_value(string $function, string $value, bool $expected): void
    {
        $this->assertSame($expected, Safe::$function($value));
    }
}
