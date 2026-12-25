<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

const FACTURA_RUC_EMISOR = '10106823095';
const FACTURA_MAX_ARCHIVOS = 100;

function factura_ruc_emisor(): string
{
    return FACTURA_RUC_EMISOR;
}

function factura_normalizar_ruc(string $ruc): string
{
    return preg_replace('/\D+/', '', $ruc) ?? '';
}

function factura_normalizar_hora(?string $hora): ?string
{
    $hora = trim((string) $hora);
    if ($hora === '') {
        return null;
    }

    if (!preg_match('/^(\d{1,2}):(\d{2})(?::(\d{2}))?/', $hora, $partes)) {
        return null;
    }

    return sprintf('%02d:%02d:%02d', (int) $partes[1], (int) $partes[2], (int) ($partes[3] ?? 0));
}

function factura_carpeta(): string
{
    $carpeta = dirname(__DIR__, 2) . '/uploads/facturas';

    if (!is_dir($carpeta) && !mkdir($carpeta, 0775, true) && !is_dir($carpeta)) {
        throw new RuntimeException('No se pudo crear la carpeta de facturas.');
    }

    if (!is_writable($carpeta)) {
        throw new RuntimeException('La carpeta uploads/facturas no tiene permiso de escritura.');
    }

    return $carpeta;
}

function factura_error_subida(int $error): string
{
    return match ($error) {
        UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'El ZIP supera el tamaño máximo permitido por el hosting.',
        UPLOAD_ERR_PARTIAL => 'El ZIP se subió incompleto. Inténtalo de nuevo.',
        UPLOAD_ERR_NO_FILE => 'Selecciona un archivo ZIP.',
        UPLOAD_ERR_NO_TMP_DIR => 'El hosting no tiene carpeta temporal para subir archivos.',
        UPLOAD_ERR_CANT_WRITE => 'El hosting no pudo guardar el ZIP temporal.',
        UPLOAD_ERR_EXTENSION => 'Una extensión de PHP bloqueó la subida del ZIP.',
        default => 'No se pudo subir el archivo.',
    };
}

function factura_tipo_nombre(string $tipo): string
{
    return match ($tipo) {
        '01' => 'Factura',
        '03' => 'Boleta',
        '07' => 'Nota de crédito',
        '08' => 'Nota de débito',
        default => 'Comprobante ' . $tipo,
    };
}

function factura_listar(string $busqueda = '', int $anio = 0, int $mes = 0): array
{
    $sql = 'SELECT id, tipo_documento, serie_numero, fecha_emision, cliente_documento,
                   cliente_razon_social, moneda, total, archivo_zip
            FROM facturas
            WHERE emisor_ruc = :emisor';
    $params = ['emisor' => factura_ruc_emisor()];

    if ($anio > 0) {
        $sql .= ' AND YEAR(fecha_emision) = :anio';
        $params['anio'] = $anio;
    }

    if ($mes >= 1 && $mes <= 12) {
        $sql .= ' AND MONTH(fecha_emision) = :mes';
        $params['mes'] = $mes;
    }

    if ($busqueda !== '') {
        $sql .= ' AND (serie_numero LIKE :q_serie
                   OR cliente_documento LIKE :q_doc
                   OR cliente_razon_social LIKE :q_razon
                   OR emisor_razon_social LIKE :q_emisor)';
        $like = '%' . $busqueda . '%';
        $params['q_serie'] = $like;
        $params['q_doc'] = $like;
        $params['q_razon'] = $like;
        $params['q_emisor'] = $like;
    }

    $sql .= ' ORDER BY fecha_emision DESC, id DESC';
    $stmt = db()->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll();
}

function factura_anios_disponibles(): array
{
    $anioActual = (int) date('Y');
    $anios = [];

    for ($desplazamiento = 0; $desplazamiento < 5; $desplazamiento++) {
        $anios[] = $anioActual - $desplazamiento;
    }

    return $anios;
}

function factura_meses(): array
{
    return [
        1 => 'Enero',
        2 => 'Febrero',
        3 => 'Marzo',
        4 => 'Abril',
        5 => 'Mayo',
        6 => 'Junio',
        7 => 'Julio',
        8 => 'Agosto',
        9 => 'Septiembre',
        10 => 'Octubre',
        11 => 'Noviembre',
        12 => 'Diciembre',
    ];
}

