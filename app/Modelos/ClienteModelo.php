<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

function cliente_vacio(): array
{
    return [
        'id' => null,
        'ruc' => '',
        'razon_social' => '',
        'telefono' => '',
        'correo' => '',
    ];
}

function cliente_por_id(int $id): ?array
{
    $stmt = db()->prepare(
        'SELECT id, ruc, razon_social, telefono, correo, created_at, updated_at
         FROM clientes
         WHERE id = :id
         LIMIT 1'
    );
    $stmt->execute(['id' => $id]);
    $fila = $stmt->fetch();

    return $fila ?: null;
}

function cliente_por_ruc(string $ruc): ?array
{
    $stmt = db()->prepare(
        'SELECT id, ruc, razon_social, telefono, correo, created_at, updated_at
         FROM clientes
         WHERE ruc = :ruc
         LIMIT 1'
    );
    $stmt->execute(['ruc' => $ruc]);
    $fila = $stmt->fetch();

    return $fila ?: null;
}

function cliente_ruc_existe(string $ruc, ?int $exceptoId = null): bool
{
    $sql = 'SELECT id FROM clientes WHERE ruc = :ruc';
    $params = ['ruc' => $ruc];

    if ($exceptoId !== null) {
        $sql .= ' AND id <> :id';
        $params['id'] = $exceptoId;
    }

    $stmt = db()->prepare($sql . ' LIMIT 1');
    $stmt->execute($params);

    return (bool) $stmt->fetch();
}

function cliente_desde_post(): array
{
    return [
        'ruc' => preg_replace('/\s+/', '', trim((string) ($_POST['ruc'] ?? ''))) ?? '',
        'razon_social' => trim((string) ($_POST['razon_social'] ?? '')),
        'telefono' => trim((string) ($_POST['telefono'] ?? '')),
        'correo' => trim((string) ($_POST['correo'] ?? '')),
    ];
}

function cliente_validar(array $datos, ?int $exceptoId = null, bool $contactoObligatorio = false): array
{
    $errores = [];

    if (!preg_match('/^\d{11}$/', $datos['ruc'])) {
        $errores['ruc'] = 'El RUC debe tener 11 dígitos.';
    } elseif (cliente_ruc_existe($datos['ruc'], $exceptoId)) {
        $errores['ruc'] = 'Ya existe un cliente con ese RUC.';
    }

    if ($datos['razon_social'] === '') {
        $errores['razon_social'] = 'La razón social es obligatoria.';
    } elseif (mb_strlen($datos['razon_social']) > 255) {
        $errores['razon_social'] = 'La razón social no puede superar 255 caracteres.';
    }

    if ($datos['telefono'] === '') {
        if ($contactoObligatorio) {
            $errores['telefono'] = 'El teléfono es obligatorio.';
        }
    } elseif (!preg_match('/^[0-9+\-()\s]{6,20}$/', $datos['telefono'])) {
        $errores['telefono'] = 'Ingresa un teléfono válido.';
    }

    if ($datos['correo'] === '') {
        if ($contactoObligatorio) {
            $errores['correo'] = 'El correo es obligatorio.';
        }
    } elseif (mb_strlen($datos['correo']) > 255 || filter_var($datos['correo'], FILTER_VALIDATE_EMAIL) === false) {
        $errores['correo'] = 'Ingresa un correo válido.';
    }

    return $errores;
}

function cliente_validar_contacto(array $datos): array
{
    $errores = [];

    if (!preg_match('/^\d{11}$/', $datos['ruc'])) {
        $errores['ruc'] = 'El RUC debe tener 11 dígitos.';
    } elseif (cliente_por_ruc($datos['ruc']) === null) {
        $errores['ruc'] = 'No hay un cliente registrado con ese RUC.';
    }

    if ($datos['telefono'] === '') {
        $errores['telefono'] = 'El teléfono es obligatorio.';
    } elseif (!preg_match('/^[0-9+\-()\s]{6,20}$/', $datos['telefono'])) {
        $errores['telefono'] = 'Ingresa un teléfono válido.';
    }

    if ($datos['correo'] === '') {
        $errores['correo'] = 'El correo es obligatorio.';
    } elseif (mb_strlen($datos['correo']) > 255 || filter_var($datos['correo'], FILTER_VALIDATE_EMAIL) === false) {
        $errores['correo'] = 'Ingresa un correo válido.';
    }

    return $errores;
}

function cliente_actualizar_contacto(string $ruc, string $telefono, string $correo): void
{
    $stmt = db()->prepare(
        'UPDATE clientes
         SET telefono = :telefono,
             correo = :correo
         WHERE ruc = :ruc'
    );
    $stmt->execute([
        'ruc' => $ruc,
        'telefono' => $telefono,
        'correo' => $correo,
    ]);
}

function cliente_guardar(array $datos, ?int $id = null): void
{
    if ($id === null) {
        $stmt = db()->prepare(
            'INSERT INTO clientes (ruc, razon_social, telefono, correo)
             VALUES (:ruc, :razon_social, :telefono, :correo)'
        );
    } else {
        $stmt = db()->prepare(
            'UPDATE clientes
             SET ruc = :ruc,
                 razon_social = :razon_social,
                 telefono = :telefono,
                 correo = :correo
             WHERE id = :id'
        );
        $datos['id'] = $id;
    }

    $stmt->execute([
        'ruc' => $datos['ruc'],
        'razon_social' => $datos['razon_social'],
        'telefono' => $datos['telefono'] !== '' ? $datos['telefono'] : null,
        'correo' => $datos['correo'] !== '' ? $datos['correo'] : null,
    ] + ($id === null ? [] : ['id' => $id]));
}

function cliente_eliminar(int $id): void
{
    $stmt = db()->prepare('DELETE FROM clientes WHERE id = :id');
    $stmt->execute(['id' => $id]);
}

function cliente_listar(string $busqueda = ''): array
{
    $sql = 'SELECT id, ruc, razon_social, telefono, correo
            FROM clientes';
    $params = [];

    if ($busqueda !== '') {
        $sql .= ' WHERE ruc LIKE :q_ruc
                   OR razon_social LIKE :q_razon
                   OR telefono LIKE :q_telefono
                   OR correo LIKE :q_correo';
        $like = '%' . $busqueda . '%';
        $params = [
            'q_ruc' => $like,
            'q_razon' => $like,
            'q_telefono' => $like,
            'q_correo' => $like,
        ];
    }

    $sql .= ' ORDER BY razon_social ASC, id ASC';
    $stmt = db()->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll();
}
