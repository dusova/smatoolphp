<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Yıldız Tablosu</title>
    <style>
        table {
            border-collapse: collapse;
            margin: 20px;
        }
        td {
            width: 30px;
            height: 30px;
            text-align: center;
            font-weight: bold;
            border: 1px solid #333;
        }
        .star {
            background-color: gold;
        }
        .dash {
            background-color: lightgray;
        }
    </style>
</head>
<body>

<table>
<?php
$satir = 6; // toplam satır sayısı

for ($i = 1; $i <= $satir; $i++) {
    echo "<tr>";
    // yıldız hücreleri
    for ($y = 1; $y <= $i; $y++) {
        echo "<td class='star'>*</td>";
    }
    // tire hücreleri
    for ($t = $i + 1; $t <= $satir; $t++) {
        echo "<td class='dash'>-</td>";
    }
    echo "</tr>";
}
?>
</table>

</body>
</html>
