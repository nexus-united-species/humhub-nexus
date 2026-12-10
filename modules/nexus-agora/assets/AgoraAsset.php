<?php

namespace nexus\modules\agora\assets;

use humhub\components\assets\AssetBundle;

class AgoraAsset extends AssetBundle
{
    public $sourcePath = '@nexus-agora/resources';
    public $css = ['css/agora.css'];
    public $js = ['js/agora.js'];
}
