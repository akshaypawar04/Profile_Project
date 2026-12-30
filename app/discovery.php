<?php
/** Shared catalogue presentation. All prices and selections come from the existing catalogue. */
require_once __DIR__ . '/service_catalogue.php';

function ce_discovery_intro(string $title, string $copy, int $occasion = 1, ?string $photo = null): void
{
    $cover = 'images/' . ($photo ?? 'occasion-' . $occasion . '.webp');
    if (!is_file(dirname(__DIR__) . '/' . $cover)) {
        $cover = 'images/cs_wedding_mandap.JPG';
    }
    ?>
    <header class="discover-hero">
        <img src="<?=ce_e($cover)?>" alt="" fetchpriority="high">
        <div class="ce-container">
            <nav class="ce-breadcrumb" aria-label="Breadcrumb">
                <a href="index.php">Home</a><span aria-hidden="true">/</span>
                <?php if ($title !== 'Event Catalogue'): ?>
                    <a href="catalogue.php">Catalogue</a><span aria-hidden="true">/</span>
                <?php endif ?>
                <span aria-current="page"><?=ce_e($title)?></span>
            </nav>
            <h1><?=ce_e($title)?></h1>
            <p><?=ce_e($copy)?></p>
        </div>
    </header>
    <?php
}

function ce_discovery_empty(string $title, string $copy, string $url = 'catalogue.php', string $action = 'Explore events', bool $standalone = false): void
{
    ?>
    <div class="discover-empty">
        <span class="fa fa-compass" aria-hidden="true"></span>
        <?php if ($standalone): ?><h1><?=ce_e($title)?></h1><?php else: ?><h2><?=ce_e($title)?></h2><?php endif ?>
        <p><?=ce_e($copy)?></p>
        <a class="ce-button ce-button-gold" href="<?=ce_e($url)?>"><?=ce_e($action)?></a>
    </div>
    <?php
}

function ce_discovery_error(string $title, string $copy): void
{
    include dirname(__DIR__) . '/header.php';
    echo '<main class="discover ce-container discover-error">';
    ce_discovery_empty($title, $copy, standalone: true);
    echo '</main>';
    include dirname(__DIR__) . '/footer.php';
    exit;
}

function ce_package_gallery(mysqli_result $packages, string $bookingPage, int $category): void
{
    if (!$packages->num_rows) {
        echo '<div class="discover">';
        ce_discovery_empty('More designs coming soon', 'Explore other packages in our event catalogue.');
        echo '</div>';
        return;
    }
    ?>
    <div class="package-gallery">
      <?php while ($package = $packages->fetch_assoc()):
          $file = basename($package['img']);
          $image = $file && is_file(dirname(__DIR__).'/images/'.$file)
              ? 'images/'.rawurlencode($file) : 'images/occasion-'.$category.'.webp';
          $title = trim($package['nm']) ?: 'Package #'.(int)$package['id'];
      ?>
        <article data-reveal>
          <a href="<?=ce_e($image)?>" data-preview>
            <img src="<?=ce_e(ce_gallery_thumbnail($image))?>" alt="<?=ce_e($title)?>" loading="lazy" decoding="async">
          </a>
          <div class="package-info">
            <h2><?=ce_e($title)?></h2>
            <strong>₹<?=ce_service_rupees((float)$package['price'])?></strong>
          </div>
          <a class="ce-button" href="<?=ce_e($bookingPage)?>?id=<?=(int)$package['id']?>">Book now<span class="sr-only"> <?=ce_e($title)?></span><span aria-hidden="true">→</span></a>
        </article>
      <?php endwhile ?>
    </div>
    <?php
}

function ce_gallery_thumbnail(string $image): string
{
    if (!str_starts_with($image, 'images/')) return $image;
    $file = pathinfo(rawurldecode($image), PATHINFO_FILENAME).'.webp';
    return is_file(dirname(__DIR__).'/images/gallery-webp/'.$file)
        ? 'images/gallery-webp/'.rawurlencode($file) : $image;
}

function ce_discovery_image(array $item): string
{
    $service = ce_service_for_item($item);
    if ($service) {
        return ce_service_image_src($service);
    }
    $file = basename((string)$item['image']);
    if ($file && is_file(dirname(__DIR__) . '/images/' . $file)) {
        return 'images/' . rawurlencode($file);
    }
    $cover = 'images/occasion-' . (int)$item['category_id'] . '.webp';
    return is_file(dirname(__DIR__) . '/' . $cover) ? $cover : 'images/cs_wedding_mandap.JPG';
}

/** Read once per request to show the right heart state on every visible card. */
function ce_discovery_heart(mysqli $con, array $item): void
{
    if (empty($_SESSION['customer_id'])) {
        return;
    }
    static $saved = null;
    if ($saved === null) {
        $saved = [];
        $customer = (int)$_SESSION['customer_id'];
        $stmt = mysqli_prepare($con, 'SELECT item_id FROM catalogue_favourites WHERE customer_id=?');
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'i', $customer);
            if (mysqli_stmt_execute($stmt)) {
                $saved = array_fill_keys(array_column(mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC), 'item_id'), true);
            }
            mysqli_stmt_close($stmt);
        }
    }
    $active = isset($saved[$item['id']]);
    $label = ($active ? 'Remove from favourites' : 'Add to favourites') . ' · ' . $item['name'];
    ?>
    <form class="discover-save" method="post" action="favourite.php">
        <input type="hidden" name="csrf_token" value="<?=ce_e(ce_csrf_token())?>">
        <input type="hidden" name="item_id" value="<?=(int)$item['id']?>">
        <button type="submit" aria-label="<?=ce_e($label)?>" title="<?=ce_e($label)?>" aria-pressed="<?=$active ? 'true' : 'false'?>">
            <span class="fa fa-heart<?=$active ? '' : '-o'?>" aria-hidden="true"></span>
        </button>
    </form>
    <?php
}

