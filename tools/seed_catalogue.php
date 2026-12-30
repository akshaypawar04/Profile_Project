<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../Database/connect.php';

$categories = [
 'WEDDING'=>[
  'Royal Maharaja Wedding','Traditional Maharashtrian Wedding','South Indian Wedding','Punjabi Wedding','Rajasthani Wedding','Beach Wedding','Destination Wedding','Garden Wedding','Luxury Golden Wedding','Floral Wedding','Palace Wedding','Vintage Wedding','Modern Minimalist Wedding','Bohemian Wedding','White and Gold Wedding','Fairy Tale Wedding','Peacock Wedding','Bollywood Wedding','Rustic Wedding','LED Crystal Wedding'
 ],
 'BIRTHDAY'=>[
  'Jungle Safari','Princess Castle','Space Galaxy','Cartoon Carnival','Unicorn Fantasy','Butterfly Garden','Superhero Party','Racing Cars','Dinosaur World','Teddy Bear','Rainbow Party','Underwater World','Football Party','Cricket Celebration','Neon Party','Black and Gold Party','First Birthday','Sweet Sixteen','Bollywood Night','Luxury Rooftop Party'
 ],
 'ANNIVERSARY'=>[
  'Romantic Candlelight','Red Rose Celebration','Silver Jubilee','Golden Jubilee','Diamond Jubilee','Romantic Garden','Beach Celebration','Couple Memory Lane','Luxury Dinner','Surprise Anniversary','Vintage Romance','Heart Balloon Decoration','Fairy Light Celebration','Royal Couple Celebration','Rooftop Romance'
 ],
 'OTHER'=>[
  'Engagement Ceremony','Haldi Ceremony','Mehendi Ceremony','Sangeet Night','Wedding Reception','Baby Shower','Naming Ceremony','Housewarming','Retirement Party','Farewell Party','Freshers Party','College Gathering','Graduation Ceremony','Corporate Meeting','Product Launch','Award Ceremony','Fashion Show','Cultural Festival','New Year Party','Christmas Celebration','Diwali Celebration','Ganesh Festival','Dandiya Night','Family Get-Together','Reunion Party'
 ],
 'CATERING'=>[
  'Maharashtrian Traditional Thali','Punjabi Special','South Indian Special','Gujarati Thali','Rajasthani Royal Thali','Premium Vegetarian','Premium Non-Vegetarian','Chinese Cuisine','Italian Cuisine','Street Food Counter','Live Food Counter','Dessert and Ice Cream','Luxury Buffet','Breakfast Special','Multi-Cuisine Package'
 ],
 'PHOTOGRAPHY'=>[
  'Traditional Photography','Candid Photography','Cinematic Videography','Pre-Wedding Shoot','Post-Wedding Shoot','Drone Photography','Couple Photoshoot','Birthday Photoshoot','Baby Photoshoot','Outdoor Photography','Studio Photography','Instant Photo Booth','Premium Wedding Album','Highlight Video','Complete Event Coverage'
 ],
 'ADDITIONAL'=>[
  'DJ Night','Professional Sound System','Luxury Lighting','LED Wall Setup','Floral Decoration','Balloon Decoration','Stage Decoration','Mandap Decoration','Welcome Gate Decoration','Professional Anchoring','Live Music Arrangement','Smoke and Special Effects','Bridal Entry Decoration','Wedding Car Decoration','Invitation Card Design'
 ]
];

$images = [
 'WEDDING'=>['cs_wedding7.JPG','cs_wedding4.jpg','cs_wedding_mandap.JPG','cs_wedding_madap2.JPG','cs_wedding1.JPG','cs_wedding2.JPG','cs_wedding3.JPG','cs_wedding5.jpg','cs_wedding6.jpg'],
 'BIRTHDAY'=>['cs_birthday.jpg','cs_birthday1.jpg','cs_birthday2.jpg','cs_birthday3.jpg','cs_birthday4.jpg','cs_birthday5.jpg','cs_birthday6.jpg','cs_birthday7.JPG','cs_themeparty1.jpg','cs_minion.jpg'],
 'ANNIVERSARY'=>['cs_anniversary.JPG','cs_anniversary1.JPG','cs_anniversary2.JPG','cs_anniversary3.jpg','cs_anniversary4.jpg','cs_annivesary1.JPG','heart.png','light.jpg'],
 'OTHER'=>['cs_event.jpg','cs_eno1.JPG','cs_eno2.JPG','banner.jpg','banner1.jpg','projects.jpg','light.jpg'],
 'CATERING'=>['cs_eno1.JPG','cs_eno2.JPG','light.jpg','banner1.jpg'],
 'PHOTOGRAPHY'=>['IMG_6981.JPG','IMG_6984.JPG','IMG_6999.JPG','IMG_7002.JPG','IMG_7006.JPG','IMG_7020.JPG','IMG_7032.JPG','IMG_9871.JPG','IMG_9890.JPG'],
 'ADDITIONAL'=>['cs_dj-sound.JPG','cs_dj1.jpg','cs_light.jpg','cs_wedding_flower.JPG','cs_selfizone.JPG','cs_gift.jpg','light.jpg']
];
if (!file_exists(__DIR__.'/../images/heart.png')) { $images['ANNIVERSARY'][6]='light.jpg'; }
$fallback = 'light.jpg';

