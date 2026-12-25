<?php

namespace Ndeblauw\BlueAdmin\Traits;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;

trait AdminControllerReturnPathTrait
{
    private function setReturnPathSessionVariable($id = null): void
    {
        $referer = (string) request()->headers->get('referer');
        $previousUrl = Str::before($referer, '?');

        if ($previousUrl === ($id === null ? $this->config->getCreateUrl() : $this->config->getEditUrl($id))) {
            return;
        }

        if (parse_url($referer, PHP_URL_HOST) !== request()->getHost()) {
            Session::forget('blueadmin.returnpath');

            return;
        }

        if (Route::has('login') && $previousUrl === route('login')) {
            Session::forget('blueadmin.returnpath');

            return;
        }

        Session::put('blueadmin.returnpath', str_replace(url('/'), '', $referer));
    }

    private function getReturnPath($from = null, $id = null): string
    {
        if( isset($this->return_path) ) {
            return $this->return_path;
        }

        if ($from === 'create' && property_exists($this->config, 'afterCreate')) {
            return match($this->config->afterCreate) {
                'index' => $this->config->getIndexUrl(),
                'show' => $this->config->getShowUrl($id),
            };
        }

        if ($from === 'edit' && property_exists($this->config, 'afterEdit')) {
            return match($this->config->afterEdit) {
                'index' => $this->config->getIndexUrl(),
                'show' => $this->config->getShowUrl($id),
            };
        }

        return Session::get('blueadmin.returnpath', $this->config->getIndexUrl());
    }
}
