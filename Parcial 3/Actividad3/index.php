<?php
require 'vendor/autoload.php';
use Dompdf\Dompdf;

$datos = json_decode(file_get_contents('data.json'), true);
$alumnos = $datos['puntos'];
$total = count($alumnos);

$promedio = $total ? round(array_sum(array_column($alumnos, 'total')) / $total, 1) : 0;
$asistencia = $total ? round(array_sum(array_column($alumnos, 'asistencia')) / $total, 1) : 0;
$tt = array_sum(array_column($alumnos, 'tareas_totales'));
$tareas = $tt ? round(array_sum(array_column($alumnos, 'tareas_entregadas')) / $tt * 100, 1) : 0;
$aprobados = count(array_filter($alumnos, fn($a) => $a['total'] >= 70));
$reprobados = $total - $aprobados;

$grupos = [];
foreach ($alumnos as $a) {
    $grupos[$a['categoria']]['calificaciones'][] = $a['total'];
    $grupos[$a['categoria']]['asistencias'][] = $a['asistencia'];
}
ksort($grupos);

$generos = array_count_values(array_column($alumnos, 'genero'));
$mujeres = $total ? round(($generos['F'] ?? 0) / $total * 100, 1) : 0;
$hombres = $total ? round(($generos['M'] ?? 0) / $total * 100, 1) : 0;
$pctAprob = $total ? round($aprobados / $total * 100, 1) : 0;
$pctReprob = $total ? round($reprobados / $total * 100, 1) : 0;

function barra($etiqueta, $valor, $color) {
    return "<tr><td width='90'>$etiqueta</td><td><div style='background:$color;width:{$valor}%;height:16px;'></div></td><td width='50'>$valor</td></tr>";
}

ob_start();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Dashboard</title>
    <style>
        body { font-family: sans-serif; }
        table { width: 100%; border-collapse: collapse; }
        .metricas td { border: 1px solid #999; padding: 8px; text-align: center; }
    </style>
</head>
<body>
    <h1><?= $datos['titulo'] ?></h1>
    <p>Unidad: <?= $datos['unidad'] ?></p>

    <?php if (!isset($_GET['pdf'])): ?>
        <p><a href="?pdf=1">Exportar a PDF</a></p>
    <?php endif; ?>

    <h2>Metricas</h2>
    <table class="metricas">
        <tr>
            <td>Alumnos<br><b><?= $total ?></b></td>
            <td>Promedio general<br><b><?= $promedio ?></b></td>
            <td>Asistencia promedio<br><b><?= $asistencia ?>%</b></td>
            <td>Tareas entregadas<br><b><?= $tareas ?>%</b></td>
            <td>Aprobados (70+)<br><b><?= $aprobados ?></b></td>
            <td>Reprobados<br><b><?= $reprobados ?></b></td>
        </tr>
    </table>

    <h2>Promedio de calificacion por grupo</h2>
    <table>
        <?php foreach ($grupos as $nombre => $g): ?>
            <?= barra($nombre, round(array_sum($g['calificaciones']) / count($g['calificaciones']), 1), 'steelblue') ?>
        <?php endforeach; ?>
    </table>

    <h2>Asistencia promedio por grupo (%)</h2>
    <table>
        <?php foreach ($grupos as $nombre => $g): ?>
            <?= barra($nombre, round(array_sum($g['asistencias']) / count($g['asistencias']), 1), 'seagreen') ?>
        <?php endforeach; ?>
    </table>

    <h2>Aprobados vs reprobados (%)</h2>
    <table>
        <?= barra('Aprobados', $pctAprob, 'green') ?>
        <?= barra('Reprobados', $pctReprob, 'firebrick') ?>
    </table>

    <h2>Alumnos por genero (%)</h2>
    <table>
        <?= barra('Mujeres', $mujeres, 'orchid') ?>
        <?= barra('Hombres', $hombres, 'royalblue') ?>
    </table>
</body>
</html>
<?php
$html = ob_get_clean();

if (isset($_GET['pdf'])) {
    $dompdf = new Dompdf();
    $dompdf->loadHtml($html);
    $dompdf->setPaper('letter');
    $dompdf->render();
    $dompdf->stream('dashboard.pdf');
} else {
    echo $html;
}