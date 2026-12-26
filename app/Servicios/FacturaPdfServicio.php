<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/Modelos/FacturaModelo.php';
require_once __DIR__ . '/EnlaceCifradoServicio.php';

const FACTURA_PDF_DIAS_ENLACE = 30;

function factura_pdf_carpeta(): string
{
    $carpeta = factura_carpeta() . '/pdf';

    if (!is_dir($carpeta) && !mkdir($carpeta, 0775, true) && !is_dir($carpeta)) {
        throw new RuntimeException('No se pudo crear la carpeta de PDF de facturas.');
    }

    if (!is_writable($carpeta)) {
        throw new RuntimeException('La carpeta de PDF de facturas no tiene permiso de escritura.');
    }

    $htaccess = $carpeta . '/.htaccess';
    if (!is_file($htaccess)) {
        @file_put_contents($htaccess, "Require all denied\n");
    }

    return $carpeta;
}

function factura_pdf_ruta(int $facturaId): string
{
    return factura_pdf_carpeta() . '/factura_' . $facturaId . '.pdf';
}

function factura_pdf_nombre(array $factura): string
{
    $serie = preg_replace('/[^A-Za-z0-9._-]/', '_', (string) ($factura['serie_numero'] ?? 'factura')) ?: 'factura';

    return $serie . '.pdf';
}

function factura_ruta_zip(array $factura): ?string
{
    $nombre = basename((string) ($factura['archivo_zip'] ?? ''));
    if ($nombre === '' || str_contains($nombre, '..')) {
        return null;
    }

    $ruta = factura_carpeta() . '/' . $nombre;

    return is_file($ruta) ? $ruta : null;
}

function factura_xml_direccion(SimpleXMLElement $xml, string $parte): string
{
    factura_xml_preparar($xml);
    $linea = factura_xml_valor(
        $xml,
        '/*/cac:' . $parte . '/cac:Party/cac:PartyLegalEntity/cac:RegistrationAddress/cac:AddressLine/cbc:Line'
    );
    if ($linea !== '') {
        return $linea;
    }

    return factura_xml_valor(
        $xml,
        '/*/cac:' . $parte . '/cac:Party/cac:PartyLegalEntity/cac:RegistrationAddress/cbc:StreetName'
    );
}

function factura_datos_para_pdf(array $factura): array
{
    $datos = $factura;
    $datos['items'] = factura_items((int) $factura['id']);
    $datos['emisor_direccion'] = '';
    $datos['fecha_vencimiento'] = '';
    $datos['monto_letras'] = (string) ($factura['nota'] ?? '');

    $rutaZip = factura_ruta_zip($factura);
    if ($rutaZip === null) {
        return $datos;
    }

    $xmlZip = factura_xml_desde_zip($rutaZip);
    if (empty($xmlZip['ok'])) {
        return $datos;
    }

    $lectura = factura_leer_xml((string) $xmlZip['contenido']);
    if (!empty($lectura['ok']) && is_array($lectura['datos'] ?? null)) {
        $datos = array_merge($datos, $lectura['datos']);
        $datos['items'] = $lectura['datos']['items'];
        $datos['monto_letras'] = (string) ($lectura['datos']['nota'] ?? $datos['monto_letras']);
    }

    $xml = @simplexml_load_string((string) $xmlZip['contenido']);
    if ($xml instanceof SimpleXMLElement) {
        $datos['emisor_direccion'] = factura_xml_direccion($xml, 'AccountingSupplierParty');
        $direccionCliente = factura_xml_direccion($xml, 'AccountingCustomerParty');
        if ($direccionCliente !== '') {
            $datos['cliente_direccion'] = $direccionCliente;
        }
        factura_xml_preparar($xml);
        $datos['fecha_vencimiento'] = factura_xml_valor($xml, '/*/cbc:DueDate');
    }

    return $datos;
}

function factura_pdf_generar(array $factura): array
{
    $facturaId = (int) ($factura['id'] ?? 0);
    if ($facturaId <= 0) {
        return ['ok' => false, 'mensaje' => 'La factura no existe.'];
    }

    try {
        $datos = factura_datos_para_pdf($factura);
        $pdf = factura_pdf_construir($datos);
        $ruta = factura_pdf_ruta($facturaId);
        if (file_put_contents($ruta, $pdf, LOCK_EX) === false) {
            return ['ok' => false, 'mensaje' => 'No se pudo guardar el PDF de la factura.'];
        }
    } catch (Throwable $e) {
        error_log('Error al generar PDF de factura: ' . $e->getMessage());
        return ['ok' => false, 'mensaje' => 'No se pudo generar el PDF desde el XML de la factura.'];
    }

    return [
        'ok' => true,
        'ruta' => $ruta,
        'nombre' => factura_pdf_nombre($factura),
    ];
}

