<?php

use humhub\helpers\Html;
use nexus\modules\agora\services\Texte;

/* @var $status string */
?>
<span class="nx-ag-st nx-ag-st-<?= Html::encode($status) ?>"><?= Html::encode(Texte::status($status)) ?></span>
