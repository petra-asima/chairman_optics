<?php
// A prescription as a small table: SPH, CYL, Axis and Add for each eye, then PD.
// Set $rxTable (a row with re_sphere ... le_add and pd) before including this file.
require_once __DIR__ . '/../../controllers/ExamController.php';
?>
<table class="exam-grid exam-grid-read rx-table">
    <thead><tr><th scope="col"></th><th scope="col">SPH</th><th scope="col">CYL</th><th scope="col">Axis</th><th scope="col">Add</th></tr></thead>
    <tbody>
        <?php foreach (['re' => 'RE', 'le' => 'LE'] as $eye => $label): ?>
            <tr>
                <th scope="row"><?= $label ?></th>
                <td><?= e(ExamController::formatPower($rxTable[$eye . '_sphere'], true)) ?></td>
                <td><?= e(ExamController::formatPower($rxTable[$eye . '_cylinder'])) ?></td>
                <td><?= $rxTable[$eye . '_axis'] !== null ? (int) $rxTable[$eye . '_axis'] . '&deg;' : '-' ?></td>
                <td><?= e(ExamController::formatPower($rxTable[$eye . '_add'])) ?></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<p class="rx-table-pd"><strong>PD:</strong> <?= $rxTable['pd'] !== null ? e($rxTable['pd']) . ' mm' : '-' ?></p>
