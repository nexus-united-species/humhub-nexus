<?php

namespace nexus\modules\marktplatz\assets;

use humhub\components\assets\AssetBundle;
use yii\web\View;

/** Leaflet aus dem Modul nexus-karte (dort liegt es lokal) -- nur genutzt, wenn nexus-karte da ist. */
class LeafletAsset extends AssetBundle
{
    public $sourcePath = '@nexus-karte/resources/leaflet';
    public $js = ['leaflet.js'];
    public $css = ['leaflet.css'];
    public $jsOptions = ['position' => View::POS_HEAD];
}
