<?php

namespace Invette\Survey;

use Invette\Survey\Admin\AdminPage;
use Invette\Survey\Admin\StatsPage;
use Invette\Survey\Frontend\Shortcode;
use Invette\Survey\Model\Survey;

class Plugin
{
    public function init()
    {
        if (is_admin()) {
            (new AdminPage())->init();
            (new StatsPage())->init();
        }

        (new Shortcode())->init();
    }
}
