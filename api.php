<?php
header('Content-Type: application/json; charset=UTF-8');
$path = __DIR__ . '/data.json';
if (!file_exists($path)) {
    file_put_contents($path, json_encode([
        'barangMasuk' => [],
        'barangKeluar' => [],
        'supplier' => [],
        'nextId' => ['masuk' => 1, 'keluar' => 1, 'supplier' => 1]
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

$data = json_decode(file_get_contents($path), true);
if ($data === null) {
    http_response_code(500);
    echo json_encode(['error' => 'Data JSON tidak valid.']);
    exit;
}

$action = $_GET['action'] ?? '';

if ($action === 'data') {
    echo json_encode($data);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(400);
    echo json_encode(['error' => 'Metode tidak didukung.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true) ?? [];

function saveData($path, $data) {
    file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

switch ($action) {
    case 'barangMasuk':
        if (empty($input['nama']) || empty($input['kode']) || empty($input['supplier'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Nama, kode, dan supplier wajib diisi.']);
            exit;
        }
        $id = $data['nextId']['masuk']++;
        $item = [
            'id' => $id,
            'nama' => $input['nama'],
            'kode' => $input['kode'],
            'supplier' => $input['supplier'],
            'satuan' => $input['satuan'] ?? 'Unit',
            'tanggal' => $input['tanggal'] ?? date('Y-m-d'),
            'jumlah' => intval($input['jumlah'] ?? 1)
        ];
        $data['barangMasuk'][] = $item;
        saveData($path, $data);
        echo json_encode($data);
        exit;

    case 'barangKeluar':
        if (empty($input['nama']) || empty($input['kode'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Nama dan kode wajib diisi.']);
            exit;
        }
        $id = $data['nextId']['keluar']++;
        $item = [
            'id' => $id,
            'nama' => $input['nama'],
            'kode' => $input['kode'],
            'satuan' => $input['satuan'] ?? 'Unit',
            'tanggal' => $input['tanggal'] ?? date('Y-m-d'),
            'jumlah' => intval($input['jumlah'] ?? 1)
        ];
        $data['barangKeluar'][] = $item;
        saveData($path, $data);
        echo json_encode($data);
        exit;

    case 'supplier':
        if (empty($input['nama']) || empty($input['alamat']) || empty($input['telepon'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Nama, alamat, dan telepon wajib diisi.']);
            exit;
        }
        $id = $data['nextId']['supplier']++;
        $item = [
            'id' => $id,
            'nama' => $input['nama'],
            'alamat' => $input['alamat'],
            'telepon' => $input['telepon']
        ];
        $data['supplier'][] = $item;
        saveData($path, $data);
        echo json_encode($data);
        exit;

    case 'delete':
        $entity = $_GET['entity'] ?? '';
        $id = intval($_GET['id'] ?? 0);
        if (!$entity || $id <= 0 || !in_array($entity, ['barangMasuk','barangKeluar','supplier'], true)) {
            http_response_code(400);
            echo json_encode(['error' => 'Parameter entity atau id tidak valid.']);
            exit;
        }
        $data[$entity] = array_values(array_filter($data[$entity], function($item) use ($id) {
            return isset($item['id']) && $item['id'] !== $id;
        }));
        saveData($path, $data);
        echo json_encode($data);
        exit;

    default:
        http_response_code(400);
        echo json_encode(['error' => 'Aksi tidak dikenal.']);
        exit;
}
