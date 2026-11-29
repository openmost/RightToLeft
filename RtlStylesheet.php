<?php

/**
 * Matomo - free/libre analytics platform
 *
 * @link https://matomo.org
 * @license http://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

declare(strict_types=1);

namespace Piwik\Plugins\RightToLeft;

use Piwik\AssetManager;
use Piwik\Exception\StylesheetLessCompileException;

/**
 * Mirrored copy of the merged Matomo stylesheet, written next to it in tmp/assets. The merged stylesheet
 * holds the CSS of every activated plugin and theme, so third party plugins are mirrored too.
 * The copy is rebuilt whenever the merged stylesheet, the flipper or the overrides change.
 */
class RtlStylesheet
{
    public const FILE_NAME = 'asset_manager_global_css_rtl.css';

    private const OVERRIDES_FILE = __DIR__ . '/stylesheets/rtl-overrides.css';

    /**
     * @var string
     */
    private $pluginVersion;

    public function __construct(string $pluginVersion)
    {
        $this->pluginVersion = $pluginVersion;
    }

    /**
     * Absolute path of the mirrored stylesheet, built first when missing or stale.
     */
    public function getFile(): string
    {
        $source = $this->getMergedStylesheetPath();
        $target = AssetManager::getInstance()->getAssetDirectory() . '/' . self::FILE_NAME;
        $key = $this->computeKey($source);

        if ($this->readKey($target) !== $key) {
            $this->build($source, $target, $key);
        }

        return $target;
    }

    /**
     * Cache buster of the stylesheet URL, it changes whenever the mirrored stylesheet would be rebuilt.
     * The merged stylesheet may not exist yet on the very first page view, the URL then changes once.
     */
    public function getCacheBuster(): string
    {
        $asset = AssetManager::getInstance()->getMergedStylesheetAsset();
        $source = $asset->exists() ? $asset->getAbsoluteLocation() : '';

        return substr($this->computeKey($source), 0, 12);
    }

    private function getMergedStylesheetPath(): string
    {
        try {
            $asset = AssetManager::getInstance()->getMergedStylesheet();
        } catch (StylesheetLessCompileException $exception) {
            // Same retry as the core Proxy controller, the second compilation runs without the faulty file
            $asset = AssetManager::getInstance()->getMergedStylesheet();
        }

        return $asset->getAbsoluteLocation();
    }

    private function computeKey(string $source): string
    {
        $parts = [$this->pluginVersion];
        foreach ([$source, self::OVERRIDES_FILE, __DIR__ . '/CssFlipper.php'] as $file) {
            clearstatcache(true, $file);
            $parts[] = $file !== '' && is_file($file) ? filemtime($file) . ':' . filesize($file) : '-';
        }

        return sha1(implode('|', $parts));
    }

    private function readKey(string $target): ?string
    {
        if (!is_file($target)) {
            return null;
        }

        $handle = @fopen($target, 'rb');
        if ($handle === false) {
            return null;
        }
        $firstLine = (string) fgets($handle, 200);
        fclose($handle);

        return preg_match('#^/\* RightToLeft ([0-9a-f]{40}) \*/#', $firstLine, $match) ? $match[1] : null;
    }

    private function build(string $source, string $target, string $key): void
    {
        $css = (string) file_get_contents($source);
        $overrides = is_file(self::OVERRIDES_FILE) ? (string) file_get_contents(self::OVERRIDES_FILE) : '';

        $content = '/* RightToLeft ' . $key . ' */' . "\n"
            . (new CssFlipper())->flip($css) . "\n"
            . $overrides;

        // Written aside then renamed, so a concurrent request never serves a half written file
        $temporary = $target . '.' . getmypid() . '.tmp';
        file_put_contents($temporary, $content);
        if (!@rename($temporary, $target)) {
            @unlink($target);
            rename($temporary, $target);
        }
    }
}
