<?php
require __DIR__.'/app/bootstrap.php';
$q=trim((string)($_GET['q'] ?? ''));
$category=(int)($_GET['category'] ?? 0);
$tier=(string)($_GET['tier'] ?? '');
$min=(float)($_GET['min'] ?? 0);
$max=(float)($_GET['max'] ?? 0);
$sort=(string)($_GET['sort'] ?? 'name');
$page=max(1,(int)($_GET['page'] ?? 1)); $per=12;
$where=['ci.active=1','cc.active=1']; $params=[];$types='';
if($q!==''){$where[]='(ci.name LIKE ? OR ci.short_description LIKE ? OR ci.included_services LIKE ?)';$like='%'.$q.'%';$params[]=$like;$params[]=$like;$params[]=$like;$types.='sss';}
if($category>0){$where[]='ci.category_id=?';$params[]=$category;$types.='i';}
if($min>0){$where[]='ci.starting_price>=?';$params[]=$min;$types.='d';}
if($max>0){$where[]='ci.starting_price<=?';$params[]=$max;$types.='d';}
if($tier!==''&&in_array($tier,['BASIC','STANDARD','PREMIUM','LUXURY'],true)){
 $where[]='EXISTS (SELECT 1 FROM catalogue_packages cp WHERE cp.item_id=ci.id AND cp.tier=? AND cp.active=1)';
 $params[]=$tier;$types.='s';
}
$sqlWhere='WHERE '.implode(' AND ',$where);
$countStmt=mysqli_prepare($con,'SELECT COUNT(*) n FROM catalogue_items ci JOIN catalogue_categories cc ON cc.id=ci.category_id '.$sqlWhere);if($params)mysqli_stmt_bind_param($countStmt,$types,...$params);mysqli_stmt_execute($countStmt);
$total=(int)mysqli_fetch_assoc(mysqli_stmt_get_result($countStmt))['n'];
$offset=($page-1)*$per;
$order=['price-low'=>'ci.starting_price ASC','price-high'=>'ci.starting_price DESC','featured'=>'ci.featured DESC,ci.name ASC','name'=>'ci.name ASC'][$sort] ?? 'ci.name ASC';
$sql='SELECT ci.*,cc.name category_name FROM catalogue_items ci JOIN catalogue_categories cc ON cc.id=ci.category_id '.$sqlWhere.' ORDER BY '.$order.' LIMIT ? OFFSET ?';
$queryParams=$params;$queryParams[]=$per;$queryParams[]=$offset;$queryTypes=$types.'ii';
$stmt=mysqli_prepare($con,$sql);mysqli_stmt_bind_param($stmt,$queryTypes,...$queryParams);mysqli_stmt_execute($stmt);$items=mysqli_stmt_get_result($stmt);
$cats=mysqli_query($con,'SELECT id,name FROM catalogue_categories WHERE active=1 ORDER BY id');
require_once __DIR__ . '/app/discovery.php';
$categories = array_column(mysqli_fetch_all($cats, MYSQLI_ASSOC), 'name', 'id');
$heading = $categories[$category] ?? 'Event Catalogue';
$intro = [
    1 => 'From a flower-filled mandap to a palace reception, find a setting for your ceremony.',
    2 => 'Choose a party theme to match their favourite colours, stories or sports.',
    3 => 'Plan an intimate dinner for two or a jubilee with the whole family.',
    4 => 'Explore ideas for family gatherings, festivals and corporate events.',
    5 => 'Compare regional menus, buffets and live counters for your guest list.',
    6 => 'Compare still photography, film and portrait sessions.',
    7 => 'Choose lighting, décor, music and more for your celebration.'
];
$covers = [1 => 1, 2 => 2, 3 => 3, 4 => 4, 5 => 3, 6 => 1, 7 => 4];
$guides = [1 => 'wedding.php', 2 => 'birthday.php', 3 => 'anniversary.php', 4 => 'other_events.php'];
$services = [5 => 'catering.php', 6 => 'photography.php', 7 => 'additional_services.php'];
include __DIR__ . '/header.php';
?>
<main class="discover">
    <?php ce_discovery_intro($heading, $intro[$category] ?? 'Find a theme for your celebration and compare packages, prices and services.', $covers[$category] ?? 1) ?>
    <div class="ce-container discover-catalogue">
        <nav class="discover-tabs" aria-label="Event categories">
            <?php foreach ([0 => 'All events & services'] + $categories as $id => $label):
                $query = $_GET;
                unset($query['page'], $query['category']);
                if ($id) $query['category'] = $id;
            ?>
                <a href="catalogue.php<?=$query ? '?' . ce_e(http_build_query($query)) : ''?>" <?=(int)$id === $category ? 'aria-current="page"' : ''?>><?=ce_e($label)?></a>
            <?php endforeach ?>
        </nav>
        <div class="discover-layout">
            <details class="discover-filters" open>
                <summary><span class="fa fa-sliders" aria-hidden="true"></span> Filters and sort <span class="fa fa-angle-down" aria-hidden="true"></span></summary>
                <form method="get" action="catalogue.php">
                    <label>Search
                        <input type="search" name="q" value="<?=ce_e($q)?>" placeholder="Theme or service">
                    </label>
                    <label>Category
                        <select name="category">
                            <option value="0">All categories</option>
                            <?php foreach ($categories as $id => $label): ?>
                                <option value="<?=(int)$id?>" <?=$category === (int)$id ? 'selected' : ''?>><?=ce_e($label)?></option>
                            <?php endforeach ?>
                        </select>
                    </label>
                    <fieldset>
                        <legend>Budget (₹)</legend>
                        <div class="discover-budget">
                            <label>Minimum<input type="number" name="min" min="0" step="any" value="<?=$min ?: ''?>" placeholder="0"></label>
                            <label>Maximum<input type="number" name="max" min="0" step="any" value="<?=$max ?: ''?>" placeholder="No limit"></label>
                        </div>
                    </fieldset>
                    <label>Package tier
                        <select name="tier">
                            <option value="">All tiers</option>
                            <?php foreach (['BASIC','STANDARD','PREMIUM','LUXURY'] as $level): ?>
                                <option value="<?=$level?>" <?=$tier === $level ? 'selected' : ''?>><?=ucfirst(strtolower($level))?></option>
                            <?php endforeach ?>
                        </select>
                    </label>
                    <label>Sort by
                        <select name="sort">
                            <?php foreach (['name' => 'Name', 'featured' => 'Featured', 'price-low' => 'Price · Low to high', 'price-high' => 'Price · High to low'] as $value => $label): ?>
                                <option value="<?=$value?>" <?=$sort === $value ? 'selected' : ''?>><?=$label?></option>
                            <?php endforeach ?>
                        </select>
                    </label>
                    <button type="submit" class="ce-button ce-button-gold">Apply filters</button>
                    <a class="discover-clear" href="catalogue.php">Clear all filters</a>
                </form>
            </details>
            <section aria-label="Catalogue results">
                <div class="discover-results">
                    <h2><?=$total?> <?=$total === 1 ? 'result' : 'results'?><?=$q === '' ? '' : ' for “' . ce_e($q) . '”'?></h2>
                    <?php if (isset($guides[$category])): ?>
                        <a href="<?=$guides[$category]?>">Planning guide <span aria-hidden="true">↗</span></a>
                    <?php elseif (isset($services[$category])): ?>
                        <a href="<?=$services[$category]?>">Compare services <span aria-hidden="true">↗</span></a>
                    <?php elseif (!empty($_SESSION['customer_id'])): ?>
                        <a href="favourites.php"><span class="fa fa-heart-o" aria-hidden="true"></span> My favourites</a>
                    <?php endif ?>
                </div>
                <div class="discover-grid">
                    <?php
                    if (!mysqli_num_rows($items)) {
                        ce_discovery_empty('No matches found', 'Try a different search or widen your budget.', 'catalogue.php', 'Clear all filters');
                    }
                    while ($item = mysqli_fetch_assoc($items)) ce_discovery_card($con, $item);
                    ?>
                </div>
                <?php $pages = (int)ceil($total / $per); if ($pages > 1): ?>
                    <nav class="discover-pagination" aria-label="Catalogue pages">
                        <?php for ($n = 1; $n <= $pages; $n++): $p = $_GET; $p['page'] = $n; ?>
                            <a <?=$n === $page ? 'aria-current="page"' : ''?> href="catalogue.php?<?=ce_e(http_build_query($p))?>"><?=$n?></a>
                        <?php endfor ?>
                    </nav>
                <?php endif ?>
            </section>
        </div>
    </div>
</main>
<?php include __DIR__ . '/footer.php'; ?>
