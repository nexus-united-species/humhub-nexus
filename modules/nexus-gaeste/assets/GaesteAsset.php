<?php

namespace nexus\modules\gaeste\assets;

use humhub\components\assets\AssetBundle;

class GaesteAsset extends AssetBundle
{
    public $sourcePath = '@nexus-gaeste/resources';
    public $css = ['css/gaeste.css'];
    public $js = ['js/gaeste.js'];
}
