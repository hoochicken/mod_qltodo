<?php
/**
 * mod_qltodo
 *
 * @copyright  Copyright (C) 2026. All rights reserved.
 * @license    GNU General Public License version 2 or later;
 */

namespace Hoochicken\Module\Qltodo\Site\Helper;

interface ParametersCustomInterface
{
    public function getItemBorderWidth(): int;

    public function getItemBorderColor(): string;

    public function getStability(): string;

    public function isAjax(): bool;

    public function isDisplayAlways(): bool;

    /** @return int[] */
    public function getAllowedGroups(): array;
}