$categoryIds=[];
$res=mysqli_query($con,'SELECT id,code FROM catalogue_categories');
while($row=mysqli_fetch_assoc($res)) $categoryIds[$row['code']]=(int)$row['id'];

$basePrice=['WEDDING'=>75000,'BIRTHDAY'=>12000,'ANNIVERSARY'=>18000,'OTHER'=>25000,'CATERING'=>600,'PHOTOGRAPHY'=>15000,'ADDITIONAL'=>5000];
$capacity=['WEDDING'=>300,'BIRTHDAY'=>100,'ANNIVERSARY'=>150,'OTHER'=>200,'CATERING'=>500,'PHOTOGRAPHY'=>100,'ADDITIONAL'=>300];
$unit=['WEDDING'=>'starting package','BIRTHDAY'=>'starting package','ANNIVERSARY'=>'starting package','OTHER'=>'starting package','CATERING'=>'per plate','PHOTOGRAPHY'=>'per package','ADDITIONAL'=>'per service'];
$insert=mysqli_prepare($con,"INSERT INTO catalogue_items
 (unique_code,category_id,name,slug,short_description,detailed_description,included_services,excluded_services,starting_price,pricing_unit,suitable_event,guest_capacity,availability_status,image,image_alt,featured,demo_catalogue)
 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
 ON DUPLICATE KEY UPDATE name=VALUES(name), short_description=VALUES(short_description), detailed_description=VALUES(detailed_description), image_alt=VALUES(image_alt), active=1");

$counts=[];$inserted=0;$reused=0;
foreach($categories as $code=>$names){
 $index=1;
 foreach($names as $name){
  $slug=strtolower(trim(preg_replace('/[^a-z0-9]+/','-',strtolower($name)),'-'));
  $unique=sprintf('CE-%s-%02d',$code,$index);
  $imageSet=$images[$code]; $image=$imageSet[(($index-1)%count($imageSet))];
  if(!file_exists(__DIR__.'/../images/'.$image)) $image=$fallback;
  $short=$name.' is a professionally styled, configurable Indian celebration concept.';
  $detail='A detailed '.$name.' concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.';
  $included='Planning consultation, Theme coordination, Schedule support';
  $excluded='Venue charges, taxes and vendor costs unless separately confirmed';
  $price=(float)$basePrice[$code]+(($index%5)*1000);
  if($code==='CATERING') $price=350+(($index%5)*100);
  if($code==='PHOTOGRAPHY') $price=12000+(($index%5)*3000);
  if($code==='ADDITIONAL') $price=4000+(($index%5)*1500);
  $categoryName=['WEDDING'=>'Wedding','BIRTHDAY'=>'Birthday','ANNIVERSARY'=>'Anniversary','OTHER'=>'Corporate or family event','CATERING'=>'All event types','PHOTOGRAPHY'=>'All event types','ADDITIONAL'=>'All event types'][$code];
  $existing=mysqli_prepare($con,'SELECT id FROM catalogue_items WHERE unique_code=?');
  mysqli_stmt_bind_param($existing,'s',$unique); mysqli_stmt_execute($existing);
  $exists=(bool)mysqli_stmt_get_result($existing)->fetch_assoc();
  $status='Available'; $featured=1; $demo=1; $alt=$name.' event theme';
  mysqli_stmt_bind_param($insert,'sissssssdsisssiii',$unique,$categoryIds[$code],$name,$slug,$short,$detail,$included,$excluded,$price,$unit[$code],$categoryName,$capacity[$code],$status,$image,$alt,$featured,$demo);
  mysqli_stmt_execute($insert);
  $altUpdate=mysqli_prepare($con,'UPDATE catalogue_items SET image_alt=? WHERE unique_code=?');
  mysqli_stmt_bind_param($altUpdate,'ss',$alt,$unique);
  mysqli_stmt_execute($altUpdate);
  $exists?$reused++:$inserted++;
  $itemId=(int)mysqli_insert_id($con);
  if(!$itemId){
   $lookup=mysqli_prepare($con,'SELECT id FROM catalogue_items WHERE unique_code=?');
   mysqli_stmt_bind_param($lookup,'s',$unique); mysqli_stmt_execute($lookup);
   $itemId=(int)mysqli_stmt_get_result($lookup)->fetch_assoc()['id'];
  }
  if(in_array($code,['WEDDING','BIRTHDAY','ANNIVERSARY','OTHER'],true)){
   $tiers=[
    ['BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',(float)$price],
    ['STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',(float)($price*1.5)],
    ['PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',(float)($price*2.25)],
    ['LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',(float)($price*3.5)]
   ];
   foreach($tiers as [$tier,$tierName,$description,$inclusions,$decoration,$tierPrice]){
    $p=mysqli_prepare($con,"INSERT INTO catalogue_packages(item_id,tier,name,description,inclusions,decoration_options,price)
      VALUES (?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE name=VALUES(name),description=VALUES(description),inclusions=VALUES(inclusions),decoration_options=VALUES(decoration_options),price=VALUES(price),active=1");
    mysqli_stmt_bind_param($p,'isssssd',$itemId,$tier,$tierName,$description,$inclusions,$decoration,$tierPrice); mysqli_stmt_execute($p);
   }
  }
  $index++;
 }
 $counts[$code]=count($names);
}
echo json_encode(['inserted'=>$inserted,'reused'=>$reused,'category_counts'=>$counts,'total'=>array_sum($counts)],JSON_PRETTY_PRINT).PHP_EOL;
