<?php
require __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/app/discovery.php';

$serviceCategoryCode = (string)($serviceCategoryCode ?? '');
$category = ce_service_categories()[$serviceCategoryCode] ?? null;
if (!$category) {
    http_response_code(404);
    ce_discovery_error('Service category unavailable', 'Choose another category from the catalogue.');
}

$countStmt = mysqli_prepare($con, 'SELECT COUNT(*) AS total FROM catalogue_items ci JOIN catalogue_categories cc ON cc.id=ci.category_id WHERE cc.code=? AND ci.active=1 AND cc.active=1');
if (!$countStmt) {
    error_log('Service listing count prepare failed: ' . mysqli_error($con));
    http_response_code(503);
    ce_discovery_error('Services unavailable', 'Please try again in a few minutes.');
}
mysqli_stmt_bind_param($countStmt, 's', $serviceCategoryCode);
if (!mysqli_stmt_execute($countStmt)) {
    error_log('Service listing count query failed: ' . mysqli_stmt_error($countStmt));
    http_response_code(503);
    ce_discovery_error('Services unavailable', 'Please try again in a few minutes.');
}
$total = (int)mysqli_fetch_assoc(mysqli_stmt_get_result($countStmt))['total'];
$perPage = 12;
$pageCount = max(1, (int)ceil($total / $perPage));
$page = min($pageCount, max(1, (int)($_GET['page'] ?? 1)));
$offset = ($page - 1) * $perPage;
$listStmt = mysqli_prepare($con, 'SELECT ci.*,cc.name AS category_name,cc.code AS category_code FROM catalogue_items ci JOIN catalogue_categories cc ON cc.id=ci.category_id WHERE cc.code=? AND ci.active=1 AND cc.active=1 ORDER BY ci.unique_code LIMIT ? OFFSET ?');
if (!$listStmt) {
    error_log('Service listing prepare failed: ' . mysqli_error($con));
    http_response_code(503);
    ce_discovery_error('Services unavailable', 'Please try again in a few minutes.');
}
mysqli_stmt_bind_param($listStmt, 'sii', $serviceCategoryCode, $perPage, $offset);
if (!mysqli_stmt_execute($listStmt)) {
    error_log('Service listing query failed: ' . mysqli_stmt_error($listStmt));
    http_response_code(503);
    ce_discovery_error('Services unavailable', 'Please try again in a few minutes.');
}
$items = mysqli_stmt_get_result($listStmt);
$title = $category['title'];
$cover = ['CATERING' => 3, 'PHOTOGRAPHY' => 1, 'ADDITIONAL' => 4][$serviceCategoryCode] ?? 1;
include __DIR__ . '/header.php';
?>
<main class="discover">
    <?php ce_discovery_intro($title, $category['intro'], $cover, $serviceCategoryCode === 'CATERING' ? 'cuisine.webp' : null) ?>
    <section class="ce-container discover-collection">
        <a class="discover-back" href="index.php#services">← All services</a>
        <nav class="discover-tabs" aria-label="Service categories">
            <?php foreach (ce_service_categories() as $code => $entry): ?>
                <a href="<?=ce_e($entry['url'])?>" <?=$code === $serviceCategoryCode ? 'aria-current="page"' : ''?>><?=ce_e($entry['title'])?></a>
            <?php endforeach ?>
        </nav>
        <div class="discover-results">
            <h2><?=$total?> <?=$total === 1 ? 'service' : 'services'?></h2>
            <span>Page <?=$page?> of <?=$pageCount?></span>
        </div>
        <?php if ($serviceCategoryCode === 'CATERING'): ?>
            <p class="discover-note">Menus and guest minimums are examples. Confirm your final menu with the event team.</p>
        <?php endif ?>
        <div class="discover-grid discover-service-grid">
            <?php if (!$total) ce_discovery_empty('No services available', 'Please check back later or explore a different category.') ?>
            <?php while ($item = mysqli_fetch_assoc($items)):
                $info = ce_service_for_item($item);
                if (!$info) continue;
                $detailsUrl = 'service_details.php?code=' . rawurlencode((string)$item['unique_code']);
                $isIllustration = ce_service_is_illustration($info);
                $imageAlt = ($isIllustration ? 'Illustrated preview for ' : '') . $info['name'];
            ?>
                <article class="discover-card">
                    <a class="discover-picture" href="<?=ce_e($detailsUrl)?>" aria-label="View details for <?=ce_e($info['name'])?>">
                        <img src="<?=ce_e(ce_gallery_thumbnail(ce_discovery_image($item)))?>" alt="<?=ce_e($imageAlt)?>" loading="lazy" decoding="async">
                        <?php if ($isIllustration): ?><span class="ce-service-image-label">Illustration</span><?php endif ?>
                    </a>
                    <div class="discover-body">
                        <h3><a href="<?=ce_e($detailsUrl)?>"><?=ce_e($info['name'])?></a></h3>
                        <p class="discover-description"><?=ce_e($info['description'])?></p>
                        <dl class="discover-facts">
                            <?php if ($serviceCategoryCode === 'CATERING' && isset($info['menu'])): ?>
                                <dt>Menu</dt><dd><?=ce_e($info['menu'])?></dd>
                                <dt>Diet</dt><dd><?=ce_e($info['diet'])?></dd>
                                <dt>Minimum</dt><dd><?=(int)$info['minimum_guests']?> guests</dd>
                            <?php elseif ($serviceCategoryCode === 'PHOTOGRAPHY' && isset($info['duration'])): ?>
                                <dt>Coverage</dt><dd><?=ce_e($info['duration'])?></dd>
                                <dt>Team</dt><dd><?=ce_e($info['crew'])?></dd>
                            <?php endif ?>
                            <?php if (!isset($info['menu'])): ?>
                                <dt>Includes</dt><dd><?=ce_e(implode(', ', $info['included']))?></dd>
                            <?php endif ?>
                        </dl>
                        <div class="discover-meta">
                            <span><strong>₹<?=ce_service_rupees((float)$item['starting_price'])?></strong> <?=ce_e($info['unit'])?></span>
                            <a class="discover-details" href="<?=ce_e($detailsUrl)?>">View details <span aria-hidden="true">→</span></a>
                        </div>
                        <?php ce_discovery_add_service($item, $info) ?>
                    </div>
                </article>
            <?php endwhile ?>
        </div>
        <?php if ($pageCount > 1): ?>
            <nav class="discover-pagination" aria-label="<?=ce_e($title)?> pages">
                <?php for ($number = 1; $number <= $pageCount; $number++): ?>
                    <a href="<?=ce_e($category['url'] . '?page=' . $number)?>" <?=$number === $page ? 'aria-current="page"' : ''?>><?=$number?></a>
                <?php endfor ?>
            </nav>
        <?php endif ?>
    </section>
</main>
<?php include __DIR__ . '/footer.php'; ?>