function factura_pdf_asegurar(array $factura): array
{
    $ruta = factura_pdf_ruta((int) $factura['id']);
    if (is_file($ruta) && filesize($ruta) > 0) {
        return [
            'ok' => true,
            'ruta' => $ruta,
            'nombre' => factura_pdf_nombre($factura),
        ];
    }

    return factura_pdf_generar($factura);
}

function factura_pdf_token(int $facturaId): string
{
    return enlace_cifrar([
        'f' => $facturaId,
        'e' => time() + (FACTURA_PDF_DIAS_ENLACE * 86400),
        'p' => 'pdf',
    ]);
}

function factura_pdf_por_token(string $token): ?array
{
    $datos = enlace_descifrar($token);
    if ($datos === null) {
        return null;
    }

    $facturaId = (int) ($datos['f'] ?? 0);
    $expira = (int) ($datos['e'] ?? 0);
    $proposito = (string) ($datos['p'] ?? '');

    if ($facturaId <= 0 || $proposito !== 'pdf' || $expira < time()) {
        return null;
    }

    $factura = factura_por_id($facturaId);
    if ($factura === null) {
        return null;
    }

    if (factura_normalizar_ruc((string) $factura['emisor_ruc']) !== factura_ruc_emisor()) {
        return null;
    }

    return $factura;
}

function factura_pdf_url(array $factura): string
{
    return url_absoluta('factura_pdf.php?d=' . rawurlencode(factura_pdf_token((int) $factura['id'])));
}

function factura_pdf_texto(string $texto): string
{
    $convertido = @iconv('UTF-8', 'Windows-1252//TRANSLIT', $texto);
    if (!is_string($convertido)) {
        $convertido = preg_replace('/[^\x20-\x7E]/', '?', $texto) ?? $texto;
    }

    return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $convertido);
}

function factura_pdf_ancho(string $texto, float $tamano): float
{
    $limpio = @iconv('UTF-8', 'Windows-1252//TRANSLIT', $texto);
    if (!is_string($limpio)) {
        $limpio = $texto;
    }

    return strlen($limpio) * $tamano * 0.5;
}

function factura_pdf_partir(string $texto, float $tamano, float $anchoMax): array
{
    $texto = trim(preg_replace('/\s+/', ' ', $texto) ?? $texto);
    if ($texto === '') {
        return [''];
    }

    $palabras = explode(' ', $texto);
    $lineas = [];
    $actual = '';

    foreach ($palabras as $palabra) {
        $prueba = $actual === '' ? $palabra : $actual . ' ' . $palabra;
        if (factura_pdf_ancho($prueba, $tamano) <= $anchoMax) {
            $actual = $prueba;
            continue;
        }

        if ($actual !== '') {
            $lineas[] = $actual;
        }

        if (factura_pdf_ancho($palabra, $tamano) <= $anchoMax) {
            $actual = $palabra;
            continue;
        }

        $trozo = '';
        $largo = mb_strlen($palabra);
        for ($i = 0; $i < $largo; $i++) {
            $letra = mb_substr($palabra, $i, 1);
            if ($trozo !== '' && factura_pdf_ancho($trozo . $letra, $tamano) > $anchoMax) {
                $lineas[] = $trozo;
                $trozo = $letra;
            } else {
                $trozo .= $letra;
            }
        }
        $actual = $trozo;
    }

    if ($actual !== '') {
        $lineas[] = $actual;
    }

    return $lineas === [] ? [''] : $lineas;
}

