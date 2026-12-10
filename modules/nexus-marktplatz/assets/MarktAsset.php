<?php

namespace nexus\modules\marktplatz\assets;

use humhub\components\assets\AssetBundle;

class MarktAsset extends AssetBundle
{
    public $sourcePath = '@nexus-marktplatz/resources';
    public $css = ['css/markt.css'];
    public $js = ['js/markt.js'];
    public $publishOptions = ['forceCopy' => true];
}