function factura_por_id(int $id): ?array
{
    $stmt = db()->prepare('SELECT * FROM facturas WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $id]);
    $fila = $stmt->fetch();

    return $fila ?: null;
}

function factura_items(int $facturaId): array
{
    $stmt = db()->prepare(
        'SELECT item, codigo, descripcion, unidad, cantidad, valor_unitario,
                precio_unitario, igv, total
         FROM factura_items
         WHERE factura_id = :factura_id
         ORDER BY item ASC, id ASC'
    );
    $stmt->execute(['factura_id' => $facturaId]);

    return $stmt->fetchAll();
}

function factura_items_de_listado(array $facturas): array
{
    $ids = [];
    foreach ($facturas as $factura) {
        $ids[] = (int) $factura['id'];
    }

    if ($ids === []) {
        return [];
    }

    $marcadores = implode(',', array_fill(0, count($ids), '?'));
    $stmt = db()->prepare(
        "SELECT factura_id, item, codigo, descripcion, unidad, cantidad,
                precio_unitario, total
         FROM factura_items
         WHERE factura_id IN ($marcadores)
         ORDER BY factura_id ASC, item ASC, id ASC"
    );
    $stmt->execute($ids);

    $items = [];
    foreach ($stmt->fetchAll() as $item) {
        $items[(int) $item['factura_id']][] = $item;
    }

    return $items;
}

function factura_existente(string $emisorRuc, string $tipo, string $serieNumero): ?array
{
    $stmt = db()->prepare(
        'SELECT id, serie_numero
         FROM facturas
         WHERE emisor_ruc = :emisor_ruc
           AND tipo_documento = :tipo
           AND serie_numero = :serie_numero
         LIMIT 1'
    );
    $stmt->execute([
        'emisor_ruc' => $emisorRuc,
        'tipo' => $tipo,
        'serie_numero' => $serieNumero,
    ]);
    $fila = $stmt->fetch();

    return $fila ?: null;
}

function factura_cliente_id(string $documento): ?int
{
    $stmt = db()->prepare('SELECT id FROM clientes WHERE ruc = :ruc LIMIT 1');
    $stmt->execute(['ruc' => $documento]);
    $fila = $stmt->fetch();

    return $fila ? (int) $fila['id'] : null;
}

function factura_asegurar_cliente(string $documento, string $razonSocial): array
{
    $ruc = factura_normalizar_ruc($documento);
    $existente = factura_cliente_id($ruc !== '' ? $ruc : $documento);
    if ($existente !== null) {
        return ['id' => $existente, 'creado' => false];
    }

    if (!preg_match('/^\d{11}$/', $ruc)) {
        return ['id' => null, 'creado' => false];
    }

    $nombre = trim($razonSocial);
    if ($nombre === '') {
        $nombre = 'Cliente ' . $ruc;
    }
    if (mb_strlen($nombre) > 255) {
        $nombre = mb_substr($nombre, 0, 255);
    }

    try {
        $stmt = db()->prepare(
            'INSERT INTO clientes (ruc, razon_social, telefono, correo)
             VALUES (:ruc, :razon_social, NULL, NULL)'
        );
        $stmt->execute([
            'ruc' => $ruc,
            'razon_social' => $nombre,
        ]);

        return ['id' => (int) db()->lastInsertId(), 'creado' => true];
    } catch (Throwable $e) {
        $reintento = factura_cliente_id($ruc);
        return ['id' => $reintento, 'creado' => false];
    }
}

function factura_xml_desde_zip(string $rutaZip): array
{
    if (!class_exists('ZipArchive')) {
        return ['ok' => false, 'mensaje' => 'El hosting no tiene habilitada la extensión ZIP de PHP.'];
    }

    $zip = new ZipArchive();

    if ($zip->open($rutaZip) !== true) {
        return ['ok' => false, 'mensaje' => 'No se pudo abrir el archivo ZIP.'];
    }

    $xmlNombre = null;
    $xmlContenido = null;

    for ($i = 0; $i < $zip->numFiles; $i++) {
        $nombre = (string) $zip->getNameIndex($i);
        $base = basename(str_replace('\\', '/', $nombre));

        if ($base === '' || str_contains($nombre, '..')) {
            continue;
        }

        if (!preg_match('/\.xml$/i', $base) || preg_match('/^R-?/i', $base)) {
            continue;
        }

        $contenido = $zip->getFromIndex($i);
        if ($contenido === false || trim($contenido) === '') {
            continue;
        }

        $xmlNombre = $base;
        $xmlContenido = $contenido;
        break;
    }

    $zip->close();

    if ($xmlNombre === null || $xmlContenido === null) {
        return ['ok' => false, 'mensaje' => 'El ZIP no contiene el XML de la factura.'];
    }

    return [
        'ok' => true,
        'nombre' => $xmlNombre,
        'contenido' => $xmlContenido,
    ];
}

function factura_xml_texto(?SimpleXMLElement $nodo): string
{
    return trim(html_entity_decode((string) $nodo, ENT_QUOTES | ENT_XML1, 'UTF-8'));
}

function factura_xml_preparar(SimpleXMLElement $xml): void
{
    $ns = $xml->getNamespaces(true);
    $xml->registerXPathNamespace('cbc', $ns['cbc'] ?? 'urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2');
    $xml->registerXPathNamespace('cac', $ns['cac'] ?? 'urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2');
}

function factura_xml_valor(SimpleXMLElement $xml, string $consulta): string
{
    $nodos = $xml->xpath($consulta);

    return $nodos ? factura_xml_texto($nodos[0]) : '';
}

function factura_leer_xml(string $contenido): array
{
    $xml = @simplexml_load_string($contenido);

    if (!$xml instanceof SimpleXMLElement) {
        return ['ok' => false, 'mensaje' => 'El XML de la factura no es válido.'];
    }

    factura_xml_preparar($xml);
    $raiz = $xml->getName();

    $tipo = factura_xml_valor($xml, '/*/cbc:InvoiceTypeCode');
    if ($tipo === '' && $raiz === 'CreditNote') {
        $tipo = '07';
    } elseif ($tipo === '' && $raiz === 'DebitNote') {
        $tipo = '08';
    }

    $serieNumero = factura_xml_valor($xml, '/*/cbc:ID');
    $fecha = factura_xml_valor($xml, '/*/cbc:IssueDate');
    $emisorId = factura_xml_valor($xml, '/*/cac:AccountingSupplierParty/cac:Party/cac:PartyIdentification/cbc:ID');
    $clienteId = factura_xml_valor($xml, '/*/cac:AccountingCustomerParty/cac:Party/cac:PartyIdentification/cbc:ID');
    $emisorNombre = factura_xml_valor($xml, '/*/cac:AccountingSupplierParty/cac:Party/cac:PartyLegalEntity/cbc:RegistrationName');
    if ($emisorNombre === '') {
        $emisorNombre = factura_xml_valor($xml, '/*/cac:AccountingSupplierParty/cac:Party/cac:PartyName/cbc:Name');
    }
    $clienteNombre = factura_xml_valor($xml, '/*/cac:AccountingCustomerParty/cac:Party/cac:PartyLegalEntity/cbc:RegistrationName');
    $clienteDireccion = factura_xml_valor(
        $xml,
        '/*/cac:AccountingCustomerParty/cac:Party/cac:PartyLegalEntity/cac:RegistrationAddress/cac:AddressLine/cbc:Line'
    );

    if ($serieNumero === '' || $fecha === '' || $emisorId === '' || $clienteId === '') {
        return ['ok' => false, 'mensaje' => 'El XML no tiene los datos principales de la factura.'];
    }

    $formaPago = '';
    foreach ($xml->xpath('/*/cac:PaymentTerms') ?: [] as $termino) {
        factura_xml_preparar($termino);
        if (factura_xml_valor($termino, './cbc:ID') === 'FormaPago') {
            $formaPago = factura_xml_valor($termino, './cbc:PaymentMeansID');
            break;
        }
    }

    $cantidadCampo = 'InvoicedQuantity';
    $lineasXml = $xml->xpath('/*/cac:InvoiceLine') ?: [];
    if ($lineasXml === []) {
        $lineasXml = $xml->xpath('/*/cac:CreditNoteLine') ?: [];
        $cantidadCampo = 'CreditedQuantity';
    }
    if ($lineasXml === []) {
        $lineasXml = $xml->xpath('/*/cac:DebitNoteLine') ?: [];
        $cantidadCampo = 'DebitedQuantity';
    }

    $items = [];
    $n = 0;
    foreach ($lineasXml as $linea) {
        $n++;
        factura_xml_preparar($linea);
        $cantidadNodos = $linea->xpath('./cbc:' . $cantidadCampo) ?: [];
        $cantidadNodo = $cantidadNodos[0] ?? null;
        $descripcion = factura_xml_valor($linea, './cac:Item/cbc:Description');
        $codigo = factura_xml_valor($linea, './cac:Item/cac:SellersItemIdentification/cbc:ID');
        $valor = (float) factura_xml_valor($linea, './cbc:LineExtensionAmount');
        $igv = (float) factura_xml_valor($linea, './cac:TaxTotal/cbc:TaxAmount');
        $precio = factura_xml_valor($linea, './cac:PricingReference/cac:AlternativeConditionPrice/cbc:PriceAmount');
        $valorUnitario = factura_xml_valor($linea, './cac:Price/cbc:PriceAmount');

        $items[] = [
            'item' => (int) (factura_xml_valor($linea, './cbc:ID') ?: $n),
            'codigo' => $codigo !== '' ? $codigo : null,
            'descripcion' => $descripcion !== '' ? $descripcion : 'Ítem ' . $n,
            'unidad' => $cantidadNodo !== null ? (trim((string) ($cantidadNodo['unitCode'] ?? '')) ?: null) : null,
            'cantidad' => (float) factura_xml_texto($cantidadNodo),
            'valor_unitario' => (float) $valorUnitario,
            'precio_unitario' => $precio !== '' ? (float) $precio : (float) $valorUnitario,
            'igv' => $igv,
            'total' => round($valor + $igv, 2),
        ];
    }

    if ($items === []) {
        return ['ok' => false, 'mensaje' => 'El XML no tiene el detalle de lo vendido.'];
    }

    return [
        'ok' => true,
        'datos' => [
            'tipo_documento' => str_pad($tipo !== '' ? $tipo : '01', 2, '0', STR_PAD_LEFT),
            'serie_numero' => $serieNumero,
            'fecha_emision' => $fecha,
            'hora_emision' => factura_normalizar_hora(factura_xml_valor($xml, '/*/cbc:IssueTime')),
            'moneda' => factura_xml_valor($xml, '/*/cbc:DocumentCurrencyCode') ?: 'PEN',
            'forma_pago' => $formaPago !== '' ? $formaPago : null,
            'emisor_ruc' => $emisorId,
            'emisor_razon_social' => $emisorNombre,
            'cliente_documento' => $clienteId,
            'cliente_razon_social' => $clienteNombre,
            'cliente_direccion' => $clienteDireccion !== '' ? $clienteDireccion : null,
            'gravado' => (float) factura_xml_valor($xml, '/*/cac:LegalMonetaryTotal/cbc:LineExtensionAmount'),
            'igv' => (float) factura_xml_valor($xml, '/*/cac:TaxTotal/cbc:TaxAmount'),
            'total' => (float) factura_xml_valor($xml, '/*/cac:LegalMonetaryTotal/cbc:PayableAmount'),
            'nota' => factura_xml_valor($xml, '/*/cbc:Note') ?: null,
            'items' => $items,
        ],
    ];
}

function factura_guardar_desde_zip(array $archivo): array
{
    if (($archivo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['ok' => false, 'mensaje' => 'Selecciona un archivo ZIP.'];
    }

    if (($archivo['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'mensaje' => factura_error_subida((int) $archivo['error'])];
    }

    $nombreOriginal = (string) ($archivo['name'] ?? '');
    $temporal = (string) ($archivo['tmp_name'] ?? '');
    $tamano = (int) ($archivo['size'] ?? 0);

    if (!preg_match('/\.zip$/i', $nombreOriginal)) {
        return ['ok' => false, 'mensaje' => 'Solo se permiten archivos ZIP.'];
    }

    if ($tamano <= 0 || $tamano > 10 * 1024 * 1024) {
        return ['ok' => false, 'mensaje' => 'El ZIP debe pesar menos de 10 MB.'];
    }

    $xmlZip = factura_xml_desde_zip($temporal);
    if (!$xmlZip['ok']) {
        return $xmlZip;
    }

    $lectura = factura_leer_xml($xmlZip['contenido']);
    if (!$lectura['ok']) {
        return $lectura;
    }

    $datos = $lectura['datos'];
    $rucEmisor = factura_normalizar_ruc((string) $datos['emisor_ruc']);
    if ($rucEmisor !== factura_ruc_emisor()) {
        return [
            'ok' => false,
            'mensaje' => 'El RUC del emisor debe ser ' . factura_ruc_emisor() . '. Este archivo tiene ' . ($rucEmisor !== '' ? $rucEmisor : 'un RUC vacío') . '.',
        ];
    }

    $datos['emisor_ruc'] = $rucEmisor;
    $existente = factura_existente($datos['emisor_ruc'], $datos['tipo_documento'], $datos['serie_numero']);
    if ($existente !== null) {
        return [
            'ok' => false,
            'mensaje' => 'La factura ' . $datos['serie_numero'] . ' ya fue cargada.',
            'id' => (int) $existente['id'],
        ];
    }

    try {
        $carpeta = factura_carpeta();
    } catch (Throwable $e) {
        return ['ok' => false, 'mensaje' => $e->getMessage()];
    }

    $base = preg_replace('/[^A-Za-z0-9._-]/', '_', pathinfo($nombreOriginal, PATHINFO_FILENAME)) ?: 'factura';
    $unico = $base . '-' . date('YmdHis') . '-' . bin2hex(random_bytes(3));
    $zipDestino = $carpeta . '/' . $unico . '.zip';

    if (!move_uploaded_file($temporal, $zipDestino)) {
        return ['ok' => false, 'mensaje' => 'No se pudo guardar el ZIP en el servidor.'];
    }

    $pdo = db();
    $pdo->beginTransaction();
    $clienteCreado = false;

    try {
        $cliente = factura_asegurar_cliente((string) $datos['cliente_documento'], (string) $datos['cliente_razon_social']);
        $clienteCreado = !empty($cliente['creado']);
        $stmt = $pdo->prepare(
            'INSERT INTO facturas (
                cliente_id, archivo_zip, archivo_xml, tipo_documento, serie_numero,
                fecha_emision, hora_emision, moneda, forma_pago, emisor_ruc, emisor_razon_social,
                cliente_documento, cliente_razon_social, cliente_direccion, gravado, igv, total, nota
             ) VALUES (
                :cliente_id, :archivo_zip, :archivo_xml, :tipo_documento, :serie_numero,
                :fecha_emision, :hora_emision, :moneda, :forma_pago, :emisor_ruc, :emisor_razon_social,
                :cliente_documento, :cliente_razon_social, :cliente_direccion, :gravado, :igv, :total, :nota
             )'
        );
        $stmt->execute([
            'cliente_id' => $cliente['id'],
            'archivo_zip' => basename($zipDestino),
            'archivo_xml' => (string) $xmlZip['nombre'],
            'tipo_documento' => $datos['tipo_documento'],
            'serie_numero' => $datos['serie_numero'],
            'fecha_emision' => $datos['fecha_emision'],
            'hora_emision' => $datos['hora_emision'],
            'moneda' => $datos['moneda'],
            'forma_pago' => $datos['forma_pago'],
            'emisor_ruc' => $datos['emisor_ruc'],
            'emisor_razon_social' => $datos['emisor_razon_social'],
            'cliente_documento' => $datos['cliente_documento'],
            'cliente_razon_social' => $datos['cliente_razon_social'],
            'cliente_direccion' => $datos['cliente_direccion'],
            'gravado' => $datos['gravado'],
            'igv' => $datos['igv'],
            'total' => $datos['total'],
            'nota' => $datos['nota'],
        ]);

        $facturaId = (int) $pdo->lastInsertId();
        $itemStmt = $pdo->prepare(
            'INSERT INTO factura_items (
                factura_id, item, codigo, descripcion, unidad, cantidad,
                valor_unitario, precio_unitario, igv, total
             ) VALUES (
                :factura_id, :item, :codigo, :descripcion, :unidad, :cantidad,
                :valor_unitario, :precio_unitario, :igv, :total
             )'
        );

        foreach ($datos['items'] as $item) {
            $itemStmt->execute([
                'factura_id' => $facturaId,
                'item' => $item['item'],
                'codigo' => $item['codigo'],
                'descripcion' => $item['descripcion'],
                'unidad' => $item['unidad'],
                'cantidad' => $item['cantidad'],
                'valor_unitario' => $item['valor_unitario'],
                'precio_unitario' => $item['precio_unitario'],
                'igv' => $item['igv'],
                'total' => $item['total'],
            ]);
        }

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        @unlink($zipDestino);
        error_log('Error al guardar factura ZIP: ' . $e->getMessage());
        return ['ok' => false, 'mensaje' => 'No se pudo guardar la factura en la base de datos.'];
    }

    $mensaje = 'Se cargó la factura ' . $datos['serie_numero'] . '.';
    if ($clienteCreado) {
        $mensaje .= ' Se registró el cliente ' . factura_normalizar_ruc((string) $datos['cliente_documento']) . '.';
    }

    return [
        'ok' => true,
        'id' => $facturaId,
        'mensaje' => $mensaje,
        'cliente_creado' => $clienteCreado,
    ];
}

function factura_archivos_subidos(?array $campo): array
{
    if ($campo === null || !isset($campo['name'])) {
        return [];
    }

    if (!is_array($campo['name'])) {
        if (($campo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return [];
        }

        return [$campo];
    }

    $archivos = [];
    foreach ($campo['name'] as $i => $nombre) {
        $error = (int) ($campo['error'][$i] ?? UPLOAD_ERR_NO_FILE);
        if ($error === UPLOAD_ERR_NO_FILE && trim((string) $nombre) === '') {
            continue;
        }

        $archivos[] = [
            'name' => $nombre,
            'type' => $campo['type'][$i] ?? '',
            'tmp_name' => $campo['tmp_name'][$i] ?? '',
            'error' => $error,
            'size' => $campo['size'][$i] ?? 0,
        ];
    }

    return $archivos;
}

function factura_guardar_varios(?array $campo): array
{
    $archivos = factura_archivos_subidos($campo);

    if ($archivos === []) {
        return [
            'ok' => false,
            'cargadas' => [],
            'errores' => ['Selecciona al menos un archivo ZIP.'],
            'mensaje' => 'Selecciona al menos un archivo ZIP.',
        ];
    }

    if (count($archivos) > FACTURA_MAX_ARCHIVOS) {
        return [
            'ok' => false,
            'cargadas' => [],
            'errores' => ['Puedes subir hasta ' . FACTURA_MAX_ARCHIVOS . ' archivos ZIP a la vez.'],
            'mensaje' => 'Puedes subir hasta ' . FACTURA_MAX_ARCHIVOS . ' archivos ZIP a la vez.',
        ];
    }

    $cargadas = [];
    $errores = [];

    foreach ($archivos as $archivo) {
        $nombre = (string) ($archivo['name'] ?? 'archivo');
        $resultado = factura_guardar_desde_zip($archivo);
        if ($resultado['ok']) {
            $cargadas[] = [
                'id' => (int) $resultado['id'],
                'mensaje' => (string) $resultado['mensaje'],
            ];
            continue;
        }

        $errores[] = $nombre . ': ' . $resultado['mensaje'];
    }

    $totalCargadas = count($cargadas);
    $totalErrores = count($errores);

    if ($totalCargadas > 0 && $totalErrores === 0) {
        $mensaje = $totalCargadas === 1
            ? $cargadas[0]['mensaje']
            : 'Se cargaron ' . $totalCargadas . ' facturas.';
    } elseif ($totalCargadas > 0) {
        $mensaje = ($totalCargadas === 1 ? 'Se cargó 1 factura. ' : 'Se cargaron ' . $totalCargadas . ' facturas. ')
            . ($totalErrores === 1 ? 'No se cargó 1 archivo.' : 'No se cargaron ' . $totalErrores . ' archivos.');
    } else {
        $mensaje = $totalErrores === 1
            ? $errores[0]
            : 'No se cargó ningún archivo. ' . $totalErrores . ' errores.';
    }

    return [
        'ok' => $totalCargadas > 0,
        'cargadas' => $cargadas,
        'errores' => $errores,
        'mensaje' => $mensaje,
    ];
}

function factura_importe(float|string|null $valor): string
{
    return number_format((float) $valor, 2, '.', ',');
}

function factura_monto(float|string|null $valor, string $moneda = 'PEN'): string
{
    return $moneda . ' ' . factura_importe($valor);
}
