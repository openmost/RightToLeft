<?php

/**
 * Matomo - free/libre analytics platform
 *
 * @link https://matomo.org
 * @license http://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

namespace Piwik\Plugins\RightToLeft;

use Piwik\ProxyHttp;

class Controller extends \Piwik\Plugin\Controller
{
    /**
     * Serves the mirrored stylesheet. Like the core Proxy stylesheet it carries no data and needs no login,
     * the login page of a right-to-left user is mirrored too.
     */
    public function getCss()
    {
        $file = RightToLeft::makeStylesheet()->getFile();

        ProxyHttp::serverStaticFile($file, 'text/css');
    }
}
