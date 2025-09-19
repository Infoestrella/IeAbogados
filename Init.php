<?php

namespace FacturaScripts\Plugins\IeAbogados;

use FacturaScripts\Core\Template\InitClass;
use FacturaScripts\Core\Lib\AjaxForms\SalesFooterHTML;

final class Init extends InitClass
{
    public function init(): void
    {
        SalesFooterHTML::addMod(new Mod\SalesMod());
    }

    public function update(): void
    {
    }

    public function uninstall(): void
    {
    }
}