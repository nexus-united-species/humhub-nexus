<?php

namespace nexus\modules\finanzen\assets;

use humhub\components\assets\AssetBundle;

/** Nur fuer den Spendenbalken -- klein gehalten, weil er auf jeder Seite geladen wird. */
class BalkenAsset extends AssetBundle
{
    public $sourcePath = '@nexus-finanzen/resources';
    public $css = ['css/balken.css'];
    public $js = ['js/balken.js'];
    public $publishOptions = ['forceCopy' => true];
}
