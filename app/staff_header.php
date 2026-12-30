<?php
if (!isset($ceAdminLinks, $ceAdminCurrent)) { http_response_code(404); exit; }
$ceStaffRole = isset($ceVendor) ? 'Vendor' : 'Administration';
$ceAdminTitle = array_merge(...array_values($ceAdminLinks))[$ceAdminCurrent][0] ?? $ceStaffRole;
ce_staff_head($ceAdminTitle.' · '.$ceStaffRole);
?>
<body class="admin-page">
<a class="admin-skip" href="#workspace">Skip navigation</a>
<div class="admin-layout">
    <aside class="admin-sidebar" id="admin-menu" aria-label="<?=$ceStaffRole?>">
        <div class="admin-brand-row">
            <a class="admin-brand" href="index.php"><img src="../images/monogram.svg" alt=""><span>Classic <em>Events</em></span></a>
            <button class="admin-menu-toggle" hidden type="button" aria-label="Toggle navigation" aria-expanded="false" aria-controls="admin-links"><i class="fa fa-bars" aria-hidden="true"></i></button>
        </div>
        <nav id="admin-links" aria-label="<?=$ceStaffRole?>">
            <?php foreach ($ceAdminLinks as $group => $links): ?>
            <p class="admin-nav-label"><?=ce_e($group)?></p>
            <?php foreach ($links as $path => [$label, $icon]): ?>
            <a href="<?=$path?>" title="<?=ce_e($label)?>" <?=$path === $ceAdminCurrent ? 'aria-current="page"' : ''?>><i class="fa fa-<?=$icon?>" aria-hidden="true"></i><span><?=ce_e($label)?></span></a>
            <?php endforeach; endforeach ?>
            <form method="post" action="logout.php"><?php staff_csrf() ?><button class="admin-logout" title="Log out"><i class="fa fa-sign-out" aria-hidden="true"></i><span>Log out</span></button></form>
        </nav>
    </aside>
    <div class="admin-pane">
        <header class="admin-bar">
            <div><button hidden type="button" class="admin-collapse" aria-label="Collapse sidebar" aria-expanded="true" aria-controls="admin-menu"><i class="fa fa-bars" aria-hidden="true"></i></button><?=$ceStaffRole?> <i class="fa fa-angle-right" aria-hidden="true"></i> <strong><?=ce_e($ceAdminTitle)?></strong></div>
            <div class="staff-actions"><a href="notifications.php" aria-label="Notifications"><i class="fa fa-bell-o" aria-hidden="true"></i></a><a href="../index.php">View website <i class="fa fa-external-link" aria-hidden="true"></i></a></div>
        </header>
        <main class="admin-main" id="workspace" tabindex="-1">
            <?php if (!empty($_SESSION['staff_notice'])): ?>
            <div class="alert alert-success staff-toast" role="status"><?=ce_e($_SESSION['staff_notice'])?></div>
            <?php unset($_SESSION['staff_notice']); endif ?>
            <?php if (!empty($staffError)): ?><div class="alert alert-danger" role="alert"><?=ce_e($staffError)?></div><?php endif ?>
