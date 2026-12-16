<?php

namespace nexus\modules\assistenz\assets;

use humhub\components\assets\AssetBundle;
use yii\web\View;

class AssistenzAsset extends AssetBundle
{
    public $sourcePath = '@nexus-assistenz/resources';
    public $js = ['assistenz.js'];
    public $css = ['assistenz.css'];
    public $jsOptions = ['position' => View::POS_END];
}
