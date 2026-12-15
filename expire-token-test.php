<?php
$db = new PDO("sqlite:database/clinique.sqlite");

$stmt = $db->prepare("
    UPDATE password_reset_tokens
    SET expires_at = datetime('now', '-1 hour')
    WHERE token_hash = :hash
");

$stmt->execute([
    "hash" => "afd2864fadae828aa1fecd5775c316ff3454f98204f2f9fe594dfac7d1fc32f6"
]);

echo "Lignes modifi?es : " . $stmt->rowCount() . PHP_EOL;
