<?php

namespace Ndeblauw\BlueAdmin\Traits;

trait AdminControllerFilepondTrait
{
    public function filepondPreparations(&$valid)
    {
        $filepond = [];

        if (property_exists($this->config, 'filepond')) {
            foreach (($this->config->filepond) as $key) {
                if (array_key_exists($key, $valid)) {
                    $data = array_values(array_filter((array) $valid[$key], filled(...)));
                    $filepond[$key] = $data;
                    unset($valid[$key]);
                } else {
                    $filepond[$key] = [];
                }
            }
        }

        return $filepond;
    }
}
