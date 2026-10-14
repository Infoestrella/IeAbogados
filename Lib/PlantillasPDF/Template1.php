<?php

namespace FacturaScripts\Plugins\IeAbogados\Lib\PlantillasPDF;

use DeepCopy\DeepCopy;
use FacturaScripts\Core\Tools;
use FacturaScripts\Dinamic\Model\Contacto;
use FacturaScripts\Plugins\PlantillasPDF\Lib\PlantillasPDF\Template1 as ParentClass;

class Template1 extends ParentClass
{
    public function addInvoiceHeader($model): void
    {
        if (false === $this->isCondicionado()) {
            parent::addInvoiceHeader($model);
            return;
        }

        $this->writeHTML(
            $this->getEngagementCss()
            . $this->getClientParagraph($model)
            . $this->addLines($model)
            . $this->getFeesClauses($model)
            . $this->getSignature($model)
        );
    }

    public function addInvoiceLines($model): void
    {
        if (false === $this->isCondicionado()) {
            parent::addInvoiceLines($model);
            return;
        }

        // en la hoja de encargo no se pinta la tabla de líneas, solo los totales
        $totals = $this->getInvoiceTotalsFinal($model, $model->getLines(), 'mt-20');

        // clonamos el documento y añadimos los totales para ver si salta de página
        $copier = new DeepCopy();
        $clonedPdf = $copier->copy($this->mpdf);
        $clonedPdf->writeHTML($totals);
        if (count($clonedPdf->pages) > count($this->mpdf->pages)) {
            $this->mpdf->AddPage();
        }

        $this->writeHTML($totals);
    }

    public function addLines($model): string
    {
        $table = '<table class="justified">';
        foreach ($model->getLines() as $line) {
            $table .= '<tr><td><b>' . $line->descripcion . '</b></td></tr>';
        }

        return $table . '</table>';
    }

    protected function getClientParagraph($model): string
    {
        $html = '<p class="justified"><b>Don ';

        $representative = new Contacto();
        if ($model->idcontactoenv && $representative->load($model->idcontactoenv)) {
            $html .= $representative->nombre
                . ', con DNI ' . $representative->apartado . '</b>'
                . ', de la localidad de ' . $representative->ciudad
                . ', y domicilio en ' . $representative->direccion
                . ' en representación de <b>';
        }

        return $html . $this->getSubjectName($model)
            . ', con ' . $this->getSubjectIdFiscalStr($model) . '</b>'
            . ', de la localidad de ' . $model->ciudad
            . ', y domicilio en ' . $model->direccion
            . ' encarga a D. Jesús Real Vázquez la dirección letrada del procedimiento:</p>';
    }

    protected function getEngagementCss(): string
    {
        return '<style>
            .justified {
                text-align: justify;
                text-indent: 5em;
                margin: 0 0 10px 0;
                padding: 0;
                list-style-position: inside;
            }
        </style>';
    }

