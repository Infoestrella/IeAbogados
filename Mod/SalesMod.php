<?php

namespace FacturaScripts\Plugins\IeAbogados\Mod;

use FacturaScripts\Core\Contract\SalesModInterface;
use FacturaScripts\Core\Tools;
use FacturaScripts\Core\Model\Base\SalesDocument;

class SalesMod implements SalesModInterface
{
    public function apply(SalesDocument &$model, array $formData): void
    {
        $model->firstpayment = isset($formData['firstpayment_']) ? $formData['firstpayment_'] : $model->firstpayment;
    }

    public function applyBefore(SalesDocument &$model, array $formData): void
    {
    }

    public function assets(): void
    {
    }

    public function newFields(): array
    {
        return ['firstpayment',];
    }

    public function newModalFields(): array
    {
        return [];
    }

    public function newBtnFields(): array
    {
        return [];
    }
    
    public function renderField(SalesDocument $model, string $field): ?string
    {
        if ($field === 'firstpayment') {
            return $this->firstpayment($model);
        }
        return null;
    }

    private static function firstpayment(SalesDocument $model): string
    {
        $value = empty($model->firstpayment) ? '' : $model->firstpayment;

        return '<div class="col-sm-3 col-md-2 col-lg-3">'
            . '<div class="mb-3">'
            . Tools::trans('first-payment')
            . '<input type="text" name="firstpayment_" value="' . $value . '" class="form-control" maxlength="50"/>'
            . '</div>'
            . '</div>';
    }
}