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
use Piwik\Plugins\RightToLeft\CssFlipper;

/**
 * @group RightToLeft
 * @group Plugins
 */
class CssFlipperTest extends TestCase
{
    /**
     * @dataProvider getDeclarations
     */
    public function testFlipsDeclarations(string $input, string $expected): void
    {
        $this->assertSame('a{' . $expected . '}', (new CssFlipper())->flip('a{' . $input . '}'));
    }

    public function getDeclarations(): array
    {
        return [
            'property name' => ['margin-left:10px', 'margin-right:10px'],
            'position' => ['left:0;right:auto', 'right:0;left:auto'],
            'border side' => ['border-right:1px solid #000', 'border-left:1px solid #000'],
            'corner radius' => ['border-top-left-radius:4px', 'border-top-right-radius:4px'],
            'vendor prefix' => ['-webkit-border-top-left-radius:4px', '-webkit-border-top-right-radius:4px'],
            'float' => ['float:left', 'float:right'],
            'clear' => ['clear: right', 'clear: left'],
            'text-align' => ['text-align:right !important', 'text-align:left !important'],
            'text-align center' => ['text-align:center', 'text-align:center'],
            'four values' => ['margin:1px 2px 3px 4px', 'margin:1px 4px 3px 2px'],
            'four values important' => ['padding:0 5px 0 10px!important', 'padding:0 10px 0 5px!important'],
            'three values untouched' => ['padding:1px 2px 3px', 'padding:1px 2px 3px'],
            'four values with calc' => ['margin:0 calc(1px + 2px) 0 4px', 'margin:0 4px 0 calc(1px + 2px)'],
            'radius four' => ['border-radius:1px 2px 3px 4px', 'border-radius:2px 1px 4px 3px'],
            'radius three' => ['border-radius:1px 2px 3px', 'border-radius:2px 1px 2px 3px'],
            'radius two' => ['border-radius:1px 2px', 'border-radius:2px 1px'],
            'radius one' => ['border-radius:3px', 'border-radius:3px'],
            'radius slash' => ['border-radius:1px 2px/3px 4px', 'border-radius:2px 1px/4px 3px'],
            'background keyword' => ['background:url(img/arrow-left.png) no-repeat left center', 'background:url(img/arrow-left.png) no-repeat right center'],
            'background string url' => ["background-image:url('left.png')", "background-image:url('left.png')"],
            'transition list' => ['transition:margin-left .2s, left .3s', 'transition:margin-right .2s, right .3s'],
            'translateX' => ['transform:translateX(10px)', 'transform:translateX(-10px)'],
            'translate negative' => ['transform:translate(-50%,-50%)', 'transform:translate(50%,-50%)'],
            'translate zero' => ['transform:translate(0, 10px)', 'transform:translate(0, 10px)'],
            'rotate untouched' => ['transform:rotate(90deg)', 'transform:rotate(90deg)'],
            'box-shadow' => ['box-shadow:2px 3px 4px #000', 'box-shadow:-2px 3px 4px #000'],
            'box-shadow inset rgba' => ['box-shadow:inset rgba(0,0,0,.2) -1px 0 0, 1px 1px 0 red', 'box-shadow:inset rgba(0,0,0,.2) 1px 0 0, -1px 1px 0 red'],
            'cursor' => ['cursor:e-resize', 'cursor:w-resize'],
            'cursor diagonal' => ['cursor:nwse-resize', 'cursor:nesw-resize'],
            'custom property untouched' => ['--side:left', '--side:left'],
            'direction untouched' => ['direction:ltr', 'direction:ltr'],
            'content string untouched' => ['content:"left: right"', 'content:"left: right"'],
            'uppercase keyword' => ['float:LEFT', 'float:RIGHT'],
            'unrelated word' => ['font-family:Leftist', 'font-family:Leftist'],
        ];
    }

    public function testLeavesSelectorsUntouched(): void
    {
        $css = '.icon-chevron-left:before,.pull-right>a:hover{float:left}';

        $this->assertSame('.icon-chevron-left:before,.pull-right>a:hover{float:right}', (new CssFlipper())->flip($css));
    }

    public function testFlipsNestedAtRules(): void
    {
        $css = "@media (min-width:600px){.a{margin-left:1px}}\n@keyframes slide{from{left:0}to{left:100px}}";

        $this->assertSame(
            "@media (min-width:600px){.a{margin-right:1px}}\n@keyframes slide{from{right:0}to{right:100px}}",
            (new CssFlipper())->flip($css)
        );
    }

    public function testLeavesStatementsAndCommentsUntouched(): void
    {
        $css = "@charset \"UTF-8\";@import url(\"http://example.com/left.css\");/* float:left; */.a{/* left */padding-left:2px}";

        $this->assertSame(
            "@charset \"UTF-8\";@import url(\"http://example.com/left.css\");/* float:left; */.a{/* left */padding-right:2px}",
            (new CssFlipper())->flip($css)
        );
    }

    public function testDataUriWithSemicolonsIsNotSplit(): void
    {
        $css = '.a{background:url(data:image/svg+xml;charset=utf8,%3Csvg%3E) left top}';

        $this->assertSame('.a{background:url(data:image/svg+xml;charset=utf8,%3Csvg%3E) right top}', (new CssFlipper())->flip($css));
    }

    public function testFlippingTwiceRestoresTheStylesheet(): void
    {
        $css = '.a{margin:1px 2px 3px 4px;float:left;border-radius:1px 2px 3px 4px;left:3px;transform:translateX(4px)}';
        $flipper = new CssFlipper();

        $this->assertSame($css, $flipper->flip($flipper->flip($css)));
    }
}
