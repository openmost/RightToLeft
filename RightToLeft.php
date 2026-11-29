<?php

/**
 * Matomo - free/libre analytics platform
 *
 * @link https://matomo.org
 * @license http://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

namespace Piwik\Plugins\RightToLeft;

use Piwik\Container\StaticContainer;
use Piwik\Plugin;
use Piwik\ProxyHttp;
use Piwik\Translation\Translator;

/**
 * Renders the Matomo interface from right to left for every user whose language is written right to left
 * (Arabic, Persian, Hebrew, Urdu, Dhivehi...). The language is the one each user picked in their personal
 * settings, or the browser language before login, so users of the same instance get their own direction.
 */
class RightToLeft extends Plugin
{
    private const STYLESHEET_PARAMETER = 'rtl';

    public function registerEvents()
    {
        return [
            'Request.dispatch' => 'serveStylesheet',
            'Request.dispatch.end' => 'renderRightToLeft',
            'Template.afterEventsReport' => 'renderOpenmostCommunicationAfterEvents',
            'Widget.filterWidgets' => 'addOpenmostCommunicationWidgets',
            'Template.beforeContent' => 'renderOpenmostCommunication',
        ];
    }

    /**
     * The mirrored stylesheet is served on the core stylesheet URL with rtl=1 rather than by a controller of
     * this plugin: Matomo lets the Proxy module through every gate (two-factor authentication pending,
     * forced login, password confirmation), so the pages behind those gates are mirrored too.
     */
    public function serveStylesheet(&$module, &$action, $parameters = [])
    {
        if ($module !== 'Proxy' || $action !== 'getCss') {
            return;
        }

        if (\Piwik\Request::fromRequest()->getStringParameter(self::STYLESHEET_PARAMETER, '') !== '1') {
            return;
        }

        ProxyHttp::serverStaticFile(self::makeStylesheet()->getFile(), 'text/css');
        exit;
    }

    /**
     * Every full page goes through here: widget HTML, API and AJAX responses have no <html> element and are
     * left untouched, they are rendered inside a page that is already right to left.
     */
    public function renderRightToLeft(&$result, $module = '', $action = '', $parameters = [])
    {
        if (!is_string($result) || $result === '' || stripos($result, '<html') === false) {
            return;
        }

        if (!$this->isCurrentUserRtl()) {
            return;
        }

        $url = 'index.php?module=Proxy&action=getCss&' . self::STYLESHEET_PARAMETER . '=1&cb=' . self::makeStylesheet()->getCacheBuster();
        $result = (new HtmlRewriter())->rewrite($result, $url);
    }

    public static function makeStylesheet(): RtlStylesheet
    {
        $plugin = Plugin\Manager::getInstance()->getLoadedPlugin('RightToLeft');

        return new RtlStylesheet((string) $plugin->getVersion());
    }

    /**
     * The language the page is rendered in: the user's language, the session or browser language before
     * login, or the language URL parameter of embedded widgets and shared reports, which wins over both.
     */
    private function isCurrentUserRtl(): bool
    {
        try {
            $language = StaticContainer::get(Translator::class)->getCurrentLanguage();

            return RtlLanguages::isRtl((string) $language);
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function renderOpenmostCommunication(&$out, $layout, $module = '', $action = '')
    {
        OpenmostCommunication::beforeContent($out, (string) $layout, (string) $module, (string) $action, $this->getPluginName());
    }

    public function addOpenmostCommunicationWidgets($list)
    {
        OpenmostCommunication::filterWidgets($list, $this->getPluginName());
    }

    public function renderOpenmostCommunicationAfterEvents(&$out, $dataTable = null)
    {
        OpenmostCommunication::afterEventsReport($out, $this->getPluginName());
    }
}
