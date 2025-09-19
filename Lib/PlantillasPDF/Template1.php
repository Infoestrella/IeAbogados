<?php

namespace FacturaScripts\Plugins\IeAbogados\Lib\PlantillasPDF;

use FacturaScripts\Plugins\PlantillasPDF\Lib\PlantillasPDF\Template1 as ParentClass;
use FacturaScripts\Core\Tools;
use DeepCopy\DeepCopy;
use FacturaScripts\Core\Base\DataBase\DataBaseWhere;
use FacturaScripts\Core\Model\Contacto;

class Template1 extends ParentClass
{
    protected function headerLeft(): string
    {
        $contactData = [];
        foreach (['telefono1', 'telefono2', 'email', 'web'] as $field) {
            if ($this->empresa->{$field}) {
                $contactData[] = $this->empresa->{$field};
            }
        }

        if ($this->format->nombre === 'Condicionado' || $this->format->nombre === 'CondicionadoFijo'){
            $title = '<h1 class="title">Hoja de encargo profesional</h1>' . $this->spacer();
        }else{
            $title = $this->showHeaderTitle ? '<h1 class="title">' . $this->get('headertitle') . '</h1>' . $this->spacer() : '';
        }

        if ($this->isSketchInvoice()) {
            $title .= '<div class="color-red font-big font-bold">' . Tools::lang()->trans('invoice-is-sketch') . '</div>';
        }

        if ($this->format->nombre === 'Condicionado' || $this->format->nombre === 'CondicionadoFijo'){
            return '<table class="table-big">'
            . '<tr>'
                . '<td>' . $title . '</td>'
                . '<td align="right"><img src="' . $this->logoPath . '" height="' . $this->get('logosize') . '"/></td>'
            . '</tr>'
            . '</table>';
        }else{
            return '<table class="table-big">'
            . '<tr>'
            . '<td>' . $title
            . '<p><b>' . $this->empresa->nombre . '</b>'
            . '<br/>' . $this->empresa->tipoidfiscal . ': ' . $this->empresa->cifnif
            . '<br/>' . $this->combineAddress($this->empresa) . '</p>' . $this->spacer()
            . '<p>' . implode(' · ', $contactData) . '</p>'
            . '</td>'
            . '<td align="right"><img src="' . $this->logoPath . '" height="' . $this->get('logosize') . '"/></td>'
            . '</tr>'
            . '</table>';
        }

    }

