<?php
require "db.php";
require "auth.php";
require_auth();

$uid = current_user_id();
$q = trim($_GET['q'] ?? "");

// totals
$stmt = $conn->prepare("SELECT COALESCE(SUM(amount),0) s FROM transactions WHERE user_id=? AND type='income'");
$stmt->bind_param("i", $uid);
$stmt->execute();
$income = (float)$stmt->get_result()->fetch_assoc()['s'];

$stmt = $conn->prepare("SELECT COALESCE(SUM(amount),0) s FROM transactions WHERE user_id=? AND type='expense'");
$stmt->bind_param("i", $uid);
$stmt->execute();
$expense = (float)$stmt->get_result()->fetch_assoc()['s'];

$balance = $income - $expense;

// list + search by note
if ($q !== "") {
  $like = "%".$q."%";
  $stmt = $conn->prepare("SELECT * FROM transactions WHERE user_id=? AND note LIKE ? ORDER BY created_at DESC, id DESC LIMIT 200");
  $stmt->bind_param("is", $uid, $like);
} else {
  $stmt = $conn->prepare("SELECT * FROM transactions WHERE user_id=? ORDER BY created_at DESC, id DESC LIMIT 200");
  $stmt->bind_param("i", $uid);
}
$stmt->execute();
$listRes = $stmt->get_result();

// expenses by category (top 8)
$stmt = $conn->prepare("
  SELECT COALESCE(NULLIF(TRIM(category), ''), 'Без категории') AS cat, SUM(amount) AS total
  FROM transactions
  WHERE user_id=? AND type='expense'
  GROUP BY cat
  ORDER BY total DESC
  LIMIT 8
");
$stmt->bind_param("i", $uid);
$stmt->execute();
$cats = [];
$vals = [];
$sum = 0.0;
$res = $stmt->get_result();
while($r = $res->fetch_assoc()){
  $cats[] = $r['cat'];
  $vals[] = (float)$r['total'];
  $sum += (float)$r['total'];
}
$perc = [];
for($i=0;$i<count($vals);$i++){
  $perc[] = $sum>0 ? round(($vals[$i]/$sum)*100, 1) : 0;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Финансовый учёт</title>
  <link rel="stylesheet" href="style.css" />
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
<div class="container">
  <div style="display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap;">
    <h1 style="margin:0;">Финансовый учёт</h1>
    <div class="small">
      <?= htmlspecialchars($_SESSION['email'] ?? '') ?> |
      <a href="logout.php">Выйти</a>
    </div>
  </div>

  <div class="row" style="margin-top:14px;">
    <div class="card stat"><div class="small">Доход</div><h2><?= number_format($income,2,'.',' ') ?></h2></div>
    <div class="card stat"><div class="small">Расход</div><h2><?= number_format($expense,2,'.',' ') ?></h2></div>
    <div class="card stat"><div class="small">Остаток</div><h2><?= number_format($balance,2,'.',' ') ?></h2></div>
  </div>

  <div class="row" style="margin-top:16px;">
    <div class="card" style="flex:1; min-width:320px;">
      <div class="actions" style="justify-content:space-between;">
        <a href="add.php">+ Добавить</a>
        <form method="get" style="display:flex; gap:10px; align-items:center;">
          <input type="text" name="q" placeholder="Поиск по комментариям..." value="<?= htmlspecialchars($q) ?>" />
          <button type="submit">Найти</button>
        </form>
      </div>

      <table>
        <thead>
          <tr>
            <th>Дата</th><th>Тип</th><th>Сумма</th><th>Категория</th><th>Комментарий</th><th></th>
          </tr>
        </thead>
        <tbody>
        <?php while($t = $listRes->fetch_assoc()): ?>
          <tr>
            <td><?= htmlspecialchars($t['created_at']) ?></td>
            <td>
              <?php if($t['type']==='income'): ?>
                <span class="badge income">доход</span>
              <?php else: ?>
                <span class="badge expense">расход</span>
              <?php endif; ?>
            </td>
            <td><?= number_format((float)$t['amount'],2,'.',' ') ?></td>
            <td><?= htmlspecialchars($t['category'] ?? '') ?></td>
            <td><?= htmlspecialchars($t['note'] ?? '') ?></td>
            <td><a href="delete.php?id=<?= (int)$t['id'] ?>" onclick="return confirm('Удалить?')">Удалить</a></td>
          </tr>
        <?php endwhile; ?>
        </tbody>
      </table>
    </div>

    <div class="card" style="width:360px; min-width:320px;">
      <h3 style="margin-top:0;">Расходы по категориям (%)</h3>
      <canvas id="pie"></canvas>
      <div class="small" style="margin-top:10px;">Топ-8 категорий расходов.</div>
    </div>
  </div>
</div>

<script>
const labels = <?= json_encode($cats, JSON_UNESCAPED_UNICODE) ?>;
const perc   = <?= json_encode($perc, JSON_UNESCAPED_UNICODE) ?>;

new Chart(document.getElementById('pie'), {
  type: 'pie',
  data: {
    labels: labels.map((l,i)=>`${l} — ${perc[i]}%`),
    datasets: [{ data: perc }]
  },
  options: {
    plugins: { legend: { position:'bottom' } }
  }
});
</script>
</body>
</html>