function ce_discovery_card(mysqli $con, array $item): void
{
    $service = ce_service_for_item($item);
    $url = $service ? 'service_details.php?code=' . rawurlencode($item['unique_code']) : 'theme.php?slug=' . urlencode($item['slug']);
    $name = $service['name'] ?? $item['name'];
    $alt = $service ? $service['name'] : $item['image_alt'];
    $illustration = $service && ce_service_is_illustration($service);
    ?>
    <article class="discover-card">
        <a class="discover-link" href="<?=ce_e($url)?>">
            <div class="discover-picture">
                <img src="<?=ce_e(ce_gallery_thumbnail(ce_discovery_image($item)))?>" alt="<?=ce_e($alt)?>" loading="lazy" decoding="async">
                <?php if ($illustration): ?><span class="ce-service-image-label">Illustration</span><?php endif ?>
            </div>
            <div class="discover-body">
                <p class="discover-label"><?=ce_e($item['category_name'])?></p>
                <h3><?=ce_e($name)?></h3>
                <?php if ($service): ?>
                    <p class="discover-description"><?=ce_e($service['description'])?></p>
                <?php elseif (!empty($item['demo_catalogue']) && (int)$item['guest_capacity'] > 0): ?>
                    <p class="discover-description"><span class="fa fa-users" aria-hidden="true"></span> Up to <?=number_format((int)$item['guest_capacity'])?> guests</p>
                <?php else: ?>
                    <p class="discover-description"><?=ce_e($item['short_description'])?></p>
                <?php endif ?>
                <div class="discover-meta">
                    <span><?=$service ? '' : 'From '?><strong>₹<?=ce_service_rupees((float)$item['starting_price'])?></strong><?=$service ? ' ' . ce_e($service['unit']) : ''?></span>
                    <span class="discover-details">View details <span aria-hidden="true">→</span></span>
                </div>
            </div>
        </a>
        <?php ce_discovery_heart($con, $item) ?>
    </article>
    <?php
}

function ce_discovery_occasion(int $id, string $name, string $summary, string $intro, array $services, array $photos): void
{
    $links = [1 => ['Wedding', 'wedding.php'], 2 => ['Birthday', 'birthday.php'], 3 => ['Anniversary', 'anniversary.php'], 4 => ['Other events', 'other_events.php']];
    ?>
    <main class="discover">
        <?php ce_discovery_intro($name, $summary, $id) ?>
        <div class="ce-container discover-occasion">
            <nav class="discover-tabs" aria-label="Event planning guides">
                <?php foreach ($links as $index => [$label, $path]): ?>
                    <a href="<?=$path?>" <?=$index === $id ? 'aria-current="page"' : ''?>><?=$label?></a>
                <?php endforeach ?>
            </nav>
            <section class="discover-story">
                <div>
                    <p class="discover-label">Planning guide</p>
                    <h2>Make it your own</h2>
                    <p><?=ce_e($intro)?></p>
                    <a href="catalogue.php?category=<?=$id?>" class="ce-button ce-button-gold">Explore themes <span aria-hidden="true">→</span></a>
                </div>
                <div class="discover-photo-grid">
                    <?php foreach ($photos as $index => $photo): ?>
                        <a href="images/<?=ce_e($photo)?>" data-preview>
                            <img src="images/<?=ce_e($photo)?>" alt="<?=ce_e($name)?> décor inspiration <?=$index + 1?>" loading="lazy">
                        </a>
                    <?php endforeach ?>
                </div>
            </section>
            <section>
                <h2>Planning services</h2>
                <div class="discover-offers">
                    <?php foreach ($services as $heading => $details): ?>
                        <article>
                            <h3><?=ce_e($heading)?></h3>
                            <p><?=ce_e($details)?></p>
                        </article>
                    <?php endforeach ?>
                </div>
                <a class="ce-button ce-button-outline" href="contact.php">Discuss your event</a>
            </section>
        </div>
    </main>
    <?php
}

function ce_discovery_add_service(array $item, array $info): void
{
    if (empty($_SESSION['customer_id'])) {
        $next = 'service_details.php?code='.rawurlencode($item['unique_code']);
        echo '<a class="ce-button ce-button-gold" href="login.php?next='.rawurlencode($next).'">Sign in to book</a>';
        return;
    }
    ?>
    <form class="discover-add" method="post" action="service_booking_add.php">
        <input type="hidden" name="csrf_token" value="<?=ce_e(ce_csrf_token())?>">
        <input type="hidden" name="item_id" value="<?=(int)$item['id']?>">
        <?php if ($info['category'] === 'CATERING'): ?>
            <label>Guest count
                <input type="number" name="quantity" min="<?=(int)$info['minimum_guests']?>" max="1000" value="<?=(int)$info['minimum_guests']?>" required>
            </label>
        <?php else: ?>
            <input type="hidden" name="quantity" value="1">
        <?php endif ?>
        <button class="ce-button ce-button-gold" type="submit">Add to booking</button>
    </form>
    <?php
}