    public function addInvoiceHeader($model): void
    {
        $html = $this->getInvoiceHeaderBilling($model)
            . $this->getInvoiceHeaderShipping($model)
            . $this->getInvoiceHeaderResume($model);

        $text1 = '';

        $text1 = '<style>
                    .justified {
                        text-align: justify;
                        text-indent: 5em;
                        margin: 0; /* Elimina el margen externo */
                        padding: 0; /* Elimina el relleno interno */
                        list-style-position: inside;
                        margin: 0 0 10px 0;
                        }
                </style>';

        if ($model->idcontactoenv){
            $legalrepresentative = new Contacto();
            $where = [new DataBaseWhere('idcontacto', $model->idcontactoenv)];
            $legalrepresentative->loadWhere($where);

            $text1 .= '<p class="justified"><b>Don ' . $legalrepresentative->nombre;
            $text1 .= ', con DNI ' . $legalrepresentative->apartado . '</b>';
            $text1 .= ', de la localidad de ' . $legalrepresentative->ciudad;
            $text1 .= ', y domicilio en ' . $legalrepresentative->direccion;
            $text1 .= 'en representación de ' . $this->getSubjectName($model);
        }else{
            $text1 .= '<p class="justified"><b>Don ' . $this->getSubjectName($model);
        }      
        
        $text1 .= ', con ' . $this->getSubjectIdFiscalStr($model) . '</b>';
        $text1 .= ', de la localidad de ' . $model->ciudad;
        $text1 .= ', y domicilio en ' . $model->direccion;
        $text1 .= ' encarga a D. Jesús Real Vázquez la dirección letrada del procedimiento:</p>';

        $text1 .= $this->addLines($model);

        $text1 .= '<p class="justified">La ejecución de dichos trabajos profesionales se efectuará en régimen de arrendamiento de servicios,';
        $text1 .= ' con arreglo a las normas deontológicas de la Abogacía y las cláusulas previstas en esta hoja de';
        $text1 .= ' encargo profesional:</p>';

        $text1 .= '<p class = "justified"><b>1ª.</b> Los honorarios profesionales del letrado que recibe el encargo se presupuestan como sigue:</p>';
        
        if ($model->firstpayment>0 && $model->codpago!=6 && $model->codpago!=7){
            $text1 .= '<p class="justified">- A la firma de la presente hoja de encargo el cliente abonará la cantidad de ' . Tools::money($model->firstpayment);
        }

        if ($model->codpago == 5){
            $text1 .= '<p class="justified">- Tras la resolución que ponga fin al procedimiento, el cliente abonará el 20%, más los impuestos';
            $text1 .= ' de las cantidades recuperadas por el cliente (en el supuesto de reclamación por el mismo) o de las cantidadades en que';
            $text1 .= ' se reduzca la deuda (en el supuesto en el que el cliente sea reclamado).</p>';
        }

        if ($model->codpago == 6){
            $text1 .= '<p class="justified">- A la firma de la presente hoja de encargo, el cliente deberá abonar la cantidad de ' . Tools::money($model->totaleuros / 2) . '</p>';
            $text1 .= '<p class="justified">- 5 días antes de la celebración de la vista o, en el caso de que no se celebre vista, al momento';
            $text1 .= ' de notificar la resolución que ponga fín al procedimiento, el cliente deberá abonar la cantidad de ' . Tools::money($model->totaleuros / 2) . '</p>';
        }
        
        if ($model->codpago == 7){
            $text1 .= '<p class="justified">- A la firma de la presente hoja de encargo, el cliente deberá abonar la cantidad de ' . Tools::money($model->totaleuros) . '</p>';
        }
        
        $text1 .= '<p class="justified"><b>2ª.</b>Las cantidades devengadas deberán ser abonadas mediante ingreso en la cuenta de ImaginBank: ES77 2100 1999 7801 0093 9349</p>';
        
        $text1 .= '<p class="justified"><b>3ª.</b>Para aquellos asuntos en los que el cliente decida no continuar con el trabajo expuesto en su';
        $text1 .= ' hoja de encargo antes de la finalización del asunto, deberá abonar los honorarios respecto al trabajo';
        $text1 .= ' realizado hasta el momento en el que nos comunique, de forma fehaciente, la no continuidad o se solicite';
        $text1 .= ' formalmente la venia. En este caso, dichos honorarios se minutarán según los Criterios Orientadores del Ilustre';
        $text1 .= ' Colegio de Abogados de Badajoz. Si hubiere cantidades entregadas por haberse producido algún pago';
        $text1 .= ' pago parcial en el asunto, quedarán en todo momento a favor de este despacho.</p>';
        
        $text1 .= '<p class="justified"><b>4ª. ';

        if ($model->codpago == 5){
            $text1 .= '</b>Cuando hubiere lugar en el procedimiento a condena en costas favorable al cliente, <b>quedarán';
            $text1 .= ' en cualquier caso en beneficio del letrado. ';
        }

        $text1 .= 'El cliente acepta expresamente la cesión de costas mediante la firma del presente documento, a';
        $text1 .= ' favor de Jesús Real Vázquez,</b> que podrá ejercitar de forma directa, y en su nombre, las acciones';
        $text1 .= ' judiciales precisas para su cobro. El importe de la presente hoja de encargo se devengará íntegramente';
        $text1 .= ' a la firma del presente documento, con independencia de comprender el estudio previo, la personación';
        $text1 .= ' y el resto de las actuaciones judiciales necesarias hasta la sentencia.</p>';

        $text1 .= '<table width="500"><tr><td style="height:150px;" valign="top">El cliente</td><td valign="top">Jesús Real</td></table>';

        $text1 .= '<p class="justified"><b>5ª.</b>Los honorarios presupuestados no incluyen los honorarios de procuradores ni de cualquier otros';
        $text1 .= ' profesionales que por la naturaleza del encargo deban intervenir en el mismo, ni los gastos por desplazamientos o de otra naturaleza,';
        $text1 .= ' ni los suplidos que puedan ocasionarse en la ejecución de los trabajos de este encargo. Todo lo cual será objeto de una factura específica';
        $text1 .= ' y detallada. Los gastos de desplazamiento serán computados a 0,29€/km</p>';

        $text1 .= '<p class="justified"><b>6ª.<b>La firma del presente documento, así como el abono de las cuantías en las condiciones descritas';
        $text1 .= ' sirve para que Jesús Real comience y/o continúe con el trabajo anteriormente desglosado.</b></p>';

        $text1 .= '</ol>';

        $sign = '';
        $sign .= '<table width="500"><tr><td colspan="2">En Almendralejo, a ' . $model->fecha . ' <td></tr>';
        $sign .= '<tr><td style="height:150px;" valign="top">El cliente</td><td valign="top">Jesús Real</td></table>';

        if ($this->format->nombre === 'Condicionado' || $this->format->nombre === 'CondicionadoFijo'){
            $this->writeHTML($text1 . $sign);
        }else{
            $this->writeHTML('<table class="table-big table-border"><tr>' . $html . '</tr></table><br/>');
        }
        
    }

