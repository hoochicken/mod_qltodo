<?php
/**
 * @package     Hoochicken\Module\Qltodo
 *
 * @copyright   Copyright (C) 2026 Mareike Riegel. All rights reserved.
 * @license     GNU General Public License version 2 or later;
 */

use Hoochicken\Module\Qltodo\Site\Helper\DisplayData;
use Hoochicken\Module\Qltodo\Site\Helper\QltodoForm;
use Hoochicken\Module\Qltodo\Site\Helper\UrlWizard;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;

defined('_JEXEC') or die;

/** @var ?DisplayData $displayData */
$params = $displayData->getParams();
HTMLHelper::_('behavior.core');

$cssClassShowPanel = $displayData->isSidebarVisible() || $displayData->isDisplayTypeForm() ? 'open' : '';
$cssClassShowButton = $displayData->isSidebarVisible() || $displayData->isDisplayTypeForm() ? 'hide' : '';
$cssClassShowOverlay = $cssClassShowPanel ? 'show' : '';
$counterEntries = count($displayData->getQltodoEntries());
$pageUrl = htmlspecialchars(UrlWizard::getPageUrlCleanedUp(), ENT_QUOTES, 'UTF-8');
// stability "ajax": script.js reads its configuration from these attributes; "php": no JavaScript at all
$ajaxAttributes = $params->isAjax()
    ? sprintf(
        ' data-qltodo-ajax-url="%s" data-qltodo-module="%d" data-qltodo-itemid="%d"',
        htmlspecialchars(Uri::base() . 'index.php?option=com_ajax&module=qltodo&method=task&format=json&ignoreMessages=0', ENT_QUOTES, 'UTF-8'),
        (int) ($params->getModule()->id ?? 0),
        (int) UrlWizard::getMenuItemId()
    )
    : '';
?>
<div class="mod_qltodo toggle-bar <?= $cssClassShowButton ?>" id="qltodoToggleBar">
    <form method="post" action="<?= $pageUrl ?>">
        <button type="submit" name="<?= QltodoForm::PARAM_TODO_TASK ?>" value="<?= QltodoForm::TASK_SIDEBAR_OPEN ?>"
                class="btn btn-primary mod_qltodo toggle-btn" id="qltodoOpenSidebarBtn">☰ <?= Text::_('MOD_QLTODO_GUI_OPEN') ?> (<?= $counterEntries ?>)</button>
    </form>
    <form method="post" action="<?= $pageUrl ?>">
        <button type="submit" name="<?= QltodoForm::PARAM_TODO_TASK ?>" value="<?= QltodoForm::TASK_CREATE ?>"
                class="btn btn-success mod_qltodo toggle-btn create-btn" id="qltodoCreateSidebarBtn"
                title="<?= Text::_('MOD_QLTODO_BUTTON_CREATE') ?>" aria-label="<?= Text::_('MOD_QLTODO_BUTTON_CREATE') ?>">+</button>
        <?= HTMLHelper::_('form.token') ?>
    </form>
</div>

<aside class="mod_qltodo sidebar bg-body shadow <?= $cssClassShowPanel ?>" id="qltodosidebar"<?= $ajaxAttributes ?>
       style="--qltodo-item-border-width: <?= $params->getItemBorderWidth() ?>px; --qltodo-item-border-color: <?= $params->getItemBorderColor() ?>;">
    <form method="post" action="<?= $pageUrl ?>" class="float-left float-start">
        <button type="submit" name="<?= QltodoForm::PARAM_TODO_TASK ?>" value="<?= QltodoForm::TASK_SIDEBAR_CLOSE ?>" formnovalidate
                class="btn btn-danger btn-sm mod_qltodo close-btn" id="qltodocloseSidebarBtn"><?= Text::_('MOD_QLTODO_GUI_CLOSE') ?></button>
    </form>

    <?php if ($displayData->isDisplayTypeList()) : ?>
    <form method="post" action="<?= $pageUrl ?>" class="float-left float-start">
        <button type="submit" name="<?= QltodoForm::PARAM_TODO_TASK ?>" value="<?= QltodoForm::TASK_FILTER_ALL ?>"
                class="float-right float-end btn btn-sm btn-ternary btn-outline-secondary ms-1"><?= Text::_('MOD_QLTODO_BUTTON_FILTER_ALL') ?></button>
        <button type="submit" name="<?= QltodoForm::PARAM_TODO_TASK ?>" value="<?= QltodoForm::TASK_FILTER_CURRENT ?>"
                class="float-right float-end btn btn-sm btn-ternary btn-outline-secondary ms-1"><?= Text::_('MOD_QLTODO_BUTTON_FILTER_CURRENT') ?></button>
        <?= HTMLHelper::_('form.token') ?>
    </form>
    <form method="post" action="<?= $pageUrl ?>" class="float-right float-end form-validate">
        <button type="submit" name="<?= QltodoForm::PARAM_TODO_TASK ?>" value="<?= QltodoForm::TASK_CREATE ?>"
                class="float-right float-end btn btn-sm btn-success"><?= Text::_('MOD_QLTODO_BUTTON_CREATE') ?></button>
        <?= HTMLHelper::_('form.token') ?>
    </form>
    <?php endif; ?>

    <<?= $params->getModuleTag() ?> class="<?php echo 'qltodo ' . $params->getModuleClassSuffix(); ?>">
        <?php if ($params->displayTitle()) : ?>
            <<?= $params->getTitleTag() ?>>
                <?= $params->getTitle() ?>
            </<?= $params->getTitleTag() ?>>
         <?php endif; ?>
    <div class="module-content clearfix">
        <?php
        if ($displayData->isDisplayTypeForm()) {
            require 'default_form.php';
        } else {
            require 'default_list.php';
        }
        ?>
    </div>
    </<?= $params->getModuleTag() ?>>
</aside>

<a class="mod_qltodo overlay <?= $cssClassShowOverlay ?>" id="qltodooverlay" tabindex="-1" aria-hidden="true"
   href="<?= htmlspecialchars(UrlWizard::getSidebarCloseUrl(), ENT_QUOTES, 'UTF-8') ?>"></a>
