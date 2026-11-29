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
use Piwik\Translation\Translator;

/**
 * Renders the Matomo interface from right to left for every user whose language is written right to left
 * (Arabic, Persian, Hebrew, Urdu, Dhivehi...). The language is the one each user picked in their personal
 * settings, or the browser language before login, so users of the same instance get their own direction.
 */
class RightToLeft extends Plugin
{
    public function registerEvents()
    {
        return [
            'Request.dispatch.end' => 'renderRightToLeft',
            'Template.afterEventsReport' => 'renderOpenmostCommunicationAfterEvents',
            'Widget.filterWidgets' => 'addOpenmostCommunicationWidgets',
            'Template.beforeContent' => 'renderOpenmostCommunication',
        ];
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

        $url = 'index.php?module=RightToLeft&action=getCss&cb=' . self::makeStylesheet()->getCacheBuster();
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