    public function addInvoiceLines($model): void
    {
        $lines = $model->getLines();
        $this->autoHideLineColumns($lines);

        $tHead = '<thead><tr>';
        foreach ($this->getInvoiceLineFields() as $field) {
            $tHead .= '<th class="' . $field['css'] . '" align="' . $field['align'] . '">' . $field['title'] . '</th>';
        }
        $tHead .= '</tr></thead>';

        $tBody = '';
        $numLinea = 1;
        $tLines = [];
        foreach ($lines as $line) {
            $tLines[] = $line;
            $line->numlinea = $numLinea;
            $tBody .= '<tr>';
            foreach ($this->getInvoiceLineFields() as $field) {
                $tBody .= '<td class="' . $field['css'] . '" align="' . $field['align'] . '" valign="top">' . $this->getInvoiceLineValue($model, $line, $field) . '</td>';
            }
            $tBody .= '</tr>';
            $numLinea++;

            if (property_exists($line, 'salto_pagina') && $line->salto_pagina) {
                $this->writeHTML('<div class="table-lines"><table class="table-big table-list">' . $tHead . $tBody . '</table></div>');
                $this->writeHTML($this->getInvoiceTotalsPartial($model, $tLines, 'mt-20'));
                $this->mpdf->AddPage();
                $tBody = '';
            }
        }
        
        if ($this->format->nombre !== 'Condicionado' && $this->format->nombre !== 'CondicionadoFijo'){
            $this->writeHTML('<div class="table-lines"><table class="table-big table-list">' . $tHead . $tBody . '</table></div>');
        }

        // clonamos el documento y añadimos los totales para ver si salta de página
        $copier = new DeepCopy();
        $clonedPdf = $copier->copy($this->mpdf);
        $clonedPdf->writeHTML($this->getInvoiceTotalsFinal($model, 'mt-20'));

        // comprobamos si clonedPdf tiene más páginas que el original
        if (count($clonedPdf->pages) > count($this->mpdf->pages)) {
            $this->mpdf->AddPage();
        }

        // si tiene las mismas páginas, añadimos los totales
        $this->writeHTML($this->getInvoiceTotalsFinal($model, 'mt-20'));
    }

    public function addLines($model)
    {
        $lines = $model->getLines();

        $table = '';
        $table = '<table class="justified">';

        foreach ($lines as $line) {
            $table .= '<tr>';
            $table .=  '<td><b>'. $line->descripcion .'</b></td>';
            $table .= '</tr>';
        }

        $table .= '</table>';
        return $table;

    }
}