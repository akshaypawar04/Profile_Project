<?php
require __DIR__.'/app/bootstrap.php'; ce_require_customer();
$customer=(int)$_SESSION['customer_id'];
$stmt=mysqli_prepare($con,'SELECT ci.*,cc.name category_name FROM catalogue_favourites cf JOIN catalogue_items ci ON ci.id=cf.item_id JOIN catalogue_categories cc ON cc.id=ci.category_id WHERE cf.customer_id=? AND ci.active=1 ORDER BY cf.created_at DESC');
mysqli_stmt_bind_param($stmt,'i',$customer);mysqli_stmt_execute($stmt);$items=mysqli_stmt_get_result($stmt);
require_once __DIR__ . '/app/discovery.php';
include __DIR__ . '/header.php';
?>
<main class="discover">
    <?php ce_discovery_intro('My favourites', 'Revisit the themes and services you saved for your celebration.', 3) ?>
    <div class="ce-container discover-collection">
        <div class="discover-results">
            <h2><?=mysqli_num_rows($items)?> saved</h2>
            <a href="catalogue.php">Explore more <span aria-hidden="true">→</span></a>
        </div>
        <div class="discover-grid discover-wide">
            <?php
            if (!mysqli_num_rows($items)) {
                ce_discovery_empty('Save your first favourite', 'Select the heart on a catalogue card to keep it here.');
            }
            while ($item = mysqli_fetch_assoc($items)) ce_discovery_card($con, $item);
            ?>
        </div>
    </div>
</main>
<?php include __DIR__ . '/footer.php'; ?>
