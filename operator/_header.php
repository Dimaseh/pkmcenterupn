<?php
// _header.php — partial: <head> tag untuk semua halaman operator
// Requires: $pageTitle (string), $extraStyle (string, optional)
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?php echo htmlspecialchars($pageTitle ?? 'Admin — PKM Center UPNYK'); ?></title>
  <link rel="icon" href="../assets/images/favicon.ico" type="image/x-icon">
  <link href="../assets/css/dashboard.css?v=1.1" rel="stylesheet">
  <?php if (!empty($extraStyle)): ?>
  <style><?php echo $extraStyle; ?></style>
  <?php endif; ?>
</head>
