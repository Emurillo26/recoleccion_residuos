<?php
require_once '../config/db.php';
require_once '../config/session.php';
require_once '../vendor/autoload.php';
verificar_sesion();
verificar_rol(['admin', 'gestor', 'tecnico']);

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

$tipo = $_GET['tipo'] ?? 'recoleccion';
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

function estilo_header($sheet, $rango, $color = '1B3A6B', $size = 13)
{
    $sheet->getStyle($rango)->applyFromArray([
        'font' => ['bold' => true, 'size' => $size, 'color' => ['rgb' => 'FFFFFF']],
        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $color]],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER]
    ]);
}

function estilo_cols($sheet, $rango)
{
    $sheet->getStyle($rango)->applyFromArray([
        'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '29ABE2']],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'FFFFFF']]]
    ]);
}

function estilo_fila($sheet, $fila, $cols, $bg)
{
    $sheet->getStyle('A' . $fila . ':' . $cols . $fila)->applyFromArray([
        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $bg]],
        'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'DEE3EA']]]
    ]);
}

function estilo_total($sheet, $fila, $cols)
{
    $sheet->getStyle('A' . $fila . ':' . $cols . $fila)->applyFromArray([
        'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1B3A6B']],
    ]);
}

if ($tipo === 'recoleccion') {
    $sheet->setTitle('Recolección');

    $sheet->mergeCells('A1:J1');
    $sheet->setCellValue('A1', 'Municipalidad de Montes de Oca — Sistema de Recolección de Residuos');
    $sheet->mergeCells('A2:J2');
    $sheet->setCellValue('A2', 'Historial de Recolecciones — Generado el ' . date('d/m/Y H:i'));
    estilo_header($sheet, 'A1:J1');
    estilo_header($sheet, 'A2:J2', '1B3A6B', 10);

    $headers = ['A' => '#', 'B' => 'Fecha', 'C' => 'Hora', 'D' => 'Ruta', 'E' => 'Tipo de Residuo', 'F' => 'Peso (t)', 'G' => 'Chofer', 'H' => 'Empresa', 'I' => 'Placa', 'J' => 'Boleta'];
    foreach ($headers as $col => $titulo) {
        $sheet->setCellValue($col . '3', $titulo);
    }
    estilo_cols($sheet, 'A3:J3');

    $registros = $pdo->query("SELECT r.id,r.fecha,r.hora,r.peso_toneladas,r.boleta,r.placa,t.nombre AS tipo,ru.nombre AS ruta,c.nombre_completo AS chofer,c.empresa FROM registros_recoleccion r JOIN tipos_residuo t ON r.id_tipo_residuo=t.id JOIN rutas ru ON r.id_ruta=ru.id LEFT JOIN choferes c ON r.id_chofer=c.id ORDER BY r.fecha DESC,r.hora DESC")->fetchAll();

    $fila = 4;
    foreach ($registros as $i => $r) {
        $bg = $i % 2 === 0 ? 'F4F6F9' : 'FFFFFF';
        $sheet->setCellValue('A' . $fila, $r['id']);
        $sheet->setCellValue('B' . $fila, date('d/m/Y', strtotime($r['fecha'])));
        $sheet->setCellValue('C' . $fila, $r['hora'] ? substr($r['hora'], 0, 5) : '—');
        $sheet->setCellValue('D' . $fila, $r['ruta']);
        $sheet->setCellValue('E' . $fila, $r['tipo']);
        $sheet->setCellValue('F' . $fila, number_format($r['peso_toneladas'], 3));
        $sheet->setCellValue('G' . $fila, $r['chofer'] ?? '—');
        $sheet->setCellValue('H' . $fila, $r['empresa'] ?? '—');
        $sheet->setCellValue('I' . $fila, $r['placa'] ?? '—');
        $sheet->setCellValue('J' . $fila, $r['boleta'] ?? '—');
        estilo_fila($sheet, $fila, 'J', $bg);
        $fila++;
    }

    $total_ton = array_sum(array_column($registros, 'peso_toneladas'));
    $sheet->mergeCells('A' . $fila . ':E' . $fila);
    $sheet->setCellValue('A' . $fila, 'TOTAL');
    $sheet->setCellValue('F' . $fila, number_format($total_ton, 3));
    estilo_total($sheet, $fila, 'J');

    $anchos = ['A' => 5, 'B' => 12, 'C' => 8, 'D' => 25, 'E' => 20, 'F' => 10, 'G' => 25, 'H' => 12, 'I' => 12, 'J' => 12];
    foreach ($anchos as $col => $ancho) {
        $sheet->getColumnDimension($col)->setWidth($ancho);
    }
    $sheet->getRowDimension(1)->setRowHeight(22);
    $sheet->getRowDimension(2)->setRowHeight(18);

    $filename = 'recoleccion_' . date('Y-m-d') . '.xlsx';
} else {
    $sheet->setTitle('Acopio');

    $sheet->mergeCells('A1:F1');
    $sheet->setCellValue('A1', 'Municipalidad de Montes de Oca — Centro de Acopio CAPRI');
    $sheet->mergeCells('A2:F2');
    $sheet->setCellValue('A2', 'Historial de Acopio — Generado el ' . date('d/m/Y H:i'));
    estilo_header($sheet, 'A1:F1');
    estilo_header($sheet, 'A2:F2', '1B3A6B', 10);

    $headers = ['A' => '#', 'B' => 'Fecha', 'C' => 'Material', 'D' => 'Precio/kg (₡)', 'E' => 'Kilos', 'F' => 'Monto (₡)'];
    foreach ($headers as $col => $titulo) {
        $sheet->setCellValue($col . '3', $titulo);
    }
    estilo_cols($sheet, 'A3:F3');

    $registros = $pdo->query("SELECT r.id,r.fecha,r.kilos,r.monto,m.nombre AS material,m.precio_por_kg FROM registros_acopio r JOIN materiales_acopio m ON r.id_material=m.id ORDER BY r.fecha DESC,r.id DESC")->fetchAll();

    $fila = 4;
    foreach ($registros as $i => $r) {
        $bg = $i % 2 === 0 ? 'F4F6F9' : 'FFFFFF';
        $sheet->setCellValue('A' . $fila, $r['id']);
        $sheet->setCellValue('B' . $fila, date('d/m/Y', strtotime($r['fecha'])));
        $sheet->setCellValue('C' . $fila, $r['material']);
        $sheet->setCellValue('D' . $fila, number_format($r['precio_por_kg'], 0));
        $sheet->setCellValue('E' . $fila, number_format($r['kilos'], 3));
        $sheet->setCellValue('F' . $fila, number_format($r['monto'], 0));
        estilo_fila($sheet, $fila, 'F', $bg);
        $fila++;
    }

    $total_kilos = array_sum(array_column($registros, 'kilos'));
    $total_monto = array_sum(array_column($registros, 'monto'));
    $sheet->mergeCells('A' . $fila . ':D' . $fila);
    $sheet->setCellValue('A' . $fila, 'TOTAL');
    $sheet->setCellValue('E' . $fila, number_format($total_kilos, 3));
    $sheet->setCellValue('F' . $fila, number_format($total_monto, 0));
    estilo_total($sheet, $fila, 'F');

    $anchos = ['A' => 5, 'B' => 12, 'C' => 25, 'D' => 15, 'E' => 12, 'F' => 15];
    foreach ($anchos as $col => $ancho) {
        $sheet->getColumnDimension($col)->setWidth($ancho);
    }
    $sheet->getRowDimension(1)->setRowHeight(22);
    $sheet->getRowDimension(2)->setRowHeight(18);

    $filename = 'acopio_' . date('Y-m-d') . '.xlsx';
}

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="' . $filename . '"');
header('Cache-Control: max-age=0');
$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
