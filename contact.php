<?php
require __DIR__ . '/app/bootstrap.php';
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!ce_csrf_verify()) {
    $message = 'Your session expired. Please try again.';
  } else {
    $name = trim($_POST['Name'] ?? '');
    $email = trim($_POST['Email'] ?? '');
    $comment = trim($_POST['Message'] ?? '');
    if (strlen($name) < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($comment) < 5) {
      $message = 'Please enter a name, valid email and message.';
    } else {
      $stmt = mysqli_prepare($con, 'INSERT INTO feedback (unm,email,comment) VALUES (?,?,?)');
      mysqli_stmt_bind_param($stmt, 'sss', $name, $email, $comment);
      if (mysqli_stmt_execute($stmt)) {
        $_SESSION['flash'] = 'Thank you. Your feedback was sent.';
        ce_redirect('index.php');
      }
      $message = 'Feedback could not be sent. Please try again.';
    }
  }
}


?>
<?php
	include_once("header.php");
?>
	<main class="wrap block enquiry">
  <section>
    <p class="overline">Contact us</p>
    <h1>Tell us about <em>your event.</em></h1>
    <p>Share a date, a guest count or an idea for your celebration. Our planning team can help with the details.</p>
    <address>
      <div><svg class="icon" aria-hidden="true"><use href="images/marks.svg#pin"/></svg><span>Classic Events<br>Sillod Jalgaon Road, Ch. Sambhajinagar.</span></div>
      <div><svg class="icon" aria-hidden="true"><use href="images/marks.svg#phone"/></svg><span>Srushti Kadam · <a href="tel:+918411051759">+91 8411051759</a><br>Sakshi Jungle · +91 937373620655</span></div>
      <div><svg class="icon" aria-hidden="true"><use href="images/marks.svg#mail"/></svg><a href="mailto:kadamsrushti621@gmail.com">kadamsrushti621@gmail.com</a></div>
    </address>
    <img src="images/flowers.webp" width="1060" height="700" alt="Floral arch along an aisle" loading="lazy">
  </section>
  <section class="message-card">
    <h2>Send a message</h2>
    <form action="" method="post"> 
      <input type="hidden" name="csrf_token" value="<?= ce_e(ce_csrf_token()) ?>">
      <?php if ($message): ?><p class="alert alert-danger"><?= ce_e($message) ?></p><?php endif; ?>
      <label for="contact-message">Your message</label>
      <textarea name="Message" id="contact-message" rows="5" placeholder="What do you have in mind?" required=""></textarea>
      <label for="contact-name">Your name</label>
      <input type="text" name="Name" id="contact-name" autocomplete="name" placeholder="Your Name" required=""/>
      <label for="contact-email">Email address</label>
      <input type="email" name="Email" id="contact-email" autocomplete="email" placeholder="Email" required=""/>
      <button type="submit" name="submit" value="SEND" class="action">Send message</button>
      </form>
  </section>
</main>
<?php
		include_once("footer.php");
	?>
