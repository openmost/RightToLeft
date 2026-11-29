<?php

/**
 * Matomo - free/libre analytics platform
 *
 * @link https://matomo.org
 * @license http://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

declare(strict_types=1);

namespace Piwik\Plugins\RightToLeft\tests\Unit;

use PHPUnit\Framework\TestCase;
use Piwik\Plugins\RightToLeft\HtmlRewriter;

/**
 * @group RightToLeft
 * @group Plugins
 */
class HtmlRewriterTest extends TestCase
{
    private const RTL_URL = 'index.php?module=RightToLeft&action=getCss&cb=abc';

    public function testSetsDirectionAndSwapsTheStylesheet(): void
    {
        $html = '<!DOCTYPE html>' . "\n"
            . '<html id="ng-app" lang="ar" data-theme-mode="light"><head>'
            . '<link rel="stylesheet" type="text/css" href="index.php?module=Proxy&action=getCss" />'
            . '</head><body></body></html>';

        $result = (new HtmlRewriter())->rewrite($html, self::RTL_URL);

        $this->assertStringContainsString('<html dir="rtl" id="ng-app" lang="ar" data-theme-mode="light">', $result);
        $this->assertStringContainsString('href="index.php?module=RightToLeft&amp;action=getCss&amp;cb=abc"', $result);
        $this->assertStringNotContainsString('module=Proxy&action=getCss', $result);
    }

    public function testSwapsTheStylesheetWithTheCoreCacheBuster(): void
    {
        $html = '<html><head><link rel="stylesheet" type="text/css" href="index.php?module=Proxy&amp;action=getCss&amp;cb=0b30ff5d" /></head></html>';

        $result = (new HtmlRewriter())->rewrite($html, self::RTL_URL);

        $this->assertStringContainsString('href="index.php?module=RightToLeft&amp;action=getCss&amp;cb=abc"', $result);
        $this->assertStringNotContainsString('module=Proxy', $result);
    }

    /**
     * @dataProvider getPagesWithNativeDirection
     */
    public function testStepsAsideWhenMatomoSetsTheDirectionItself(string $html): void
    {
        $this->assertSame($html, (new HtmlRewriter())->rewrite($html, self::RTL_URL));
    }

    public function getPagesWithNativeDirection(): array
    {
        $link = '<link rel="stylesheet" type="text/css" href="index.php?module=Proxy&amp;action=getCss&amp;cb=1" />';

        return [
            'native rtl' => ['<html lang="ar" dir="rtl"><head>' . $link . '</head></html>'],
            'native ltr' => ['<html lang="he" dir="ltr"><head>' . $link . '</head></html>'],
            'single quotes' => ["<html lang='fa' dir='rtl'><head>" . $link . '</head></html>'],
        ];
    }

    public function testOnlyTheRootElementIsChanged(): void
    {
        $html = '<html><body><pre>&lt;html&gt;</pre><iframe srcdoc="<html></html>"></iframe></body></html>';

        $result = (new HtmlRewriter())->rewrite($html, self::RTL_URL);

        $this->assertSame(1, substr_count($result, 'dir="rtl"'));
    }

    public function testFragmentsAreLeftUntouched(): void
    {
        $fragment = '<div class="widget"><link href="index.php?module=Proxy&action=getCss"></div>';

        $this->assertSame($fragment, (new HtmlRewriter())->rewrite($fragment, self::RTL_URL));
    }
}