    protected function getFeesClauses($model): string
    {
        $html = '<p class="justified">La ejecución de dichos trabajos profesionales se efectuará en régimen de arrendamiento de servicios,'
            . ' con arreglo a las normas deontológicas de la Abogacía y las cláusulas previstas en esta hoja de'
            . ' encargo profesional:</p>'
            . '<p class="justified"><b>1ª.</b> Los honorarios profesionales del letrado que recibe el encargo se presupuestan como sigue:</p>';

        if ($model->firstpayment > 0 && $model->codpago != 6 && $model->codpago != 7) {
            $html .= '<p class="justified">- A la firma de la presente hoja de encargo el cliente abonará la cantidad de '
                . Tools::money($model->firstpayment) . '</p>';
        }

        if ($model->codpago == 5) {
            $html .= '<p class="justified">- Tras la resolución que ponga fin al procedimiento, el cliente abonará el 20%, más los impuestos'
                . ' de las cantidades recuperadas por el cliente (en el supuesto de reclamación por el mismo) o de las cantidadades en que'
                . ' se reduzca la deuda (en el supuesto en el que el cliente sea reclamado).</p>';
        }

        if ($model->codpago == 6) {
            $half = Tools::money($model->totaleuros / 2);
            $html .= '<p class="justified">- A la firma de la presente hoja de encargo, el cliente deberá abonar la cantidad de ' . $half . '</p>'
                . '<p class="justified">- 5 días antes de la celebración de la vista o, en el caso de que no se celebre vista, al momento'
                . ' de notificar la resolución que ponga fín al procedimiento, el cliente deberá abonar la cantidad de ' . $half . '</p>';
        }

        if ($model->codpago == 7) {
            $html .= '<p class="justified">- A la firma de la presente hoja de encargo, el cliente deberá abonar la cantidad de '
                . Tools::money($model->totaleuros) . '</p>';
        }

        $html .= '<p class="justified"><b>2ª.</b> Las cantidades devengadas deberán ser abonadas mediante ingreso en la cuenta de ImaginBank: ES77 2100 1999 7801 0093 9349</p>'
            . '<p class="justified"><b>3ª.</b> Para aquellos asuntos en los que el cliente decida no continuar con el trabajo expuesto en su'
            . ' hoja de encargo antes de la finalización del asunto, deberá abonar los honorarios respecto al trabajo'
            . ' realizado hasta el momento en el que nos comunique, de forma fehaciente, la no continuidad o se solicite'
            . ' formalmente la venia. En este caso, dichos honorarios se minutarán según los Criterios Orientadores del Ilustre'
            . ' Colegio de Abogados de Badajoz. Si hubiere cantidades entregadas por haberse producido algún pago'
            . ' pago parcial en el asunto, quedarán en todo momento a favor de este despacho.</p>'
            . '<p class="justified"><b>4ª.</b> ';

        if ($model->codpago == 5) {
            $html .= 'Cuando hubiere lugar en el procedimiento a condena en costas favorable al cliente, <b>quedarán'
                . ' en cualquier caso en beneficio del letrado.</b> ';
        }

        return $html . '<b>El cliente acepta expresamente la cesión de costas mediante la firma del presente documento, a'
            . ' favor de Jesús Real Vázquez,</b> que podrá ejercitar de forma directa, y en su nombre, las acciones'
            . ' judiciales precisas para su cobro. El importe de la presente hoja de encargo se devengará íntegramente'
            . ' a la firma del presente documento, con independencia de comprender el estudio previo, la personación'
            . ' y el resto de las actuaciones judiciales necesarias hasta la sentencia.</p>'
            . $this->getSignatureBoxes()
            . '<p class="justified"><b>5ª.</b> Los honorarios presupuestados no incluyen los honorarios de procuradores ni de cualquier otros'
            . ' profesionales que por la naturaleza del encargo deban intervenir en el mismo, ni los gastos por desplazamientos o de otra naturaleza,'
            . ' ni los suplidos que puedan ocasionarse en la ejecución de los trabajos de este encargo. Todo lo cual será objeto de una factura específica'
            . ' y detallada. Los gastos de desplazamiento serán computados a 0,29€/km</p>'
            . '<p class="justified"><b>6ª.</b> La firma del presente documento, así como el abono de las cuantías en las condiciones descritas'
            . ' sirve para que Jesús Real comience y/o continúe con el trabajo anteriormente desglosado.</p>';
    }

    protected function getSignature($model): string
    {
        return '<table width="500"><tr><td colspan="2">En Almendralejo, a ' . $model->fecha . '</td></tr></table>'
            . $this->getSignatureBoxes();
    }

    protected function getSignatureBoxes(): string
    {
        return '<table width="500"><tr>'
            . '<td style="height:150px;" valign="top">El cliente</td>'
            . '<td valign="top">Jesús Real</td>'
            . '</tr></table>';
    }

    protected function headerLeft(): string
    {
        if ($this->isCondicionado()) {
            $title = '<h1 class="title">Hoja de encargo profesional</h1>' . $this->spacer();
        } else {
            $title = $this->showHeaderTitle ? '<h1 class="title">' . $this->get('headertitle') . '</h1>' . $this->spacer() : '';
        }

        if ($this->isSketchInvoice()) {
            $title .= '<div class="color-red font-big font-bold">' . $this->trans('invoice-is-sketch') . '</div>';
        }

        // la hoja de encargo no muestra los datos de la empresa
        if (false === $this->isCondicionado()) {
            $contactData = [];
            foreach (['telefono1', 'telefono2', 'email', 'web'] as $field) {
                if ($this->empresa->{$field}) {
                    $contactData[] = $this->empresa->{$field};
                }
            }

            $title .= '<p><b>' . $this->empresa->nombre . '</b>'
                . '<br/>' . $this->empresa->tipoidfiscal . ': ' . $this->empresa->cifnif
                . '<br/>' . $this->combineAddress($this->empresa) . '</p>' . $this->spacer()
                . '<p>' . implode(' · ', $contactData) . '</p>';
        }

        return '<table class="table-big">'
            . '<tr>'
            . '<td>' . $title . '</td>'
            . '<td align="right"><img src="' . $this->logoPath . '" height="' . $this->get('logosize') . '"/></td>'
            . '</tr>'
            . '</table>';
    }

    protected function isCondicionado(): bool
    {
        return in_array($this->format->nombre ?? '', ['Condicionado', 'CondicionadoFijo'], true);
    }
}
