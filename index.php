<?php
require __DIR__.'/app/bootstrap.php';
require_once __DIR__.'/app/discovery.php';
$featured = [];
$result = mysqli_query($con, 'SELECT ci.*,cc.name category_name FROM catalogue_items ci JOIN catalogue_categories cc ON cc.id=ci.category_id WHERE ci.active=1 AND ci.featured=1 ORDER BY ci.category_id,ci.id LIMIT 8');
if ($result) $featured = mysqli_fetch_all($result, MYSQLI_ASSOC);
$occasions = [1=>'Wedding',2=>'Birthday',3=>'Anniversary',4=>'Other Events'];
$services = [
    ['Catering','catering.php','cuisine','Find a menu for your guest list, from a family lunch to a wedding banquet.'],
    ['Photography','photography.php','ceremony','Choose photography and film coverage for the moments you want to keep.'],
    ['Additional Services','additional_services.php','music','Set the mood with décor, lighting, music and entertainment.']
];
$questions = [
    'How do I book an event?' => 'Choose an occasion and open a theme to compare packages. Sign in, select a package and enter your event date. Review the total before submitting your booking.',
    'Can I add services to my package?' => 'Yes. While signed in, choose your catering, photography or additional services. For catering, enter the guest count. You can review the extras in your booking summary.',
    'When do I pay?' => 'Choose Pay Later to make a booking without paying online. When available, Razorpay TEST lets you try checkout without a real charge.',
    'Where can I find my booking and receipt?' => 'Sign in and open My Bookings to check your event date and payment status. Open the receipt for a printable copy.',
    'How can I discuss a custom event?' => 'Send your date, guest count and ideas through the contact form, or call the planning team on +91 8411051759.'
];
// Private feedback has no publication consent field. Only add approved public testimonials here.
$testimonials = [];
include __DIR__.'/header.php';
?>
<main class="home">
  <?php if (!empty($_SESSION['flash'])): ?>
    <div class="notice success" role="status" data-toast><?=ce_e($_SESSION['flash'])?></div>
    <?php unset($_SESSION['flash']); endif ?>
  <?php include __DIR__.'/slider.php'; ?>

  <section class="block occasions" id="events">
    <div class="wrap">
      <header class="section-title"><p class="overline">Our events</p><h2>Explore by <em>Occasion</em></h2></header>
      <div class="occasion-grid">
        <?php foreach ($occasions as $number=>$title): ?>
        <a class="occasion" href="catalogue.php?category=<?=$number?>" data-reveal>
          <img src="images/occasion-<?=$number?>.webp" alt="" loading="lazy" width="550" height="670">
          <span class="occasion-icon" aria-hidden="true"><svg class="icon"><use href="images/marks.svg#occasion-<?=$number?>"/></svg></span>
          <h3><?=$title?></h3><span class="circle-arrow" aria-hidden="true"><svg class="icon"><use href="images/marks.svg#diagonal"/></svg></span>
        </a>
        <?php endforeach ?>
      </div>
    </div>
  </section>

  <section id="services" class="block service-feature">
    <div class="wrap">
      <header class="section-title"><p class="overline">Featured services</p><h2>Bring the details <em>together</em></h2></header>
      <div class="feature-row">
      <?php foreach ($services as [$title,$url,$image,$description]): ?>
        <a class="service-tile" href="<?=$url?>" data-reveal>
          <div><img src="images/<?=$image?>.webp" alt="" loading="lazy"></div>
          <h3><?=$title?> <span aria-hidden="true">↗</span></h3><p><?=$description?></p>
        </a>
      <?php endforeach ?>
      </div>
    </div>
  </section>

  <?php if ($featured): ?>
  <section class="block wrap">
    <header class="split-title"><div><p class="overline">The collection</p><h2>Signature <em>themes</em></h2></div><a href="catalogue.php" class="text-action">All themes <span aria-hidden="true">→</span></a></header>
    <div class="signature-grid">
      <?php foreach ($featured as $item): ?>
      <article data-reveal>
        <a href="theme.php?slug=<?=urlencode($item['slug'])?>">
          <div><img src="<?=ce_e(ce_gallery_thumbnail(ce_discovery_image($item)))?>" alt="<?=ce_e($item['image_alt'])?>" loading="lazy"></div>
          <h3><?=ce_e($item['name'])?></h3>
          <p>From <strong>₹<?=number_format((float)$item['starting_price'])?></strong> <span aria-hidden="true">→</span></p>
        </a>
        <?php ce_discovery_heart($con,$item); ?>
      </article>
      <?php endforeach ?>
    </div>
  </section>
  <?php endif ?>

  <section class="block process">
    <div class="wrap">
      <header class="section-title"><p class="overline">Planning your event</p><h2>How it <em>works</em></h2></header>
      <ol>
        <li data-reveal><svg class="icon" aria-hidden="true"><use href="images/marks.svg#browse"/></svg><h3>Select your event</h3><p>Choose an occasion and find a theme that feels like you.</p></li>
        <li data-reveal><svg class="icon" aria-hidden="true"><use href="images/marks.svg#select"/></svg><h3>Customize your services</h3><p>Compare packages and add the extras you need.</p></li>
        <li data-reveal><svg class="icon" aria-hidden="true"><use href="images/marks.svg#calendar"/></svg><h3>Confirm your booking</h3><p>Set the date, review your total and choose how to pay.</p></li>
        <li data-reveal><svg class="icon" aria-hidden="true"><use href="images/marks.svg#occasion-4"/></svg><h3>Celebrate your moment</h3><p>Track updates in My Bookings as the day draws near.</p></li>
      </ol>
    </div>
  </section>
  <section class="block wrap story">
    <div class="story-images" data-reveal><img src="images/aisle.webp" alt="Lights along an outdoor wedding aisle" loading="lazy"><img src="images/banquet.webp" alt="Dinner tables arranged for a reception" loading="lazy"></div>
    <div>
      <p class="overline">Why choose us</p>
      <h2>Start with what <em>matters to you</em></h2>
      <p>Choose the setting first or start with a budget. Compare packages side by side and see how each extra affects your total before you book.</p>
      <ul class="tick-list"><li>Packages for different guest lists and budgets</li><li>Flexible catering, photography and décor options</li><li>Booking updates and printable receipts in one place</li></ul>
      <a href="about.php" class="text-action">Meet the team <span aria-hidden="true">→</span></a>
    </div>
  </section>

  <section class="block soft">
    <div class="wrap">
      <header class="split-title"><div><p class="overline">The gallery</p><h2>Moments in <em>focus</em></h2></div><a href="gallery.php" class="text-action">View gallery <span aria-hidden="true">→</span></a></header>
      <div class="mini-gallery">
        <?php foreach (['ceremony.webp'=>'A couple in wedding garlands','flowers.webp'=>'Floral aisle in a draped pavilion','evening.webp'=>'A garden banquet','occasion-3.webp'=>'Candlelit anniversary table','celebration.webp'=>'Mandap with golden lights','reception.webp'=>'An arch of red and ivory flowers'] as $image=>$alt): ?>
          <a href="images/<?=$image?>" data-preview><img src="images/<?=$image?>" alt="<?=$alt?>" loading="lazy"></a>
        <?php endforeach ?>
      </div>
    </div>
  </section>

  <?php if ($testimonials): ?>
  <section class="block wrap section-title">
    <h2>From our clients</h2>
    <?php foreach ($testimonials as $testimonial): ?>
    <blockquote><p><?=ce_e($testimonial['quote'])?></p><cite><?=ce_e($testimonial['author'])?></cite></blockquote>
    <?php endforeach ?>
  </section>
  <?php endif ?>

  <section class="block wrap answers" id="faq">
    <div><p class="overline">FAQs</p><h2>Frequently asked <em>questions</em></h2><a href="contact.php" class="text-action">Contact us <span aria-hidden="true">→</span></a></div>
    <div><?php foreach ($questions as $question=>$answer): ?>
      <details><summary><?=ce_e($question)?></summary><p><?=ce_e($answer)?></p></details>
    <?php endforeach ?></div>
  </section>
  <section class="closing block">
    <img src="images/reception.webp" alt="" loading="lazy">
    <div class="wrap" data-reveal>
      <img src="images/monogram.svg" width="54" height="50" alt="">
      <h2>Let’s make your next event <em>extraordinary.</em></h2>
      <a class="action" href="<?=$ceLoggedIn?'book.php':'catalogue.php'?>">Plan Your Event <svg class="icon" aria-hidden="true"><use href="images/marks.svg#arrow"/></svg></a>
    </div>
  </section>
</main>
<?php include __DIR__.'/footer.php'; ?>
