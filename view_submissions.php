<?php
// view_submissions.php
$lines = @file('submissions.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
?>
<!doctype html>
<html>
<head><meta charset="utf-8"><title>Submissions</title>
<style>body{font-family:Arial;max-width:1000px;margin:20px auto} table{width:100%;border-collapse:collapse} th,td{border:1px solid #ddd;padding:8px} th{background:#f3f3f3}</style>
</head>
<body>
  <h2>Saved Submissions</h2>
  <a href="index.php">Back to builder</a><br><br>
  <?php if(empty($lines)) { echo "<p>No submissions yet.</p>"; exit; } ?>

  <?php
    // parse JSON lines and show as table. Collect headers.
    $rows = array_map(fn($l)=>json_decode($l,true), $lines);
    $headers = [];
    foreach($rows as $r) $headers = array_unique(array_merge($headers, array_keys($r)));
  ?>
  <table>
    <tr><?php foreach($headers as $h) echo "<th>".htmlspecialchars($h)."</th>"; ?></tr>
    <?php foreach($rows as $r){ echo "<tr>"; foreach($headers as $h) echo "<td>". (isset($r[$h]) ? (is_array($r[$h]) ? htmlspecialchars(implode(', ',$r[$h])) : htmlspecialchars($r[$h])) : '') ."</td>"; echo "</tr>"; } ?>
  </table>
</body>
</html>
