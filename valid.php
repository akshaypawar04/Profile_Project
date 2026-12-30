<?php
require __DIR__ . '/header.php';
// define variables and set to empty values
$nameErr = $emailErr = $genderErr = $websiteErr = "";
$name = $email = $gender = $comment = $website = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
   if (empty($_POST["name"])) {
      $nameErr = "Name is required";
   }else {
      $name = test_input($_POST["name"]);
   }

   if (empty($_POST["email"])) {
      $emailErr = "Email is required";
   }else {
      $email = test_input($_POST["email"]);

      // check if e-mail address is well-formed
      if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
         $emailErr = "Invalid email format";
      }
   }

   if (empty($_POST["website"])) {
      $website = "";
   }
   else {
      $website = test_input($_POST["website"]);
   }

   if (empty($_POST["comment"])) {
      $comment = "";
   }else {
      $comment = test_input($_POST["comment"]);
   }

   if (empty($_POST["gender"])) {
      $genderErr = "Gender is required";
   }else {
      $gender = test_input($_POST["gender"]);
   }
}

function test_input($data) {
   $data = trim($data);
   $data = stripslashes($data);
   $data = htmlspecialchars($data);
   return $data;
}
?>
<main class="wrap block enquiry">
  <section>
    <p class="overline">Classes</p>
    <h1>Class registration</h1>
    <p>Check your details below. This form only previews your information.</p>
    <?php if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$nameErr && !$emailErr && !$genderErr): ?>
      <h2>Your details</h2>
      <dl>
        <?php foreach (['Name'=>$name, 'Email'=>$email, 'Time'=>$website, 'Classes'=>$comment, 'Gender'=>$gender] as $label=>$value): ?>
          <?php if ($value !== ''): ?><dt><?=$label?></dt><dd><?=$value?></dd><?php endif ?>
        <?php endforeach ?>
      </dl>
    <?php endif ?>
  </section>
  <section class="message-card">
    <h2>Class details</h2>
    <?php foreach ([$nameErr,$emailErr,$genderErr] as $message): ?>
      <?php if ($message): ?><p class="ce-alert error" role="alert"><?=$message?></p><?php endif ?>
    <?php endforeach ?>
    <form method="post">
      <label>Name<input name="name" autocomplete="name" value="<?=$name?>" required></label>
      <label>Email<input name="email" type="email" autocomplete="email" value="<?=$email?>" required></label>
      <label>Time (optional)<input name="website" value="<?=$website?>"></label>
      <label>Classes (optional)<textarea name="comment" rows="3"><?=$comment?></textarea></label>
      <fieldset>
        <legend>Gender</legend>
        <label><input type="radio" name="gender" value="female" <?=$gender==='female'?'checked':''?> required> Female</label>
        <label><input type="radio" name="gender" value="male" <?=$gender==='male'?'checked':''?>> Male</label>
      </fieldset>
      <button type="submit" name="submit" class="action">Review details</button>
    </form>
  </section>
</main>
<?php require __DIR__.'/footer.php' ?>