function factura_pdf_construir(array $datos): string
{
    $paginaAncho = 595.28;
    $paginaAlto = 841.89;
    $margen = 40.0;
    $paginas = [];
    $contenido = '';
    $y = $paginaAlto - $margen;

    $nuevaPagina = static function () use (&$paginas, &$contenido, &$y, $paginaAlto, $margen): void {
        if ($contenido !== '') {
            $paginas[] = $contenido;
        }
        $contenido = '';
        $y = $paginaAlto - $margen;
    };

    $asegurar = static function (float $alto) use (&$y, $margen, $nuevaPagina): void {
        if ($y - $alto < $margen + 24) {
            $nuevaPagina();
        }
    };

    $texto = static function (float $x, float $yPos, string $valor, float $tamano = 10, string $fuente = 'F1') use (&$contenido): void {
        $contenido .= 'BT /' . $fuente . ' ' . sprintf('%.2F', $tamano) . ' Tf '
            . sprintf('%.2F %.2F', $x, $yPos) . ' Td (' . factura_pdf_texto($valor) . ") Tj ET\n";
    };

    $linea = static function (float $x1, float $y1, float $x2, float $y2) use (&$contenido): void {
        $contenido .= sprintf("%.2F %.2F m %.2F %.2F l S\n", $x1, $y1, $x2, $y2);
    };

    $tipo = factura_tipo_nombre((string) ($datos['tipo_documento'] ?? '01'));
    $serie = (string) ($datos['serie_numero'] ?? '');
    $moneda = (string) ($datos['moneda'] ?? 'PEN');

    $texto($margen, $y, (string) ($datos['emisor_razon_social'] ?? 'Sayge Perú'), 14, 'F2');
    $y -= 16;
    $texto($margen, $y, 'RUC ' . (string) ($datos['emisor_ruc'] ?? ''), 10, 'F2');
    $y -= 13;
    foreach (factura_pdf_partir((string) ($datos['emisor_direccion'] ?? ''), 9, 320) as $parte) {
        if ($parte === '') {
            continue;
        }
        $texto($margen, $y, $parte, 9);
        $y -= 12;
    }

    $cajaX = 360;
    $cajaY = $paginaAlto - $margen - 62;
    $contenido .= sprintf("%.2F %.2F 195 70 re S\n", $cajaX, $cajaY);
    $texto($cajaX + 12, $cajaY + 48, 'RUC ' . (string) ($datos['emisor_ruc'] ?? ''), 10, 'F2');
    $texto($cajaX + 12, $cajaY + 32, strtoupper($tipo) . ' ELECTRÓNICA', 10, 'F2');
    $texto($cajaX + 12, $cajaY + 16, $serie, 12, 'F2');

    $y = min($y, $cajaY) - 18;
    $linea($margen, $y, $paginaAncho - $margen, $y);
    $y -= 18;

    $texto($margen, $y, 'Cliente', 9, 'F2');
    $texto(300, $y, 'Fecha de emisión', 9, 'F2');
    $y -= 13;
    foreach (factura_pdf_partir((string) ($datos['cliente_razon_social'] ?? ''), 10, 250) as $i => $parte) {
        $texto($margen, $y, $parte, 10);
        if ($i === 0) {
            $texto(300, $y, formato_fecha((string) ($datos['fecha_emision'] ?? '')), 10);
        }
        $y -= 13;
    }
    $texto($margen, $y, 'Documento: ' . (string) ($datos['cliente_documento'] ?? ''), 10);
    $texto(300, $y, 'Moneda: ' . $moneda, 10);
    $y -= 13;
    if (!empty($datos['fecha_vencimiento'])) {
        $texto(300, $y, 'Vencimiento: ' . formato_fecha((string) $datos['fecha_vencimiento']), 10);
    }
    $texto($margen, $y, 'Forma de pago: ' . ((string) ($datos['forma_pago'] ?? '') ?: '-'), 10);
    $y -= 13;
    foreach (factura_pdf_partir('Dirección: ' . ((string) ($datos['cliente_direccion'] ?? '') ?: '-'), 10, $paginaAncho - (2 * $margen)) as $parte) {
        $texto($margen, $y, $parte, 10);
        $y -= 13;
    }

    $y -= 8;
    $asegurar(40);
    $contenido .= "0.15 0.15 0.15 RG 0.15 0.15 0.15 rg\n";
    $contenido .= sprintf("%.2F %.2F %.2F 18 re f\n", $margen, $y - 4, $paginaAncho - (2 * $margen));
    $contenido .= "1 1 1 rg\n";
    $texto($margen + 4, $y, 'Ítem', 8, 'F2');
    $texto($margen + 32, $y, 'Descripción', 8, 'F2');
    $texto(330, $y, 'Cant.', 8, 'F2');
    $texto(380, $y, 'P. unit.', 8, 'F2');
    $texto(450, $y, 'IGV', 8, 'F2');
    $texto(500, $y, 'Total', 8, 'F2');
    $contenido .= "0 0 0 rg 0 0 0 RG\n";
    $y -= 20;

    $items = is_array($datos['items'] ?? null) ? $datos['items'] : [];
    foreach ($items as $item) {
        $descripcion = (string) ($item['descripcion'] ?? '');
        $codigo = trim((string) ($item['codigo'] ?? ''));
        if ($codigo !== '') {
            $descripcion = $codigo . ' · ' . $descripcion;
        }
        $lineasDesc = factura_pdf_partir($descripcion, 8, 280);
        $altoFila = max(16, (count($lineasDesc) * 11) + 4);
        $asegurar($altoFila + 4);

        $texto($margen + 4, $y, (string) ((int) ($item['item'] ?? 0)), 8);
        foreach ($lineasDesc as $i => $parte) {
            $texto($margen + 32, $y - ($i * 11), $parte, 8);
        }
        $texto(330, $y, number_format((float) ($item['cantidad'] ?? 0), 2, '.', ','), 8);
        $texto(380, $y, number_format((float) ($item['precio_unitario'] ?? 0), 2, '.', ','), 8);
        $texto(450, $y, number_format((float) ($item['igv'] ?? 0), 2, '.', ','), 8);
        $texto(500, $y, number_format((float) ($item['total'] ?? 0), 2, '.', ','), 8);
        $y -= $altoFila;
        $linea($margen, $y + 8, $paginaAncho - $margen, $y + 8);
    }

    $y -= 10;
    $asegurar(90);
    $texto(360, $y, 'Gravado', 10);
    $texto(470, $y, factura_monto($datos['gravado'] ?? 0, $moneda), 10);
    $y -= 14;
    $texto(360, $y, 'IGV', 10);
    $texto(470, $y, factura_monto($datos['igv'] ?? 0, $moneda), 10);
    $y -= 16;
    $texto(360, $y, 'Total', 12, 'F2');
    $texto(470, $y, factura_monto($datos['total'] ?? 0, $moneda), 12, 'F2');
    $y -= 22;

    $letras = trim((string) ($datos['monto_letras'] ?? ''));
    $letras = preg_replace('/^son:\s*/i', '', $letras) ?? $letras;
    if ($letras !== '') {
        foreach (factura_pdf_partir('Son: ' . $letras, 9, $paginaAncho - (2 * $margen)) as $parte) {
            $asegurar(14);
            $texto($margen, $y, $parte, 9);
            $y -= 12;
        }
    }

    $y -= 10;
    $asegurar(28);
    $texto($margen, $y, 'Representación impresa del comprobante electrónico generado desde el XML.', 8);
    $y -= 12;
    $texto($margen, $y, 'Sayge Perú', 8);

    $paginas[] = $contenido;
    $totalPaginas = count($paginas);

    $objetos = [];
    $objetos[] = '<< /Type /Catalog /Pages 2 0 R >>';
    $kids = [];
    $idPagina = 3;
    $idFuente = 3 + ($totalPaginas * 2);
    $idFuenteBold = $idFuente + 1;

    for ($i = 0; $i < $totalPaginas; $i++) {
        $kids[] = $idPagina . ' 0 R';
        $idPagina += 2;
    }

    $objetos[] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . $totalPaginas . ' >>';

    $idPagina = 3;
    foreach ($paginas as $indice => $stream) {
        $pie = "BT /F1 8 Tf 40 24 Td (" . factura_pdf_texto('Página ' . ($indice + 1) . ' de ' . $totalPaginas) . ") Tj ET\n";
        $stream .= $pie;
        $idContenido = $idPagina + 1;
        $objetos[] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595.28 841.89] /Resources << /Font << /F1 '
            . $idFuente . ' 0 R /F2 ' . $idFuenteBold . ' 0 R >> >> /Contents ' . $idContenido . ' 0 R >>';
        $objetos[] = '<< /Length ' . strlen($stream) . " >>\nstream\n" . $stream . 'endstream';
        $idPagina += 2;
    }

    $objetos[] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
    $objetos[] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';

    $pdf = "%PDF-1.4\n";
    $offsets = [0];
    foreach ($objetos as $i => $objeto) {
        $offsets[] = strlen($pdf);
        $pdf .= ($i + 1) . " 0 obj\n" . $objeto . "\nendobj\n";
    }

    $xref = strlen($pdf);
    $pdf .= "xref\n0 " . (count($objetos) + 1) . "\n";
    $pdf .= "0000000000 65535 f \n";
    for ($i = 1; $i <= count($objetos); $i++) {
        $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
    }
    $pdf .= 'trailer << /Size ' . (count($objetos) + 1) . " /Root 1 0 R >>\n";
    $pdf .= "startxref\n" . $xref . "\n%%EOF";

    return $pdf;
}
