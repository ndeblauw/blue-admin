<?php

namespace Ndeblauw\BlueAdmin\Traits;

trait AdminControllerSelectViewTrait
{
    private function getView($type)
    {
        $CUSTOMVIEWPATH = $this->config->pathforAdminViews();

        return view()->exists("$CUSTOMVIEWPATH.$type") ? "$CUSTOMVIEWPATH.$type" : "BlueAdminGeneric::$type";
    }
}
